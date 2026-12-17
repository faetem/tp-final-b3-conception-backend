<?php

namespace App\Controller;

use App\Entity\PenaltyRegistry;
use App\Entity\Pilot;
use App\Entity\Team;
use App\Repository\PenaltyRegistryRepository;
use App\Service\PenaltyRegistryService;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class PenaltyController
{
    #[Route('/penalty/add', name: 'penalty_add', methods: ['POST'])]
    public function addPenalty(
        EntityManagerInterface $entityManager,
        ValidatorInterface $validator,
        PenaltyRegistryService $penaltyService,
        Security $security,
        Request $request,
        LoggerInterface $logger
    ): JsonResponse {
        try {
            // seul un ADMIN peut distribuer des infractions
            if (!$security->isGranted('ROLE_ADMIN')) {
                return new JsonResponse(['error' => 'Access denied : ROLE_ADMIN required'], 403);
            }

            $body = json_decode($request->getContent(), true);

            if (!is_array($body)) {
                return new JsonResponse(['error' => 'Invalid JSON body'], 400);
            }

            $hasPilot = isset($body['pilot_id']);
            $hasTeam = isset($body['team_id']);

            if ($hasPilot === $hasTeam) {
                return new JsonResponse(['error' => 'Send pilot_id OR team_id (only one of them)'], 400);
            }

            if (($hasPilot && !is_int($body['pilot_id'])) || ($hasTeam && !is_int($body['team_id']))) {
                return new JsonResponse(['error' => 'pilot_id / team_id must be an integer'], 400);
            }

            if (!isset($body['penalty_points']) && !isset($body['fine_amount'])) {
                return new JsonResponse(['error' => 'Send penalty_points and/or fine_amount'], 400);
            }

            if (isset($body['penalty_points']) && !is_int($body['penalty_points'])) {
                return new JsonResponse(['error' => 'penalty_points must be an integer'], 400);
            }

            if (isset($body['fine_amount']) && !is_int($body['fine_amount']) && !is_float($body['fine_amount'])) {
                return new JsonResponse(['error' => 'fine_amount must be a number'], 400);
            }

            foreach (['race_name', 'description'] as $field) {
                if (isset($body[$field]) && !is_string($body[$field])) {
                    return new JsonResponse(['error' => $field . ' must be a string'], 400);
                }
            }

            $date = new \DateTime('today');

            if (isset($body['date'])) {
                $date = $this->createDate($body['date']);

                if (!$date) {
                    return new JsonResponse(['error' => 'date must use the format YYYY-MM-DD'], 400);
                }
            }

            $penalty = new PenaltyRegistry();
            $penalty->setRaceName($body['race_name'] ?? null);
            $penalty->setDescription($body['description'] ?? null);
            $penalty->setDate($date);
            $penalty->setPenaltyPoints($body['penalty_points'] ?? null);
            $penalty->setFineAmount(isset($body['fine_amount']) ? (float) $body['fine_amount'] : null);

            if ($hasPilot) {
                $pilot = $entityManager->getRepository(Pilot::class)->find($body['pilot_id']);

                if (!$pilot) {
                    return new JsonResponse(['error' => 'No pilot found for id ' . $body['pilot_id']], 404);
                }

                $penalty->setPilot($pilot);
            } else {
                $team = $entityManager->getRepository(Team::class)->find($body['team_id']);

                if (!$team) {
                    return new JsonResponse(['error' => 'No team found for id ' . $body['team_id']], 404);
                }

                $penalty->setTeam($team);
            }

            $errors = $validator->validate($penalty);

            if (count($errors) > 0) {
                $messages = [];
                foreach ($errors as $error) {
                    $messages[] = $error->getMessage();
                }

                return new JsonResponse(['errors' => $messages], 422);
            }

            // impossible de dépasser 12 points d'infraction pour un pilote
            if ($hasPilot && $penalty->getPenaltyPoints() !== null
                && !$penaltyService->canApply($penalty->getPilot(), $penalty->getPenaltyPoints())) {
                return new JsonResponse([
                    'error' => 'A pilot cannot exceed 12 penalty points (remaining license points: '
                        . $penalty->getPilot()->getLicensePoints() . ')',
                ], 409);
            }

            // PenaltyRegistryService::applyPenalty est déclenché automatiquement au persist
            $entityManager->persist($penalty);
            $entityManager->flush();

            $logger->info('Penalty ' . $penalty->getId() . ' created by ' . $security->getUser()->getUserIdentifier());

            return new JsonResponse($this->penaltyToArray($penalty), 201);
        } catch (\Exception $exception) {
            $logger->error($exception->getMessage());

            return new JsonResponse(['error' => 'Something went wrong'], 500);
        }
    }

    #[Route('/penalty', name: 'penalty_list', methods: ['GET'])]
    public function listPenalties(
        PenaltyRegistryRepository $penaltyRepository,
        Request $request,
        LoggerInterface $logger
    ): JsonResponse {
        try {
            $teamId = $request->query->get('team');
            $pilotId = $request->query->get('pilot');
            $date = $request->query->get('date');

            if ($teamId !== null && !ctype_digit($teamId)) {
                return new JsonResponse(['error' => 'team must be an integer'], 400);
            }

            if ($pilotId !== null && !ctype_digit($pilotId)) {
                return new JsonResponse(['error' => 'pilot must be an integer'], 400);
            }

            $dateFilter = null;
            if ($date !== null) {
                $dateFilter = $this->createDate($date);
                if (!$dateFilter) {
                    return new JsonResponse(['error' => 'date must use the format YYYY-MM-DD'], 400);
                }
            }

            $penalties = $penaltyRepository->findByFilters(
                $teamId !== null ? (int) $teamId : null,
                $pilotId !== null ? (int) $pilotId : null,
                $dateFilter
            );

            $res = [];
            foreach ($penalties as $penalty) {
                $res[] = $this->penaltyToArray($penalty);
            }

            return new JsonResponse($res, 200);
        } catch (\Exception $exception) {
            $logger->error($exception->getMessage());

            return new JsonResponse(['error' => 'Something went wrong'], 500);
        }
    }

    private function penaltyToArray(PenaltyRegistry $penalty): array
    {
        $pilot = null;
        if ($penalty->getPilot()) {
            $pilot = [
                'id' => $penalty->getPilot()->getId(),
                'firstname' => $penalty->getPilot()->getFirstName(),
                'lastname' => $penalty->getPilot()->getLastName(),
                'license_points' => $penalty->getPilot()->getLicensePoints(),
                'status' => $penalty->getPilot()->getStatus(),
            ];
        }

        $team = null;
        if ($penalty->getTeam()) {
            $team = [
                'id' => $penalty->getTeam()->getId(),
                'name' => $penalty->getTeam()->getName(),
            ];
        }

        return [
            'id' => $penalty->getId(),
            'race_name' => $penalty->getRaceName(),
            'description' => $penalty->getDescription(),
            'date' => $penalty->getDate()->format('Y-m-d'),
            'penalty_points' => $penalty->getPenaltyPoints(),
            'fine_amount' => $penalty->getFineAmount(),
            'pilot' => $pilot,
            'team' => $team,
        ];
    }

    private function createDate(mixed $val): ?\DateTime
    {
        if (!is_string($val)) {
            return null;
        }

        $date = \DateTime::createFromFormat('!Y-m-d', $val);

        if (!$date || $date->format('Y-m-d') !== $val) {
            return null;
        }

        return $date;
    }
}
