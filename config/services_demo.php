<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

// Registra las fixtures de demo solo si doctrine-fixtures-bundle está instalado (require-dev).
return static function (ContainerConfigurator $container): void {
    if (!class_exists(Doctrine\Bundle\FixturesBundle\Fixture::class)) {
        return;
    }

    $container->services()
        ->defaults()->autowire()->autoconfigure()
        ->load('App\\Infrastructure\\DataFixtures\\Demo\\', '../src/Infrastructure/DataFixtures/Demo/')
        ->exclude([
            '../src/Infrastructure/DataFixtures/Demo/DemoCatalog.php',
            '../src/Infrastructure/DataFixtures/Demo/DemoDietBuilder.php',
            '../src/Infrastructure/DataFixtures/Demo/DemoEnvironmentGuard.php',
        ]);
};
