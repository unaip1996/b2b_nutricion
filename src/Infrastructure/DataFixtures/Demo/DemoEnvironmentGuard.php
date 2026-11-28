<?php

declare(strict_types=1);

namespace App\Infrastructure\DataFixtures\Demo;

/**
 * Los datos de demostración no deben cargarse en producción por accidente.
 * En prod solo se permite con la variable de entorno explícita ALLOW_DEMO_SEED=1.
 */
final class DemoEnvironmentGuard
{
    public const OPT_IN_VARIABLE = 'ALLOW_DEMO_SEED';

    public static function assertNotProd(string $kernelEnvironment): void
    {
        $appEnv = (string) ($_SERVER['APP_ENV'] ?? $_ENV['APP_ENV'] ?? getenv('APP_ENV') ?: '');
        $isProd = false;
        foreach ([$kernelEnvironment, $appEnv] as $env) {
            if (in_array(strtolower($env), ['prod', 'production'], true)) {
                $isProd = true;
            }
        }

        if ($isProd && '1' !== self::optIn()) {
            throw new \RuntimeException(sprintf(
                'Operación rechazada: el seed de demostración no puede ejecutarse con APP_ENV=prod salvo opt-in explícito (%s=1).',
                self::OPT_IN_VARIABLE
            ));
        }
    }

    private static function optIn(): string
    {
        return (string) ($_SERVER[self::OPT_IN_VARIABLE] ?? $_ENV[self::OPT_IN_VARIABLE] ?? getenv(self::OPT_IN_VARIABLE) ?: '');
    }
}
