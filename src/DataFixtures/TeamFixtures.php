<?php

// src/DataFixtures/PilotFixtures.php
namespace App\DataFixtures;

use App\Entity\Team;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class TeamFixtures extends Fixture
{
    public const TEAM_REFERENCE = 'team_';

    private const TEAMS = [
        ['name' => 'Ferrari',         'engine' => 'Ferrari'],
        ['name' => 'Mercedes',        'engine' => 'Mercedes'],
        ['name' => 'McLaren',         'engine' => 'Mercedes'],
        ['name' => 'Red Bull Racing', 'engine' => 'Red Bull Ford'],
        ['name' => 'Aston Martin',    'engine' => 'Honda'],
    ];

    public function load(ObjectManager $manager): void
    {
        foreach (self::TEAMS as $i => $data) {
            $team = new Team();
            $team->setName($data['name']);
            $team->setEngine($data['engine']);

            $manager->persist($team);
            $this->addReference(self::TEAM_REFERENCE . $i, $team);
        }

        $manager->flush();
    }

}
