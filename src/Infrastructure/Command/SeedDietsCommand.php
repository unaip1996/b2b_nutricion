<?php

declare(strict_types=1);

namespace App\Infrastructure\Command;

use App\Application\UseCase\GenerateClinicalDietUseCase;
use App\Infrastructure\DataFixtures\Demo\DemoCatalog;
use App\Infrastructure\DataFixtures\Demo\DemoEnvironmentGuard;
use App\Infrastructure\DataFixtures\Demo\PatientFixtures;
use App\Infrastructure\Entity\DietaryPlan;
use App\Infrastructure\Entity\Patient;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsCommand(
    name: 'app:seed:diets',
    description: 'Genera con OpenAI (RAG) planes dietéticos para los pacientes demo marcados para IA. Gasta tokens: pide confirmación.'
)]
class SeedDietsCommand extends Command
{
    public const LLM_MODEL = 'gpt-4o-mini';
    /** Tarifas de referencia (USD por 1M de tokens). Revísalas antes de la defensa. */
    public const USD_PER_M_INPUT = 0.15;
    public const USD_PER_M_OUTPUT = 0.60;
    /** Estimación por paciente: prompt (sistema + contexto RAG + perfil) y respuesta JSON de 7 días. */
    public const EST_INPUT_TOKENS = 1300;
    public const EST_OUTPUT_TOKENS = 5000;
    public const MAX_OUTPUT_TOKENS = 8192;

    public function __construct(
        private readonly GenerateClinicalDietUseCase $generateDiet,
        private readonly EntityManagerInterface $entityManager,
        #[Autowire('%kernel.environment%')] private readonly string $environment,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Solo muestra qué pacientes se procesarían y el coste estimado (no llama a OpenAI)')
            ->addOption('patient', 'p', InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY, 'Limitar a estos nº de historia (p. ej. DEMO-012); repetible');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        try {
            DemoEnvironmentGuard::assertNotProd($this->environment);
        } catch (\RuntimeException $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }

        $only = array_map('strtoupper', (array) $input->getOption('patient'));
        $targets = $this->selectTargets($only);

        if ([] === $targets) {
            $io->success('Nada que generar: todos los pacientes marcados para IA ya tienen plan (o no existen; ¿cargaste las fixtures?).');

            return Command::SUCCESS;
        }

        $n = count($targets);
        $inTokens = $n * self::EST_INPUT_TOKENS;
        $outTokens = $n * self::EST_OUTPUT_TOKENS;
        $cost = fn (int $out): float => ($inTokens / 1e6 * self::USD_PER_M_INPUT) + ($out / 1e6 * self::USD_PER_M_OUTPUT);

        $io->section('Pacientes a procesar (sin plan activo)');
        $io->table(['Historia', 'Paciente', 'Patologías', 'kcal'], array_map(
            static fn (array $t) => [$t['history'], $t['patient']->getName(), $t['patient']->getPathologies(), $t['kcal']],
            $targets
        ));

        $io->section('Estimación de coste (OpenAI)');
        $io->definitionList(
            ['Modelo' => self::LLM_MODEL.' + embedding de la consulta (coste despreciable)'],
            ['Llamadas al modelo' => (string) $n],
            ['Tokens estimados' => sprintf('%d entrada + %d salida (típico)', $inTokens, $outTokens)],
            ['Coste estimado' => sprintf('%.4f USD (máx. %.4f USD si cada respuesta llega a %d tokens)', $cost($outTokens), $cost($n * self::MAX_OUTPUT_TOKENS), self::MAX_OUTPUT_TOKENS)],
            ['Tarifas de referencia' => sprintf('%.2f / %.2f USD por 1M tokens (entrada/salida)', self::USD_PER_M_INPUT, self::USD_PER_M_OUTPUT)],
        );

        if (0 === $this->realEmbeddingChunks()) {
            $io->warning('La base de conocimiento no tiene embeddings reales (solo de marcador): el contexto RAG recuperado no será relevante. Ejecuta antes: app:seed:knowledge --with-embeddings');
        }

        if ($input->getOption('dry-run')) {
            $io->note('--dry-run: no se ha llamado a OpenAI.');

            return Command::SUCCESS;
        }

        if (!$io->confirm('¿Llamar a la API de OpenAI y gastar tokens?', false)) {
            $io->warning('Cancelado: no se ha llamado a OpenAI.');

            return Command::SUCCESS;
        }

        $start = new \DateTimeImmutable('today');
        $end = $start->modify('+6 days');
        $created = $failed = $flagged = 0;

        foreach ($targets as $t) {
            $patientId = $t['patient']->getId()->toString();
            $io->text(sprintf('Generando plan para %s ...', $t['history']));

            try {
                $this->generateDiet->execute($patientId, $this->buildQuery($t['patient'], $t['kcal']), $t['kcal'], $start, $end);
            } catch (\Throwable $e) {
                ++$failed;
                $io->error(sprintf('%s: %s', $t['history'], $e->getMessage()));
                $this->entityManager->clear();
                continue;
            }

            $violations = $this->safetyViolations($patientId, $t['restrict']);
            if ([] !== $violations) {
                ++$flagged;
                $io->warning(sprintf('%s: el plan generado incluye alimentos que incumplen sus restricciones (%s). Plan descartado (borrado lógico); vuelve a ejecutar para reintentar.', $t['history'], implode(', ', $violations)));
            } else {
                ++$created;
                $io->text('  OK');
            }
            $this->entityManager->clear();
        }

        $io->success(sprintf('Planes creados: %d. Descartados por seguridad: %d. Errores: %d.', $created, $flagged, $failed));

        return $failed > 0 ? Command::FAILURE : Command::SUCCESS;
    }

