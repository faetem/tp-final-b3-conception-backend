<?php

namespace App\Controller;

use App\Entity\Team;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class TeamController
{
    #[Route(
        '/teams', 
        name: 'get_all_teams', 
        methods: ['GET'])]
    public function getAllTeams(
        EntityManagerInterface $entityManager,
        LoggerInterface $logger
    ): Response {
        try {
            $teams = $entityManager->getRepository(Team::class)->findAll();

            $res = [];
            foreach ($teams as $team) {
                $pilots = [];
                foreach ($team->getPilots() as $pilot) {
                    $pilots[] = [
                        'id'     => $pilot->getId(),
                        'firstname' => $pilot->getFirstName(),
                        'lastname'    => $pilot->getLastName(),
                        'status'   => $pilot->getStatus(),
                    ];
                }

                $res[] = [
                    'id'      => $team->getId(),
                    'name'     => $team->getName(),
                    'engine'  => $team->getEngine(),
                    'pilots' => $pilots,
                ];
            }

            return new Response(
                json_encode($res), 
                200
            );
        } catch (\Exception $exception) {
            $logger->error($exception->getMessage());

            return new Response('Something went wrong', 500);
        }
    }
}
