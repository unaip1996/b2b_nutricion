<?php

declare(strict_types=1);

namespace App\Infrastructure\DataFixtures\Demo;

use App\Infrastructure\Entity\NutritionistProfile;
use App\Infrastructure\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/** 1 admin + 2 nutricionistas de demostración. Idempotente por email. */
class UserFixtures extends Fixture implements FixtureGroupInterface
{
    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
        #[Autowire('%kernel.environment%')] private readonly string $environment,
    ) {
    }

    public static function getGroups(): array
    {
        return ['demo'];
    }

    public function load(ObjectManager $manager): void
    {
        DemoEnvironmentGuard::assertNotProd($this->environment);

        $repo = $manager->getRepository(User::class);
        foreach (DemoCatalog::USERS as $data) {
            if (null !== $repo->findOneBy(['email' => $data['email']])) {
                continue;
            }

            $user = new User();
            $user->setEmail($data['email']);
            $user->setRoles($data['roles']);
            $user->setPassword($this->passwordHasher->hashPassword($user, $data['password']));
            $manager->persist($user);

            if (in_array('ROLE_NUTRITIONIST', $data['roles'], true)) {
                $profile = new NutritionistProfile();
                $profile->setAccount($user);
                $user->setNutritionistProfile($profile);
                $manager->persist($profile);
            }
        }

        $manager->flush();
    }
}
