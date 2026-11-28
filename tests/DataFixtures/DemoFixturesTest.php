<?php

declare(strict_types=1);

namespace App\Tests\DataFixtures;

use App\Infrastructure\DataFixtures\Demo\DemoCatalog;
use App\Infrastructure\DataFixtures\Demo\DietFixtures;
use App\Infrastructure\DataFixtures\Demo\PatientFixtures;
use App\Infrastructure\DataFixtures\Demo\UserFixtures;
use App\Infrastructure\Entity\Allergy;
use App\Infrastructure\Entity\DietaryPlan;
use App\Infrastructure\Entity\Patient;
use App\Infrastructure\Entity\User;
use Doctrine\Common\DataFixtures\Executor\ORMExecutor;
use Doctrine\Common\DataFixtures\Loader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Carga el grupo "demo" (en modo append, sin purgar) dentro de una transacción que se
 * revierte al terminar cada test, para no contaminar al resto de la suite.
 */
class DemoFixturesTest extends KernelTestCase
{
    private const ALLERGY_KEYWORDS = [
        'Gluten' => ['trigo', 'avena', 'pasta integral', 'pan integral'],
        'Lactosa' => ['yogur natural', 'leche', 'queso'],
        'Frutos secos' => ['almendra', 'nuez', 'nueces', 'avellana'],
    ];
    private const ANIMAL_KEYWORDS = ['pollo', 'pavo', 'merluza', 'salmón', 'huevo', 'ternera', 'yogur natural', 'leche', 'queso'];

    private EntityManagerInterface $em;
    private UserPasswordHasherInterface $hasher;

