<?php

namespace App\Service;

use App\Entity\PenaltyRegistry;
use App\Entity\Pilot;

class PenaltyRegistryService
{
    public function applyPenalty(PenaltyRegistry $penalty): void
    {
        $pilot = $penalty->getPilot();

        if ($pilot === null || $penalty->getPenalitePoints() === null) {
            return;
        }

        $remainingPoints = $pilot->getLicensePoints() - $penalty->getPenalitePoints();

        if ($pointsRestants < 0) {
            $pointsRestants = 0;
        }

        $pilote->setPointsLicence($pointsRestants);

        if ($pointsRestants < 1) {
            $pilot->setStatut(Pilot::STATUT_SUSPENDU);
        }
    }
}
