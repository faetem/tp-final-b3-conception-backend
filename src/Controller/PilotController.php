<?php

// src/Controller/PilotController.php
namespace App\Controller;

use App\Entity\Pilot;
use App\Entity\Team;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Psr\Log\LoggerInterface;
use App\Repository\PilotRepository;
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
    ): Response {
        try {
            $pilots = $entityManager->getRepository(Pilot::class)->findAll();

            $res = [];
            foreach ($pilots as $pilot) {
                $res[] = [
                    'id' => $pilot->getId(),
                    'firstname' => $pilot->getFirstName(),
                    'lastname' => $pilot->getLastName(),
                    'license_points' => $pilot->getLicensePoints(),
                    'start_date' => $pilot->getStartDate(),
                    'status' => $pilot->getStatus(),
                    'team' => $pilot->getTeam()
                ];
            }

            return new Response(
                json_encode($res), 
                200, 
                ['Content-Type' => 'application/json']);

        } catch (\Exception $exception){
            $logger->error($exception->getMessage());
            return new Response('Something went wrong', 500);
        }
    }

    #[Route(
        '/pilots/titulaires/{season}', 
        name: 'get_pilots_titulaires_by_season', 
        methods: ['GET'], 
        requirements: ['season' => '\d{4}'])]
    public function getPilotsTitulairesBySeason(
        PilotRepository $PilotRepository,
        Request $request,
        int $season,
        LoggerInterface $logger
    ): Response {
        try {
            
            $pilots = $PilotRepository->findPilotsTitulairesBySeason($season);

            $res = [];
            foreach ($pilots as $pilot) {
                $res[] = [
                    'id' => $pilot->getId(),
                    'firstname' => $pilot->getFirstName(),
                    'lastname' => $pilot->getLastName(),
                    'team' => $pilot->getTeam()->getName()
                ];
            }

            return new Response(
                json_encode($res), 
                200, 
                ['Content-Type' => 'application/json']
            );

        }  catch (\Exception $exception){
            $logger->error($exception->getMessage());
            return new Response('Something went wrong', 500);
        }
    }

    #[Route(
        '/teams/{teamId}/pilots/edit/{pilotId}', 
        name: 'edit_pilot_by_team', 
        methods:['PATCH'], 
        requirements: ['teamId' => '\d+', 'pilotId' => '\d+'])]
    public function editPilotByTeam(
        EntityManagerInterface $entityManager, 
        int $teamId, 
        int $pilotId, 
        Request $request,
        ValidatorInterface $validator,
        LoggerInterface $logger
    ): Response {
        try {
            $team = $entityManager->getRepository(Team::class)->find($teamId);
            if (!$team) {
                return new Response('No team found for id ' . $teamId, 404);
            }

            $pilot = $entityManager->getRepository(Pilot::class)->find($pilotId);

            if (!$pilot || $pilot->getTeam() !== $team) {
                return new Response('No pilot found for id ' . $pilotId . ' in this team', 404);
            }

            $body = json_decode($request->getContent(), true);

            if (isset($body['firstname'])){
                $pilot->setFirstName($body['firstname']);
            }
            if (isset($body['lastname'])) {
                $pilot->setLastName($body['lastname']);
            }

            if (isset($body['start_date'])){
                $pilot->createDate($body['start_date']);

                if (!$date) {
                    return new Response('start_date must use the format YYYY-MM-DD', 400);
                }

                $pilot->setStartDate($date);
            }

            if (isset($body['status'])) {
                if ($body['status'] === 'titulaire' && $pilot->getType() !== 'titulaire') {
                    $countTitulaires = $entityManager->getRepository(Pilot::class)->count([
                        'team' => $team,
                        'status'   => 'titulaire',
                    ]);

                    if ($countTitulaires >= 3) {
                        return new Response('This team already has 2 titulaires', 400);
                    }
                }

                $pilote->setStatus($body['status']);
            }

            $res = [
                'id'            => $pilot->getId(),
                'firstname'        => $pilot->getFirstName(),
                'lastname'           => $pilot->getLastName(),
                'status'          => $pilot->getStatus(),
                'license_points' => $pilot->getLicensePoints(),
                'start_date'   => $pilot->getStartDate()->format('Y-m-d'),
                'team'        => [
                    'id'  => $pilot->getTeam()->getId(),
                    'name' => $pilot->getTeam()->getName(),
            ],
            ];
            
            $errors = $validator->validate($pilot);

            if (count($errors) > 0) {
                return new Response((string) $errors, 400);
            }

            $entityManager->flush();

            return new Response(
                json_encode($res),
                200
            );

        } catch (\Exception $exception){
            $logger->error($exception->getMessage());
            return new Response('Something went wrong', 500);
        }
    }

    private function createDate(mixed $val): ?\DateTime {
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