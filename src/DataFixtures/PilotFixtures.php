<?php

// src/DataFixtures/PilotFixtures.php
namespace App\DataFixtures;

use App\Entity\Pilot;
use App\Entity\Team;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class PilotFixtures extends Fixture implements DependentFixtureInterface
{
    private const PILOTS = [
        [['Luca', 'Moretti'], ['Hugo', 'Lambert'], ['Enzo', 'Ricci']],
        [['Felix', 'Wagner'], ['Jonas', 'Keller'], ['Paul', 'Brandt']],
        [['Oliver', 'Hughes'], ['Jack', 'Turner'], ['Liam', 'Walsh']],
        [['Mateo', 'Garcia'], ['Sven', 'de Vries'], ['Kenji', 'Sato']],
        [['Noah', 'Martin'], ['Diego', 'Alvarez'], ['Arthur', 'Petit']],
    ];

    public function load(ObjectManager $manager): void
    {
        foreach (self::PILOTS as $teamIndex => $pilots) {
            $team = $this->getReference(TeamFixtures::TEAM_REFERENCE . $teamIndex, Team::class);

            foreach ($pilots as $i => [$firstName, $lastName]) {
                $pilot = new Pilot();
                $pilot->setFirstName($firstName);
                $pilot->setLastName($lastName);
                $pilot->setLicensePoints(12);
                $pilot->setStartDate($this->randomStartDate());
                $pilot->setStatus($i < 2 ? 'titulaire' : 'reserviste');
                $pilot->setTeam($team);

                $manager->persist($pilot);
            }
        }

        $manager->flush();
    }

    private function randomStartDate(): \DateTime {
    $min = (new \DateTime('2022-01-01'))->getTimestamp();
    $max = (new \DateTime('2026-12-16'))->getTimestamp(); 

    return (new \DateTime())
        ->setTimestamp(random_int($min, $max))
        ->setTime(0, 0);
    }

    public function getDependencies(): array
    {
        return [TeamFixtures::class];
    }
}