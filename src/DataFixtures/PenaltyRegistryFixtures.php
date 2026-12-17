<?php

namespace App\DataFixtures;

use App\Entity\PenaltyRegistry;
use App\Entity\Pilot;
use App\Entity\Team;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class PenaltyRegistryFixtures extends Fixture implements DependentFixtureInterface
{
    public function load(ObjectManager $manager): void
    {
        $pilots = $manager->getRepository(Pilot::class)->findBy([], ['id' => 'ASC']);

        // [index pilote, course, description, date, points, amende]
        $pilotPenalties = [
            [0, 'Grand Prix de Bahrein', 'Exces de vitesse dans la voie des stands', '2026-03-01', 2, 5000],
            [0, 'Grand Prix d\'Australie', 'Collision evitable', '2026-03-15', 3, null],
            [3, 'Grand Prix du Japon', 'Non-respect du drapeau jaune', '2026-04-05', 2, null],
            [6, 'Grand Prix de Monaco', 'Conduite dangereuse', '2026-05-24', 12, 20000],
        ];

        foreach ($pilotPenalties as [$index, $race, $description, $date, $points, $fine]) {
            $penalty = new PenaltyRegistry();
            $penalty->setPilot($pilots[$index]);
            $penalty->setRaceName($race);
            $penalty->setDescription($description);
            $penalty->setDate(new \DateTime($date));
            $penalty->setPenaltyPoints($points);
            $penalty->setFineAmount($fine);
            // PenaltyRegistryService retire les points automatiquement au persist
            $manager->persist($penalty);
        }

        $penalty = new PenaltyRegistry();
        $penalty->setTeam($this->getReference(TeamFixtures::TEAM_REFERENCE . '1', Team::class));
        $penalty->setRaceName('Grand Prix de Chine');
        $penalty->setDescription('Relachement dangereux d\'une voiture au stand');
        $penalty->setDate(new \DateTime('2026-04-19'));
        $penalty->setFineAmount(10000);
        $manager->persist($penalty);

        $manager->flush();
    }

    public function getDependencies(): array
    {
        return [PilotFixtures::class];
    }
}
