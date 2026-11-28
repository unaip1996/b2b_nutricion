<?php

declare(strict_types=1);

namespace App\Infrastructure\DataFixtures\Demo;

use App\Infrastructure\Entity\Allergy;
use App\Infrastructure\Entity\Measurement;
use App\Infrastructure\Entity\NutritionistProfile;
use App\Infrastructure\Entity\Patient;
use App\Infrastructure\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/** 15 pacientes sintéticos con 3-6 mediciones. Idempotente por nº de historia. */
class PatientFixtures extends Fixture implements FixtureGroupInterface, DependentFixtureInterface
{
    public const HISTORY_PREFIX = 'DEMO-';
    private const FAKER_SEED = 20260101;

    public function __construct(
        #[Autowire('%kernel.environment%')] private readonly string $environment,
    ) {
    }

    public static function getGroups(): array
    {
        return ['demo'];
    }

    public function getDependencies(): array
    {
        return [UserFixtures::class];
    }

    public function load(ObjectManager $manager): void
    {
        DemoEnvironmentGuard::assertNotProd($this->environment);

        $anchor = new \DateTimeImmutable(DemoCatalog::ANCHOR_DATE);
        $faker = Factory::create('es_ES');
        $patientRepo = $manager->getRepository(Patient::class);
        $allergyRepo = $manager->getRepository(Allergy::class);

        $nutritionists = [];
        foreach ([DemoCatalog::USERS[1]['email'], DemoCatalog::USERS[2]['email']] as $email) {
            $user = $manager->getRepository(User::class)->findOneBy(['email' => $email]);
            $nutritionists[] = $user?->getNutritionistProfile();
        }

        foreach (DemoCatalog::PATIENTS as $p) {
            $history = self::HISTORY_PREFIX.$p['code'];
            if (null !== $patientRepo->findOneBy(['medicalHistoryNumber' => $history])) {
                continue;
            }

            // Semilla por paciente: el resultado no depende del orden ni de qué pacientes ya existan.
            $faker->seed(self::FAKER_SEED + (int) $p['code']);
            $male = 'Hombre' === $p['gender'];

            $patient = new Patient();
            $patient->setName(sprintf('%s %s %s', $faker->firstName($male ? 'male' : 'female'), $faker->lastName(), $faker->lastName()));
            $patient->setMedicalHistoryNumber($history);
            $patient->setGender($p['gender']);
            $patient->setBirthDate($anchor->modify(sprintf('-%d years -%d days', $p['age'], $faker->numberBetween(0, 364))));
            $patient->setEmail(sprintf('paciente%s@demo.invalid', $p['code']));
            $patient->setPhone('+34 600 000 '.$p['code']);
            $patient->setPathologies($p['pathologies']);
            $patient->setNutritionalGoal($p['goal']);
            $patient->setClinicalNotes($p['notes']);
            $patient->setActiveStatus(true);

            $profile = $nutritionists[$p['nutri']] ?? null;
            if ($profile instanceof NutritionistProfile) {
                $patient->setNutritionistProfile($profile);
            }

            foreach ($p['allergies'] as $allergyName) {
                $allergy = $allergyRepo->findOneBy(['name' => $allergyName]);
                if (null === $allergy) {
                    $allergy = (new Allergy())->setName($allergyName);
                    $manager->persist($allergy);
                    $manager->flush(); // evita duplicados entre pacientes dentro de la misma carga
                }
                $patient->addAllergy($allergy);
            }

            $n = $p['n'];
            for ($i = 0; $i < $n; ++$i) {
                $progress = $n > 1 ? $i / ($n - 1) : 1;
                $weight = $p['w0'] + ($p['w1'] - $p['w0']) * $progress;
                if ($i > 0 && $i < $n - 1) {
                    $weight += $faker->randomFloat(1, -0.4, 0.4); // ruido plausible, solo en puntos intermedios
                }
                $weight = round($weight, 1);
                $bmi = $weight / (($p['height'] / 100) ** 2);
                // Estimación sintética de % graso (fórmula de Deurenberg) para dar coherencia a la gráfica.
                $bodyFat = round(1.2 * $bmi + 0.23 * $p['age'] - 10.8 * ($male ? 1 : 0) - 5.4, 1);
                $daysBack = (int) round(($n - 1 - $i) * ($p['months'] * 30) / max(1, $n - 1));

                $measurement = new Measurement();
                $measurement->setHeight((float) $p['height']);
                $measurement->setWeight($weight);
                $measurement->setBodyFatPercentage($bodyFat);
                $measurement->setTakenAt($anchor->modify(sprintf('-%d days', $daysBack))->setTime(9, 30));
                $patient->addMeasurement($measurement);
            }

            $manager->persist($patient);
        }

        $manager->flush();
    }
}
