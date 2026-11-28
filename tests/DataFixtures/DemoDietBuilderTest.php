<?php

declare(strict_types=1);

namespace App\Tests\DataFixtures;

use App\Infrastructure\DataFixtures\Demo\DemoCatalog;
use App\Infrastructure\DataFixtures\Demo\DemoDietBuilder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Invariantes del catálogo y del generador de planes (lógica pura, sin base de datos). */
class DemoDietBuilderTest extends TestCase
{
    /** Palabras clave independientes de los flags del catálogo (doble comprobación). */
    private const FORBIDDEN_KEYWORDS = [
        DemoCatalog::GLUTEN => ['trigo', 'avena', 'pasta integral', 'pan integral', 'cebada', 'centeno', 'cuscús'],
        DemoCatalog::LACTOSE => ['yogur natural', 'leche', 'queso', 'nata', 'mantequilla'],
        DemoCatalog::NUTS => ['almendra', 'nuez', 'nueces', 'avellana', 'pistacho', 'anacardo', 'cacahuete'],
        DemoCatalog::ANIMAL => ['pollo', 'pavo', 'merluza', 'salmón', 'huevo', 'ternera', 'yogur natural', 'leche', 'queso'],
        DemoCatalog::SUGAR => ['plátano', 'patata'],
    ];

    public function testCatalogShape(): void
    {
        self::assertCount(15, DemoCatalog::PATIENTS);
        self::assertCount(3, DemoCatalog::USERS);

        $withPlan = array_filter(DemoCatalog::PATIENTS, static fn (array $p) => null !== $p['plan']);
        self::assertCount(4, $withPlan);
        self::assertGreaterThanOrEqual(3, count(DemoCatalog::PATIENTS) - count($withPlan));

        $codes = array_column(DemoCatalog::PATIENTS, 'code');
        self::assertSame($codes, array_unique($codes));

        foreach (DemoCatalog::PATIENTS as $p) {
            self::assertGreaterThanOrEqual(3, $p['n']);
            self::assertLessThanOrEqual(6, $p['n']);
        }
    }

    public function testFoodMacrosAreEnergyCoherent(): void
    {
        foreach (DemoCatalog::FOODS as [$name, , $kcal, $protein, $carbs, $fat]) {
            $computed = 4 * $protein + 4 * $carbs + 9 * $fat;
            self::assertEqualsWithDelta($kcal, $computed, max(10, $kcal * 0.10), sprintf('kcal incoherentes para "%s"', $name));
        }
    }

    /** @return iterable<string,array{0:array<string,mixed>}> */
    public static function plannedPatients(): iterable
    {
        foreach (DemoCatalog::PATIENTS as $p) {
            if (null !== $p['plan']) {
                yield 'paciente '.$p['code'] => [$p];
            }
        }
    }

    /** @param array<string,mixed> $patient */
    #[DataProvider('plannedPatients')]
    public function testPlanStructureAndEnergy(array $patient): void
    {
        $foods = DemoCatalog::foodsByName();
        $days = DemoDietBuilder::build($patient['plan'], $patient['restrict']);

        self::assertCount(7, $days);
        foreach ($days as $i => $day) {
            self::assertSame($i + 1, $day['dayNumber']);
            self::assertGreaterThanOrEqual(3, count($day['meals']));
            self::assertLessThanOrEqual(5, count($day['meals']));

            $kcal = $protein = $carbs = $fat = 0.0;
            foreach ($day['meals'] as $meal) {
                self::assertNotEmpty($meal['items']);
                foreach ($meal['items'] as $item) {
                    $f = $foods[$item['food']];
                    $q = $item['quantity'] / 100;
                    $kcal += $f[2] * $q;
                    $protein += $f[3] * $q;
                    $carbs += $f[4] * $q;
                    $fat += $f[5] * $q;
                }
            }

            self::assertEqualsWithDelta($patient['plan'], $kcal, $patient['plan'] * 0.08, 'kcal diarias fuera de objetivo');
            $macroKcal = 4 * $protein + 4 * $carbs + 9 * $fat;
            self::assertEqualsWithDelta(1.0, $macroKcal / $kcal, 0.08);
            self::assertGreaterThanOrEqual(0.15, 4 * $protein / $kcal, 'proteína < 15 %');
            self::assertLessThanOrEqual(0.35, 4 * $protein / $kcal, 'proteína > 35 %');
            self::assertGreaterThanOrEqual(0.35, 4 * $carbs / $kcal, 'hidratos < 35 %');
            self::assertLessThanOrEqual(0.65, 4 * $carbs / $kcal, 'hidratos > 65 %');
            self::assertGreaterThanOrEqual(0.15, 9 * $fat / $kcal, 'grasa < 15 %');
            self::assertLessThanOrEqual(0.40, 9 * $fat / $kcal, 'grasa > 40 %');
        }
    }

    /** @param array<string,mixed> $patient */
    #[DataProvider('plannedPatients')]
    public function testPlanRespectsRestrictions(array $patient): void
    {
        $foods = DemoCatalog::foodsByName();
        foreach (DemoDietBuilder::build($patient['plan'], $patient['restrict']) as $day) {
            foreach ($day['meals'] as $meal) {
                foreach ($meal['items'] as $item) {
                    $name = $item['food'];
                    foreach ($patient['restrict'] as $flag) {
                        self::assertSame([], array_intersect([$flag], $foods[$name][8]), sprintf('"%s" tiene el flag %s', $name, $flag));
                        foreach (self::FORBIDDEN_KEYWORDS[$flag] as $keyword) {
                            self::assertStringNotContainsStringIgnoringCase($keyword, $name, sprintf('"%s" incumple la restricción %s', $name, $flag));
                        }
                    }
                }
            }
        }
    }

    public function testBuilderIsDeterministic(): void
    {
        self::assertSame(
            DemoDietBuilder::build(1800, [DemoCatalog::GLUTEN], 3),
            DemoDietBuilder::build(1800, [DemoCatalog::GLUTEN], 3)
        );
    }
}
