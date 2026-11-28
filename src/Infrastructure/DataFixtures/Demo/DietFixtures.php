<?php

declare(strict_types=1);

namespace App\Infrastructure\DataFixtures\Demo;

use App\Infrastructure\Entity\DietaryPlan;
use App\Infrastructure\Entity\DietDay;
use App\Infrastructure\Entity\FoodItem;
use App\Infrastructure\Entity\Meal;
use App\Infrastructure\Entity\MealItem;
use App\Infrastructure\Entity\Patient;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/** 4 planes de 7 días creados sin IA para pacientes con restricciones. Idempotente por paciente+nombre. */
class DietFixtures extends Fixture implements FixtureGroupInterface, DependentFixtureInterface
{
    public const PLAN_NAME = '[DEMO] Plan semanal de demostración';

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
        return [PatientFixtures::class];
    }

    public function load(ObjectManager $manager): void
    {
        DemoEnvironmentGuard::assertNotProd($this->environment);

        $foods = $this->loadFoods($manager);
        $anchor = new \DateTimeImmutable(DemoCatalog::ANCHOR_DATE);

        foreach (DemoCatalog::PATIENTS as $index => $p) {
            if (null === $p['plan']) {
                continue; // pacientes reservados para generar plan en directo durante la demo
            }

            $patient = $manager->getRepository(Patient::class)->findOneBy(['medicalHistoryNumber' => PatientFixtures::HISTORY_PREFIX.$p['code']]);
            if (null === $patient) {
                throw new \LogicException('Paciente demo no encontrado: '.$p['code']);
            }
            if ($this->hasDemoPlan($patient)) {
                continue;
            }

            $plan = new DietaryPlan();
            $plan->setPatient($patient);
            $plan->setName(self::PLAN_NAME);
            $plan->setStartDate($anchor);
            $plan->setEndDate($anchor->modify('+6 days'));
            $plan->setKcal($p['plan']);
            $plan->setObservations(sprintf(
                '[DEMO] Plan sintético creado sin IA. Restricciones respetadas: %s.',
                [] === $p['restrict'] ? 'ninguna' : implode(', ', $p['restrict'])
            ));
            $manager->persist($plan);

            foreach (DemoDietBuilder::build($p['plan'], $p['restrict'], $index) as $dayData) {
                $day = new DietDay();
                $day->setDayNumber($dayData['dayNumber']);
                $plan->addDietDay($day);
                $manager->persist($day);

                foreach ($dayData['meals'] as $mealData) {
                    $meal = new Meal();
                    $meal->setName($mealData['name']);
                    $meal->setMealTime(new \DateTimeImmutable($mealData['time']));
                    $day->addMeal($meal);
                    $manager->persist($meal);

                    foreach ($mealData['items'] as $itemData) {
                        $item = new MealItem();
                        $item->setFoodItem($foods[$itemData['food']]);
                        $item->setQuantity($itemData['quantity']);
                        $item->setUnit($itemData['unit']);
                        $meal->addMealItem($item);
                        $manager->persist($item);
                    }
                }
            }
        }

        $manager->flush();
    }

    /** @return array<string,FoodItem> */
    private function loadFoods(ObjectManager $manager): array
    {
        $repo = $manager->getRepository(FoodItem::class);
        $map = [];
        foreach (DemoCatalog::FOODS as [$name, , $kcal, $protein, $carbs, $fat, $category]) {
            $food = $repo->findOneBy(['name' => $name, 'category' => $category]);
            if (null === $food) {
                $food = new FoodItem();
                $food->setName($name);
                $food->setKcalPer100g((float) $kcal);
                $food->setMacros(['proteins' => $protein, 'carbs' => $carbs, 'fats' => $fat]);
                $food->setCategory($category);
                $manager->persist($food);
            }
            $map[$name] = $food;
        }
        $manager->flush();

        return $map;
    }

    private function hasDemoPlan(Patient $patient): bool
    {
        foreach ($patient->getDietaryPlans() as $plan) {
            if (self::PLAN_NAME === $plan->getName()) {
                return true;
            }
        }

        return false;
    }
}