    protected function setUp(): void
    {
        self::bootKernel();
        $container = static::getContainer();
        $this->em = $container->get('doctrine.orm.entity_manager');
        $this->hasher = $container->get(UserPasswordHasherInterface::class);
        $this->em->getConnection()->beginTransaction();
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

    private function loadDemo(): void
    {
        $loader = new Loader();
        $loader->addFixture(new UserFixtures($this->hasher, 'test'));
        $loader->addFixture(new PatientFixtures('test'));
        $loader->addFixture(new DietFixtures('test'));
        (new ORMExecutor($this->em))->execute($loader->getFixtures(), true); // true = append, nunca purga
        $this->em->clear();
    }

    /** @return list<Patient> */
    private function demoPatients(): array
    {
        return $this->em->createQuery('SELECT p FROM '.Patient::class.' p WHERE p.medicalHistoryNumber LIKE :prefix ORDER BY p.medicalHistoryNumber')
            ->setParameter('prefix', PatientFixtures::HISTORY_PREFIX.'%')
            ->getResult();
    }

    /** @return list<DietaryPlan> */
    private function demoPlans(): array
    {
        return $this->em->getRepository(DietaryPlan::class)->findBy(['name' => DietFixtures::PLAN_NAME]);
    }

    public function testUsersAreCreatedWithHashedPasswordsAndRoles(): void
    {
        $this->loadDemo();
        $repo = $this->em->getRepository(User::class);

        foreach (DemoCatalog::USERS as $data) {
            $user = $repo->findOneBy(['email' => $data['email']]);
            self::assertNotNull($user, $data['email']);
            self::assertNotSame($data['password'], $user->getPassword(), 'la contraseña no debe guardarse en claro');
            self::assertTrue($this->hasher->isPasswordValid($user, $data['password']));
            self::assertContains($data['roles'][0], $user->getRoles());
            self::assertSame(
                'ROLE_NUTRITIONIST' === $data['roles'][0],
                null !== $user->getNutritionistProfile()
            );
        }
    }

    public function testCountsAndMeasurements(): void
    {
        $this->loadDemo();
        $patients = $this->demoPatients();

        self::assertCount(15, $patients);
        self::assertCount(4, $this->demoPlans());

        $withoutPlan = array_filter($patients, static fn (Patient $p) => 0 === count($p->getDietaryPlans()));
        self::assertGreaterThanOrEqual(3, count($withoutPlan));

        foreach ($patients as $patient) {
            self::assertStringEndsWith('@demo.invalid', (string) $patient->getEmail());
            self::assertNotNull($patient->getNutritionistProfile());

            $measurements = $patient->getMeasurements()->toArray();
            self::assertGreaterThanOrEqual(3, count($measurements));
            self::assertLessThanOrEqual(6, count($measurements));

            usort($measurements, static fn ($a, $b) => $a->getTakenAt() <=> $b->getTakenAt());
            $previous = null;
            foreach ($measurements as $m) {
                self::assertGreaterThan(30, $m->getWeight());
                self::assertGreaterThan(140, $m->getHeight());
                $bmi = $m->getWeight() / (($m->getHeight() / 100) ** 2);
                self::assertGreaterThan(14, $bmi);
                self::assertLessThan(45, $bmi);
                if (null !== $previous) {
                    self::assertGreaterThan($previous->getTakenAt(), $m->getTakenAt());
                    self::assertLessThanOrEqual(3.5, abs($m->getWeight() - $previous->getWeight()), 'salto de peso poco plausible');
                }
                $previous = $m;
            }

            // IMC coherente con la patología registrada.
            $bmi = $previous->getWeight() / (($previous->getHeight() / 100) ** 2);
            $pathologies = mb_strtolower((string) $patient->getPathologies());
            if (str_contains($pathologies, 'obesidad')) {
                self::assertGreaterThanOrEqual(30.0, $bmi, $patient->getMedicalHistoryNumber());
            }
            if (str_contains($pathologies, 'bajo peso')) {
                self::assertLessThan(18.5, $bmi, $patient->getMedicalHistoryNumber());
            }
        }
    }

    public function testPlansHaveCompleteHierarchyAndRespectAllergies(): void
    {
        $this->loadDemo();

        foreach ($this->demoPlans() as $plan) {
            $patient = $plan->getPatient();
            $allergies = array_map(static fn (Allergy $a) => $a->getName(), $patient->getAllergies()->toArray());
            $vegan = str_contains(mb_strtolower((string) $patient->getPathologies()), 'vegana');

            self::assertCount(7, $plan->getDietDays());
            foreach ($plan->getDietDays() as $day) {
                self::assertGreaterThanOrEqual(3, count($day->getMeals()));
                self::assertLessThanOrEqual(5, count($day->getMeals()));
                foreach ($day->getMeals() as $meal) {
                    self::assertGreaterThan(0, count($meal->getMealItems()));
                    foreach ($meal->getMealItems() as $item) {
                        self::assertNotNull($item->getFoodItem());
                        self::assertGreaterThan(0, $item->getQuantity());
                        $food = mb_strtolower((string) $item->getFoodItem()->getName());

                        foreach ($allergies as $allergy) {
                            foreach (self::ALLERGY_KEYWORDS[$allergy] ?? [] as $keyword) {
                                self::assertStringNotContainsString($keyword, $food, sprintf('%s contiene %s (alergia: %s)', $patient->getMedicalHistoryNumber(), $keyword, $allergy));
                            }
                        }
                        if ($vegan) {
                            foreach (self::ANIMAL_KEYWORDS as $keyword) {
                                self::assertStringNotContainsString($keyword, $food, 'alimento animal en plan vegano');
                            }
                        }
                    }
                }
            }
        }
    }

    public function testLoadingTwiceIsIdempotent(): void
    {
        $this->loadDemo();
        $first = [count($this->demoPatients()), count($this->demoPlans()), $this->countRows('measurements'), $this->countRows('food_items'), $this->countRows('allergies')];

        $this->loadDemo();
        $second = [count($this->demoPatients()), count($this->demoPlans()), $this->countRows('measurements'), $this->countRows('food_items'), $this->countRows('allergies')];

        self::assertSame($first, $second);
    }

    public function testFixturesRefuseToRunInProduction(): void
    {
        $this->expectException(\RuntimeException::class);
        (new UserFixtures($this->hasher, 'prod'))->load($this->em);
    }

    private function countRows(string $table): int
    {
        return (int) $this->em->getConnection()->fetchOne(sprintf('SELECT COUNT(*) FROM %s', $table));
    }
}