    /**
     * Pacientes demo marcados con 'ai' en el catálogo que NO tienen ningún plan activo.
     *
     * @param list<string> $only
     *
     * @return list<array{history:string,patient:Patient,kcal:int,restrict:list<string>}>
     */
    private function selectTargets(array $only): array
    {
        $targets = [];
        $repo = $this->entityManager->getRepository(Patient::class);
        foreach (DemoCatalog::PATIENTS as $p) {
            if (empty($p['ai'])) {
                continue;
            }
            $history = PatientFixtures::HISTORY_PREFIX.$p['code'];
            if ([] !== $only && !in_array($history, $only, true)) {
                continue;
            }
            $patient = $repo->findOneBy(['medicalHistoryNumber' => $history, 'deletedAt' => null]);
            if (null === $patient || $this->hasActivePlan($patient)) {
                continue;
            }
            $targets[] = ['history' => $history, 'patient' => $patient, 'kcal' => (int) $p['ai'], 'restrict' => $p['restrict']];
        }

        return $targets;
    }

    private function hasActivePlan(Patient $patient): bool
    {
        return null !== $this->entityManager->getRepository(DietaryPlan::class)->findOneBy(['patient' => $patient, 'deletedAt' => null]);
    }

    private function buildQuery(Patient $patient, int $kcal): string
    {
        $allergies = implode(', ', $patient->getAllergies()->map(static fn ($a) => $a->getName())->toArray());

        return sprintf(
            'Plan dietético semanal de %d kcal diarias para un paciente con: %s. Objetivo: %s.%s Genera 3-5 ingestas al día respetando estrictamente sus restricciones.',
            $kcal,
            $patient->getPathologies(),
            $patient->getNutritionalGoal(),
            '' !== $allergies ? sprintf(' Alergias/intolerancias: %s.', $allergies) : ''
        );
    }

    /**
     * Revisa el plan recién generado; si incumple restricciones lo descarta (borrado lógico).
     *
     * @param list<string> $restrict flags de restricción del catálogo
     *
     * @return list<string> alimentos infractores
     */
    private function safetyViolations(string $patientId, array $restrict): array
    {
        $patient = $this->entityManager->getRepository(Patient::class)->find($patientId);
        $plan = $this->entityManager->getRepository(DietaryPlan::class)->findOneBy(['patient' => $patient, 'deletedAt' => null], ['startDate' => 'DESC']);
        if (null === $plan) {
            return [];
        }

        $violations = [];
        foreach ($plan->getDietDays() as $day) {
            foreach ($day->getMeals() as $meal) {
                foreach ($meal->getMealItems() as $item) {
                    $name = mb_strtolower((string) $item->getFoodItem()?->getName());
                    foreach ($restrict as $flag) {
                        $rule = DemoCatalog::FORBIDDEN_KEYWORDS[$flag] ?? null;
                        if (null === $rule) {
                            continue;
                        }
                        foreach ($rule['except'] as $exception) {
                            if (str_contains($name, $exception)) {
                                continue 2;
                            }
                        }
                        foreach ($rule['forbidden'] as $keyword) {
                            if (str_contains($name.' ', $keyword)) {
                                $violations[$name] = $name;
                            }
                        }
                    }
                }
            }
        }

        if ([] !== $violations) {
            $plan->setDeletedAt(new \DateTimeImmutable());
            $this->entityManager->flush();
        }

        return array_values($violations);
    }

    private function realEmbeddingChunks(): int
    {
        return (int) $this->entityManager->getConnection()->fetchOne(
            "SELECT COUNT(*) FROM document_chunks WHERE metadata->>'embedding_source' = 'openai' AND deleted_at IS NULL"
        );
    }
}
