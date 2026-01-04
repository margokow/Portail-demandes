<?php

namespace App\DataFixtures;

use App\Entity\Demande;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory as FakerFactory;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(private UserPasswordHasherInterface $passwordHasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        $faker = FakerFactory::create('fr_FR');

        // ----------------------------
        // USERS
        // ----------------------------
        $password = 'Password123';

        $agent = new User();
        $agent->setEmail('agent@test.local');
        $agent->setRoles(['ROLE_USER']);
        $agent->setPassword($this->passwordHasher->hashPassword($agent, $password));
        $manager->persist($agent);

        $valideur = new User();
        $valideur->setEmail('valideur@test.local');
        $valideur->setRoles(['ROLE_VALIDATEUR']);
        $valideur->setPassword($this->passwordHasher->hashPassword($valideur, $password));
        $manager->persist($valideur);

        $admin = new User();
        $admin->setEmail('admin@test.local');
        $admin->setRoles(['ROLE_ADMIN']);
        $admin->setPassword($this->passwordHasher->hashPassword($admin, $password));
        $manager->persist($admin);

        // Quelques agents supplémentaires (facultatif)
        $otherAgents = [];
        for ($i = 0; $i < 3; $i++) {
            $u = new User();
            $u->setEmail('agent'.$i.'@test.local');
            $u->setRoles(['ROLE_USER']);
            $u->setPassword($this->passwordHasher->hashPassword($u, $password));
            $manager->persist($u);
            $otherAgents[] = $u;
        }

        // ----------------------------
        // DEMANDES
        // ----------------------------
        $categories = ['Accès', 'Incident', 'Matériel', 'Logiciel', 'Administratif'];
        $priorites = ['BASSE', 'NORMALE', 'HAUTE', 'URGENTE'];

        // 4 brouillons (visibles seulement par leur créateur et admin)
        for ($i = 0; $i < 4; $i++) {
            $d = new Demande();
            $d->setTitre('Brouillon - '.$faker->sentence(4));
            $d->setDescription($faker->paragraph(3));
            $d->setCategorie($faker->randomElement($categories));
            $d->setPriorite('NORMALE');
            $d->setStatut('BROUILLON');
            $d->setCreatedBy($faker->randomElement(array_merge([$agent], $otherAgents)));
            $manager->persist($d);
        }

        // 3 soumises
        for ($i = 0; $i < 3; $i++) {
            $d = new Demande();
            $d->setTitre('Soumise - '.$faker->sentence(4));
            $d->setDescription($faker->paragraph(3));
            $d->setCategorie($faker->randomElement($categories));
            $d->setPriorite($faker->randomElement($priorites));
            $d->setStatut('SOUMISE');
            $d->setCreatedBy($faker->randomElement(array_merge([$agent], $otherAgents)));
            $submittedAt = new \DateTimeImmutable('-'.rand(1, 5).' days');
            $d->setSubmittedAt($submittedAt);
            $d->setUpdatedAt($submittedAt);
            $manager->persist($d);
        }

        // 3 en cours (assignées au valideur)
        for ($i = 0; $i < 3; $i++) {
            $d = new Demande();
            $d->setTitre('En cours - '.$faker->sentence(4));
            $d->setDescription($faker->paragraph(3));
            $d->setCategorie($faker->randomElement($categories));
            $d->setPriorite($faker->randomElement($priorites));
            $d->setStatut('EN_COURS');
            $d->setCreatedBy($faker->randomElement(array_merge([$agent], $otherAgents)));
            $d->setAssignedTo($valideur);

            $submittedAt = new \DateTimeImmutable('-'.rand(4, 10).' days');
            $d->setSubmittedAt($submittedAt);
            $d->setUpdatedAt(new \DateTimeImmutable('-'.rand(1, 3).' days'));

            $manager->persist($d);
        }

        // 2 terminées
        for ($i = 0; $i < 2; $i++) {
            $d = new Demande();
            $d->setTitre('Terminée - '.$faker->sentence(4));
            $d->setDescription($faker->paragraph(3));
            $d->setCategorie($faker->randomElement($categories));
            $d->setPriorite($faker->randomElement($priorites));
            $d->setStatut('TERMINEE');
            $d->setCreatedBy($faker->randomElement(array_merge([$agent], $otherAgents)));
            $d->setAssignedTo($valideur);

            $submittedAt = new \DateTimeImmutable('-'.rand(8, 15).' days');
            $closedAt = new \DateTimeImmutable('-'.rand(1, 7).' days');
            $d->setSubmittedAt($submittedAt);
            $d->setClosedAt($closedAt);
            $d->setUpdatedAt($closedAt);

            $manager->persist($d);
        }

        // 2 rejetées
        for ($i = 0; $i < 2; $i++) {
            $d = new Demande();
            $d->setTitre('Rejetée - '.$faker->sentence(4));
            $d->setDescription($faker->paragraph(3));
            $d->setCategorie($faker->randomElement($categories));
            $d->setPriorite($faker->randomElement($priorites));
            $d->setStatut('REJETEE');
            $d->setCreatedBy($faker->randomElement(array_merge([$agent], $otherAgents)));
            $d->setAssignedTo($valideur);

            $submittedAt = new \DateTimeImmutable('-'.rand(8, 15).' days');
            $closedAt = new \DateTimeImmutable('-'.rand(1, 7).' days');
            $d->setSubmittedAt($submittedAt);
            $d->setClosedAt($closedAt);
            $d->setUpdatedAt($closedAt);
            $d->setRejectionReason('Informations insuffisantes / demande incomplète.');

            $manager->persist($d);
        }

        $manager->flush();
    }
}
