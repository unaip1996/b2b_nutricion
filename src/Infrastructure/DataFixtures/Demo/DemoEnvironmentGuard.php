<?php

declare(strict_types=1);

namespace App\Infrastructure\DataFixtures\Demo;

/**
 * Los datos de demostración jamás deben cargarse en producción.
 */
final class DemoEnvironmentGuard
{
    public static function assertNotProd(string $kernelEnvironment): void
    {
        $envVar = $_SERVER['APP_ENV'] ?? $_ENV['APP_ENV'] ?? getenv('APP_ENV') ?: '';

        foreach ([$kernelEnvironment, (string) $envVar] as $env) {
            if (in_array(strtolower($env), ['prod', 'production'], true)) {
                throw new \RuntimeException('Operación rechazada: el seed de demostración no puede ejecutarse con APP_ENV=prod.');
            }
        }
    }
}
