<?php

declare(strict_types=1);

namespace App\Tests\DataFixtures;

use App\Application\UseCase\GenerateClinicalDietUseCase;
use App\Infrastructure\Command\SeedDietsCommand;
use App\Infrastructure\DataFixtures\Demo\DemoCatalog;
use App\Infrastructure\DataFixtures\Demo\PatientFixtures;
use App\Infrastructure\DataFixtures\Demo\UserFixtures;
use App\Infrastructure\Entity\DietaryPlan;
use Doctrine\Common\DataFixtures\Executor\ORMExecutor;
use Doctrine\Common\DataFixtures\Loader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/** Usa los mocks de OpenAI del entorno test: nunca llama a la API real. */
class SeedDietsCommandTest extends KernelTestCase
{
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        self::bootKernel();
        $container = static::getContainer();
        $this->em = $container->get('doctrine.orm.entity_manager');
        $this->em->getConnection()->beginTransaction();

        $loader = new Loader();
        $loader->addFixture(new UserFixtures($container->get(UserPasswordHasherInterface::class), 'test'));
        $loader->addFixture(new PatientFixtures('test'));
        (new ORMExecutor($this->em))->execute($loader->getFixtures(), true);
        $this->em->clear();
    }

    protected function tearDown(): void
    {
        $connection = $this->em->getConnection();
        if ($connection->isTransactionActive()) {
            $connection->rollBack();
        }
        $this->em->clear();
        parent::tearDown();
    }

    private function tester(string $env = 'test'): CommandTester
    {
        $useCase = static::getContainer()->get(GenerateClinicalDietUseCase::class);

        return new CommandTester(new SeedDietsCommand($useCase, $this->em, $env));
    }

    private function activeDemoPlans(): int
    {
        $this->em->clear();

        return (int) $this->em->getConnection()->fetchOne(
            'SELECT COUNT(*) FROM dietary_plans d JOIN patients p ON p.id = d.patient_id WHERE p.medical_history_number LIKE :prefix AND d.deleted_at IS NULL',
            ['prefix' => PatientFixtures::HISTORY_PREFIX.'%']
        );
    }

    public function testCatalogLeavesPatientsFreeForLiveDemo(): void
    {
        $free = array_filter(DemoCatalog::PATIENTS, static fn (array $p) => null === $p['plan'] && empty($p['ai']));
        self::assertGreaterThanOrEqual(3, count($free));
    }

    public function testDryRunShowsEstimateAndCreatesNothing(): void
    {
        $tester = $this->tester();
        self::assertSame(0, $tester->execute(['--dry-run' => true]));

        $display = $tester->getDisplay();
        self::assertStringContainsString('Coste estimado', $display);
        self::assertStringContainsString('DEMO-002', $display);
        self::assertSame(0, $this->activeDemoPlans());
    }

    public function testDeclineOrNonInteractiveMakesNoPlans(): void
    {
        $tester = $this->tester();
        $tester->setInputs(['no']);
        self::assertSame(0, $tester->execute([]));
        self::assertSame(0, $this->activeDemoPlans());

        self::assertSame(0, $this->tester()->execute([], ['interactive' => false]));
        self::assertSame(0, $this->activeDemoPlans());
    }

    public function testGeneratesPlansAndDiscardsUnsafeOnes(): void
    {
        $tester = $this->tester();
        $tester->setInputs(['yes']);
        self::assertSame(0, $tester->execute([]));

        // El mock devuelve "Avena": válido para todos salvo el celíaco DEMO-002 (descartado).
        self::assertStringContainsString('Planes creados: 5. Descartados por seguridad: 1', $tester->getDisplay());
        self::assertSame(5, $this->activeDemoPlans());
    }

    public function testRerunSkipsPatientsThatAlreadyHavePlan(): void
    {
        $first = $this->tester();
        $first->setInputs(['yes']);
        $first->execute([]);

        $second = $this->tester();
        $second->setInputs(['yes']);
        $second->execute(['--patient' => ['DEMO-004']]);

        self::assertStringContainsString('Nada que generar', $second->getDisplay());
        self::assertSame(5, $this->activeDemoPlans());
    }

    public function testRefusesToRunInProductionWithoutOptIn(): void
    {
        $tester = $this->tester('prod');
        self::assertSame(1, $tester->execute([]));
        self::assertSame(0, $this->activeDemoPlans());
    }
}
