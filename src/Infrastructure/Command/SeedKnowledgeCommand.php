<?php

declare(strict_types=1);

namespace App\Infrastructure\Command;

use App\Domain\Service\EmbeddingGeneratorInterface;
use App\Infrastructure\DataFixtures\Demo\DemoCatalog;
use App\Infrastructure\DataFixtures\Demo\DemoEnvironmentGuard;
use App\Infrastructure\Entity\ClinicalDocument;
use App\Infrastructure\Entity\DocumentChunk;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsCommand(
    name: 'app:seed:knowledge',
    description: 'Siembra una base de conocimiento RAG sintética (demo). Por defecto NO llama a OpenAI.'
)]
class SeedKnowledgeCommand extends Command
{
    public const FILE_PREFIX = 'demo-knowledge-';
    public const EMBEDDING_DIMENSIONS = 1536;
    public const EMBEDDING_MODEL = 'text-embedding-3-small';
    /** USD por millón de tokens (text-embedding-3-small). Revisa la tarifa vigente antes de la defensa. */
    public const USD_PER_MILLION_TOKENS = 0.02;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly EmbeddingGeneratorInterface $embeddingGenerator,
        #[Autowire('%kernel.environment%')] private readonly string $environment,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption(
            'with-embeddings',
            null,
            InputOption::VALUE_NONE,
            'Genera embeddings reales con OpenAI (estima coste y pide confirmación antes de llamar a la API)'
        );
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

        $withEmbeddings = (bool) $input->getOption('with-embeddings');
        $repo = $this->entityManager->getRepository(ClinicalDocument::class);

        // 1. Determinar qué fragmentos necesitan embedding real.
        $pending = []; // [DocumentChunk, texto]
        $created = 0;
        foreach (DemoCatalog::KNOWLEDGE as $i => $item) {
            $fileName = sprintf('%s%02d.txt', self::FILE_PREFIX, $i + 1);
            $document = $repo->findOneBy(['fileName' => $fileName]);

            if (null === $document) {
                $document = new ClinicalDocument();
                $document->setFileName($fileName);

                $chunk = new DocumentChunk();
                $chunk->setContent(sprintf('%s. %s', $item['title'], $item['text']));
                $chunk->setEmbedding($this->placeholderEmbedding());
                $chunk->setMetadata(['chunk_index' => 0, 'total_chunks' => 1, 'demo' => true, 'embedding_source' => 'placeholder']);
                $document->addChunk($chunk);

                $this->entityManager->persist($document);
                ++$created;
            }

            foreach ($document->getChunks() as $chunk) {
                if ($withEmbeddings && 'openai' !== ($chunk->getMetadata()['embedding_source'] ?? null)) {
                    $pending[] = $chunk;
                }
            }
        }

        // 2. Con --with-embeddings: estimar, mostrar y pedir confirmación ANTES de llamar a la API.
        if ($withEmbeddings && [] !== $pending) {
            $chars = array_sum(array_map(static fn (DocumentChunk $c) => mb_strlen((string) $c->getContent()), $pending));
            $tokens = (int) ceil($chars / 4); // estimación conservadora: ~4 caracteres por token
            $cost = $tokens / 1_000_000 * self::USD_PER_MILLION_TOKENS;

            $io->section('Estimación de coste (OpenAI)');
            $io->definitionList(
                ['Modelo' => self::EMBEDDING_MODEL],
                ['Fragmentos a embeber' => (string) count($pending)],
                ['Tokens estimados' => (string) $tokens],
                ['Coste estimado' => sprintf('%.6f USD (tarifa de referencia %.2f USD/1M tokens)', $cost, self::USD_PER_MILLION_TOKENS)],
            );

            if (!$io->confirm('¿Llamar a la API de OpenAI y gastar tokens?', false)) {
                $io->warning('Cancelado: no se ha llamado a OpenAI. Se conservan los embeddings de marcador.');
                $this->entityManager->flush(); // los documentos nuevos se guardan con embedding de marcador
                $io->note(sprintf('Documentos nuevos creados: %d.', $created));

                return Command::SUCCESS;
            }

            try {
                foreach ($pending as $chunk) {
                    $vector = $this->embeddingGenerator->generateEmbedding((string) $chunk->getContent());
                    $chunk->setEmbedding(json_encode($vector));
                    $chunk->setMetadata(array_merge($chunk->getMetadata(), ['embedding_source' => 'openai']));
                }
            } catch (\Throwable $e) {
                $io->error(sprintf('Error al generar embeddings: %s', $e->getMessage()));

                return Command::FAILURE;
            }
        }

        $this->entityManager->flush();

        $io->success(sprintf(
            'Base de conocimiento demo lista. Documentos nuevos: %d. Embeddings %s.',
            $created,
            $withEmbeddings ? 'reales (OpenAI)' : 'de marcador (vector nulo, sin llamar a OpenAI)'
        ));
        if (!$withEmbeddings) {
            $io->note('Los fragmentos con embedding de marcador no aparecerán en la búsqueda semántica. Usa --with-embeddings para generarlos.');
        }

        return Command::SUCCESS;
    }

    /** La columna es NOT NULL vector(1536): se usa un vector nulo como marcador. */
    private function placeholderEmbedding(): string
    {
        return json_encode(array_fill(0, self::EMBEDDING_DIMENSIONS, 0.0), JSON_THROW_ON_ERROR);
    }
}
