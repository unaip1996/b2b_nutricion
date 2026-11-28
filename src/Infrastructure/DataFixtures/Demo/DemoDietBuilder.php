<?php

declare(strict_types=1);

namespace App\Infrastructure\DataFixtures\Demo;

/**
 * Construye, de forma determinista y sin IA, un plan de 7 días respetando restricciones.
 * Lógica pura (sin Doctrine) para poder probarla de forma aislada.
 */
final class DemoDietBuilder
{
    private const DAY_MEAL_COUNTS = [4, 5, 4, 3, 5, 4, 4];

    /** Definición de ingestas: nombre, hora y composición (rol => peso energético dentro de la ingesta). */
    private const MEAL_TYPES = [
        'Desayuno' => ['08:00', [DemoCatalog::BREAKFAST_CARB => .45, DemoCatalog::DAIRY => .30, DemoCatalog::FRUIT => .25]],
        'Media mañana' => ['11:00', [DemoCatalog::FRUIT => .50, DemoCatalog::FAT_SNACK => .50]],
        'Comida' => ['14:00', [DemoCatalog::CARB => .37, DemoCatalog::PROTEIN => .35, DemoCatalog::VEG => .08, DemoCatalog::FAT_MAIN => .20]],
        'Merienda' => ['17:30', [DemoCatalog::FRUIT => .50, DemoCatalog::DAIRY => .50]],
        'Cena' => ['21:00', [DemoCatalog::PROTEIN => .42, DemoCatalog::VEG => .12, DemoCatalog::CARB => .28, DemoCatalog::FAT_MAIN => .18]],
    ];

    /** Reparto energético diario según nº de ingestas. */
    private const MEAL_SHARES = [
        3 => ['Desayuno' => .25, 'Comida' => .45, 'Cena' => .30],
        4 => ['Desayuno' => .25, 'Comida' => .40, 'Merienda' => .10, 'Cena' => .25],
        5 => ['Desayuno' => .22, 'Media mañana' => .10, 'Comida' => .35, 'Merienda' => .10, 'Cena' => .23],
    ];

    /**
     * @param list<string> $excludedFlags flags de DemoCatalog que el paciente no puede consumir
     *
     * @return list<array{dayNumber:int,meals:list<array{name:string,time:string,items:list<array{food:string,quantity:float,unit:string}>}>}>
     */
    public static function build(int $targetKcal, array $excludedFlags, int $variant = 0): array
    {
        $pools = self::pools($excludedFlags);
        $foods = DemoCatalog::foodsByName();
        $days = [];

        foreach (self::DAY_MEAL_COUNTS as $dayIndex => $mealCount) {
            $meals = [];
            $mealIndex = 0;
            foreach (self::MEAL_SHARES[$mealCount] as $mealName => $share) {
                [$time, $composition] = self::MEAL_TYPES[$mealName];
                $mealKcal = $targetKcal * $share;
                $items = [];
                $roleIndex = 0;
                foreach ($composition as $role => $weight) {
                    $pool = $pools[$role];
                    $pick = $pool[($dayIndex * 3 + $mealIndex * 2 + $roleIndex + $variant) % count($pool)];
                    $kcalPer100 = $foods[$pick][2];
                    $grams = max(5.0, round(($mealKcal * $weight) / $kcalPer100 * 100 / 5) * 5);
                    $items[] = ['food' => $pick, 'quantity' => $grams, 'unit' => $foods[$pick][1]];
                    ++$roleIndex;
                }
                $meals[] = ['name' => $mealName, 'time' => $time, 'items' => self::dedupe($items)];
                ++$mealIndex;
            }
            $days[] = ['dayNumber' => $dayIndex + 1, 'meals' => $meals];
        }

        return $days;
    }

    /**
     * @param list<string> $excludedFlags
     *
     * @return array<string,list<string>> nombres de alimento permitidos por rol
     */
    public static function pools(array $excludedFlags): array
    {
        $pools = [];
        foreach (DemoCatalog::FOODS as [$name, , , , , , , $role, $flags]) {
            if ([] !== array_intersect($flags, $excludedFlags)) {
                continue;
            }
            $pools[$role][] = $name;
        }
        foreach ([DemoCatalog::CARB, DemoCatalog::BREAKFAST_CARB, DemoCatalog::PROTEIN, DemoCatalog::VEG, DemoCatalog::FRUIT, DemoCatalog::DAIRY, DemoCatalog::FAT_MAIN, DemoCatalog::FAT_SNACK] as $role) {
            if (empty($pools[$role])) {
                throw new \LogicException(sprintf('Sin alimentos permitidos para el rol "%s" con las restricciones dadas.', $role));
            }
        }

        return $pools;
    }

    /**
     * Si un mismo alimento aparece dos veces en una ingesta se fusionan las cantidades.
     *
     * @param list<array{food:string,quantity:float,unit:string}> $items
     *
     * @return list<array{food:string,quantity:float,unit:string}>
     */
    private static function dedupe(array $items): array
    {
        $merged = [];
        foreach ($items as $item) {
            if (isset($merged[$item['food']])) {
                $merged[$item['food']]['quantity'] += $item['quantity'];
            } else {
                $merged[$item['food']] = $item;
            }
        }

        return array_values($merged);
    }
}
