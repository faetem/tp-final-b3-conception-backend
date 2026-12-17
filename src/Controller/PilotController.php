<?php

// src/Controller/PilotController.php
namespace App\Controller;

use App\Entity\Pilot;
use App\Entity\Team;
use App\Repository\PilotRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class PilotController
{
    #[Route(
        '/pilots',
        name: 'get_all_pilots',
        methods: ['GET'])]
    public function getAllPilots(
        EntityManagerInterface $entityManager,
        LoggerInterface $logger
    ): JsonResponse {
        try {
            $pilots = $entityManager->getRepository(Pilot::class)->findAll();

            $res = [];
            foreach ($pilots as $pilot) {
                $res[] = $this->pilotToArray($pilot);
            }

            return new JsonResponse($res, 200);
        } catch (\Exception $exception) {
            $logger->error($exception->getMessage());

            return new JsonResponse(['error' => 'Something went wrong'], 500);
        }
    }

    #[Route(
        '/pilots/titulaires/{season}',
        name: 'get_pilots_titulaires_by_season',
        methods: ['GET'],
        requirements: ['season' => '\d{4}'])]
    public function getPilotsTitulairesBySeason(
        PilotRepository $pilotRepository,
        int $season,
        LoggerInterface $logger
    ): JsonResponse {
        try {
            $pilots = $pilotRepository->findPilotsTitulairesBySeason($season);

            $res = [];
            foreach ($pilots as $pilot) {
                $res[] = [
                    'id' => $pilot->getId(),
                    'firstname' => $pilot->getFirstName(),
                    'lastname' => $pilot->getLastName(),
                    'team' => [
                        'id' => $pilot->getTeam()->getId(),
                        'name' => $pilot->getTeam()->getName(),
                        'engine' => $pilot->getTeam()->getEngine(),
                    ],
                ];
            }

            return new JsonResponse($res, 200);
        } catch (\Exception $exception) {
            $logger->error($exception->getMessage());

            return new JsonResponse(['error' => 'Something went wrong'], 500);
        }
    }

    #[Route(
        '/teams/{teamId}/pilots/edit/{pilotId}',
        name: 'edit_pilot_by_team',
        methods: ['PATCH'],
        requirements: ['teamId' => '\d+', 'pilotId' => '\d+'])]
    public function editPilotByTeam(
        EntityManagerInterface $entityManager,
        int $teamId,
        int $pilotId,
        Request $request,
        ValidatorInterface $validator,
        LoggerInterface $logger
    ): JsonResponse {
        try {
            $team = $entityManager->getRepository(Team::class)->find($teamId);
            if (!$team) {
                return new JsonResponse(['error' => 'No team found for id ' . $teamId], 404);
            }

            $pilot = $entityManager->getRepository(Pilot::class)->find($pilotId);
            if (!$pilot || $pilot->getTeam() !== $team) {
                return new JsonResponse(['error' => 'No pilot found for id ' . $pilotId . ' in this team'], 404);
            }

            $body = json_decode($request->getContent(), true);
            if (!is_array($body)) {
                return new JsonResponse(['error' => 'Invalid JSON body'], 400);
            }

            $wasTitulaire = $pilot->getStatus() === Pilot::STATUS_TITULAIRE;

            foreach (['firstname', 'lastname', 'start_date', 'status'] as $field) {
                if (isset($body[$field]) && !is_string($body[$field])) {
                    return new JsonResponse(['error' => $field . ' must be a string'], 400);
                }
            }
            if (isset($body['team_id']) && !is_int($body['team_id'])) {
                return new JsonResponse(['error' => 'team_id must be an integer'], 400);
            }

            if (isset($body['firstname'])) {
                $pilot->setFirstName($body['firstname']);
            }

            if (isset($body['lastname'])) {
                $pilot->setLastName($body['lastname']);
            }

            if (isset($body['start_date'])) {
                $date = $this->createDate($body['start_date']);
                if (!$date) {
                    return new JsonResponse(['error' => 'start_date must use the format YYYY-MM-DD'], 400);
                }
                $pilot->setStartDate($date);
            }

            // transfert vers une autre écurie (un pilote ne court que pour une seule écurie)
            $targetTeam = $team;
            if (isset($body['team_id']) && $body['team_id'] !== $team->getId()) {
                $targetTeam = $entityManager->getRepository(Team::class)->find($body['team_id']);
                if (!$targetTeam) {
                    return new JsonResponse(['error' => 'No team found for id ' . $body['team_id']], 404);
                }

                $countPilots = $entityManager->getRepository(Pilot::class)->count(['team' => $targetTeam]);
                if ($countPilots >= Team::MAX_PILOTS) {
                    return new JsonResponse(['error' => 'This team already has ' . Team::MAX_PILOTS . ' pilots'], 409);
                }

                $pilot->setTeam($targetTeam);
            }

            if (isset($body['status'])) {
                if (!in_array($body['status'], [Pilot::STATUS_TITULAIRE, Pilot::STATUS_RESERVISTE], true)) {
                    return new JsonResponse(['error' => 'status must be "titulaire" or "reserviste"'], 400);
                }
                if ($pilot->getStatus() === Pilot::STATUS_SUSPENDU) {
                    return new JsonResponse(['error' => 'This pilot is suspended'], 409);
                }
                $pilot->setStatus($body['status']);
            }

            // 2 titulaires maximum par écurie
            if ($pilot->getStatus() === Pilot::STATUS_TITULAIRE) {
                $titulaires = $entityManager->getRepository(Pilot::class)->count([
                    'team' => $targetTeam,
                    'status' => Pilot::STATUS_TITULAIRE,
                ]);
                // le pilote lui-même est déjà compté s'il était titulaire dans cette écurie
                $alreadyCounted = $targetTeam === $team && $wasTitulaire;
                if (!$alreadyCounted && $titulaires >= Team::MAX_TITULAIRES) {
                    return new JsonResponse(['error' => 'This team already has ' . Team::MAX_TITULAIRES . ' titulaires'], 409);
                }
            }

            $errors = $validator->validate($pilot);
            if (count($errors) > 0) {
                $messages = [];
                foreach ($errors as $error) {
                    $messages[$error->getPropertyPath()] = $error->getMessage();
                }

                return new JsonResponse(['errors' => $messages], 422);
            }

            $entityManager->flush();

            return new JsonResponse($this->pilotToArray($pilot), 200);
        } catch (\Exception $exception) {
            $logger->error($exception->getMessage());

            return new JsonResponse(['error' => 'Something went wrong'], 500);
        }
    }

    private function pilotToArray(Pilot $pilot): array
    {
        return [
            'id' => $pilot->getId(),
            'firstname' => $pilot->getFirstName(),
            'lastname' => $pilot->getLastName(),
            'status' => $pilot->getStatus(),
            'license_points' => $pilot->getLicensePoints(),
            'start_date' => $pilot->getStartDate()?->format('Y-m-d'),
            'team' => [
                'id' => $pilot->getTeam()->getId(),
                'name' => $pilot->getTeam()->getName(),
            ],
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
