<?php

namespace App\Service;

use App\Entity\PenaltyRegistry;
use App\Entity\Pilot;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener;
use Doctrine\ORM\Events;
use Psr\Log\LoggerInterface;

// Se déclenche automatiquement lors de l'ajout (persist) d'une infraction
#[AsEntityListener(event: Events::prePersist, method: 'applyPenalty', entity: PenaltyRegistry::class)]
class PenaltyRegistryService
{
    public function __construct(private LoggerInterface $logger)
    {
    }

    // Un pilote ne peut pas dépasser 12 points d'infraction au total
    public function canApply(Pilot $pilot, int $penaltyPoints): bool
    {
        return $penaltyPoints <= $pilot->getLicensePoints();
    }

    public function applyPenalty(PenaltyRegistry $penalty): void
    {
        $pilot = $penalty->getPilot();

        if ($pilot === null || $penalty->getPenaltyPoints() === null) {
            return;
        }

        $remainingPoints = $pilot->getLicensePoints() - $penalty->getPenaltyPoints();

        if ($remainingPoints < 0) {
            $remainingPoints = 0;
        }

        $pilot->setLicensePoints($remainingPoints);

        // moins de 1 point : le pilote passe en statut "suspendu"
        if ($remainingPoints < 1) {
            $pilot->setStatus(Pilot::STATUS_SUSPENDU);
            $this->logger->info('Pilot ' . $pilot->getId() . ' suspended (no license points left)');
        }
    }
}
