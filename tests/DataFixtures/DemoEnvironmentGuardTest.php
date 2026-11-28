<?php

declare(strict_types=1);

namespace App\Tests\DataFixtures;

use App\Infrastructure\DataFixtures\Demo\DemoEnvironmentGuard;
use PHPUnit\Framework\TestCase;

class DemoEnvironmentGuardTest extends TestCase
{
    protected function tearDown(): void
    {
        unset($_SERVER[DemoEnvironmentGuard::OPT_IN_VARIABLE], $_ENV[DemoEnvironmentGuard::OPT_IN_VARIABLE]);
        putenv(DemoEnvironmentGuard::OPT_IN_VARIABLE);
    }

    public function testNonProdEnvironmentsAreAllowed(): void
    {
        DemoEnvironmentGuard::assertNotProd('dev');
        DemoEnvironmentGuard::assertNotProd('test');
        $this->addToAssertionCount(1);
    }

    public function testProdIsRefusedWithoutOptIn(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('APP_ENV=prod');
        DemoEnvironmentGuard::assertNotProd('prod');
    }

    public function testProdIsRefusedWithWrongOptInValue(): void
    {
        $_SERVER[DemoEnvironmentGuard::OPT_IN_VARIABLE] = 'true';
        $this->expectException(\RuntimeException::class);
        DemoEnvironmentGuard::assertNotProd('prod');
    }

    public function testProdIsAllowedOnlyWithExplicitOptIn(): void
    {
        $_SERVER[DemoEnvironmentGuard::OPT_IN_VARIABLE] = '1';
        DemoEnvironmentGuard::assertNotProd('prod');
        $this->addToAssertionCount(1);
    }
}
