<?php

namespace App\Controller;

use App\Entity\Team;
use App\Entity\PenaltyRegistry;
use App\Entity\Pilot;
use App\Repository\PenaltyRegistryRepository;
use App\Service\PenaltyRegistryService;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class PenaltyController
{
    #[Route('penalty/add', name: 'infraction_add', methods: ['POST'])]
    public function addInfraction(
        EntityManagerInterface $entityManager,
        ValidatorInterface $validator,
        InfractionService $infractionService,
        Security $security,
        Request $request,
        LoggerInterface $logger
    ): JsonResponse {
        try {
            if (!$security->isGranted('ROLE_ADMIN')) {
                return new JsonResponse(['error' => 'Access denied : ROLE_ADMIN required'], 403);
            }

            $body = json_decode($request->getContent(), true);

            if (!is_array($body)) {
                return new JsonResponse(['error' => 'Invalid JSON body'], 400);
            }

            $aUnPilote  = isset($body['piloteId']);
            $aUneEcurie = isset($body['ecurieId']);

            if ($aUnPilote === $aUneEcurie) {
                return new JsonResponse(['error' => 'Send piloteId OR ecurieId (only one of them)'], 400);
            }

            if (($aUnPilote && !is_int($body['piloteId'])) || ($aUneEcurie && !is_int($body['ecurieId']))) {
                return new JsonResponse(['error' => 'piloteId / ecurieId must be an integer'], 400);
            }

            if (!isset($body['penalitePoints']) && !isset($body['amendeEuros'])) {
                return new JsonResponse(['error' => 'Send penalitePoints and/or amendeEuros'], 400);
            }

            if (isset($body['penalitePoints']) && !is_int($body['penalitePoints'])) {
                return new JsonResponse(['error' => 'penalitePoints must be an integer'], 400);
            }

            if (isset($body['amendeEuros']) && !is_int($body['amendeEuros']) && !is_float($body['amendeEuros'])) {
                return new JsonResponse(['error' => 'amendeEuros must be a number'], 400);
            }

            $date = new \DateTime('today');

            if (isset($body['dateInfraction'])) {
                $date = $this->creerDate($body['dateInfraction']);

                if (!$date) {
                    return new JsonResponse(['error' => 'dateInfraction must use the format YYYY-MM-DD'], 400);
                }
            }

            $infraction = new Infraction();
            $infraction->setNomCourse($body['nomCourse'] ?? null);
            $infraction->setDescription($body['description'] ?? null);
            $infraction->setDateInfraction($date);
            $infraction->setPenalitePoints($body['penalitePoints'] ?? null);
            $infraction->setAmendeEuros($body['amendeEuros'] ?? null);

            if ($aUnPilote) {
                $pilote = $entityManager->getRepository(Pilote::class)->find($body['piloteId']);

                if (!$pilote) {
                    return new JsonResponse(['error' => 'No pilote found for id ' . $body['piloteId']], 404);
                }

                $infraction->setPilote($pilote);
            } else {
                $ecurie = $entityManager->getRepository(Ecurie::class)->find($body['ecurieId']);

                if (!$ecurie) {
                    return new JsonResponse(['error' => 'No ecurie found for id ' . $body['ecurieId']], 404);
                }

                $infraction->setEcurie($ecurie);
            }

            $errors = $validator->validate($infraction);

            if (count($errors) > 0) {
                $messages = [];
                foreach ($errors as $error) {
                    $messages[] = $error->getMessage();
                }

                return new JsonResponse(['errors' => $messages], 400);
            }

            $infractionService->appliquerInfraction($infraction);

            $entityManager->persist($infraction);
            $entityManager->flush();

            $logger->info('Infraction ' . $infraction->getId() . ' created by ' . $security->getUser()->getUserIdentifier());

            return new JsonResponse($this->infractionToArray($infraction), 201);
        } catch (\Throwable $exception) {
            $logger->error($exception->getMessage());

            return new JsonResponse(['error' => 'Something went wrong'], 500);
        }
    }

    #[Route('/api/infraction', name: 'infraction_list', methods: ['GET'])]
    public function listInfractions(
        InfractionRepository $infractionRepository,
        Request $request,
        LoggerInterface $logger
    ): JsonResponse {
        try {
            $ecurieId = $request->query->get('ecurie');
            $piloteId = $request->query->get('pilote');
            $date     = $request->query->get('date');

            if ($ecurieId !== null && !ctype_digit($ecurieId)) {
                return new JsonResponse(['error' => 'ecurie must be an integer'], 400);
            }

            if ($piloteId !== null && !ctype_digit($piloteId)) {
                return new JsonResponse(['error' => 'pilote must be an integer'], 400);
            }

            if ($date !== null && !$this->creerDate($date)) {
                return new JsonResponse(['error' => 'date must use the format YYYY-MM-DD'], 400);
            }

            $infractions = $infractionRepository->findAvecFiltres(
                $ecurieId !== null ? (int) $ecurieId : null,
                $piloteId !== null ? (int) $piloteId : null,
                $date
            );

            $res = [];
            foreach ($infractions as $infraction) {
                $res[] = $this->infractionToArray($infraction);
            }

            return new JsonResponse($res, 200);
        } catch (\Throwable $exception) {
            $logger->error($exception->getMessage());

            return new JsonResponse(['error' => 'Something went wrong'], 500);
        }
    }

    private function infractionToArray(Infraction $infraction): array
    {
        $pilote = null;
        if ($infraction->getPilote()) {
            $pilote = [
                'id'            => $infraction->getPilote()->getId(),
                'prenom'        => $infraction->getPilote()->getPrenom(),
                'nom'           => $infraction->getPilote()->getNom(),
                'pointsLicence' => $infraction->getPilote()->getPointsLicence(),
                'statut'        => $infraction->getPilote()->getStatut(),
            ];
        }

        $ecurie = null;
        if ($infraction->getEcurie()) {
            $ecurie = [
                'id'  => $infraction->getEcurie()->getId(),
                'nom' => $infraction->getEcurie()->getNom(),
            ];
        }

        return [
            'id'             => $infraction->getId(),
            'nomCourse'      => $infraction->getNomCourse(),
            'description'    => $infraction->getDescription(),
            'dateInfraction' => $infraction->getDateInfraction()->format('Y-m-d'),
            'penalitePoints' => $infraction->getPenalitePoints(),
            'amendeEuros'    => $infraction->getAmendeEuros(),
            'pilote'         => $pilote,
            'ecurie'         => $ecurie,
        ];
    }

    private function creerDate(mixed $valeur): ?\DateTime
    {
        if (!is_string($valeur)) {
            return null;
        }

        $date = \DateTime::createFromFormat('!Y-m-d', $valeur);

        if (!$date || $date->format('Y-m-d') !== $valeur) {
            return null;
        }

        return $date;
    }
}
