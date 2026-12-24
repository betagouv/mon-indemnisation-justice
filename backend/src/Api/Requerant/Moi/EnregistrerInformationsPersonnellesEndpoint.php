<?php

namespace MonIndemnisationJustice\Api\Requerant\Moi;

use Doctrine\ORM\EntityManagerInterface;
use MonIndemnisationJustice\Api\Public\Dysfonctionnement\ValideDepuisRequeteTrait;
use MonIndemnisationJustice\Api\Requerant\Moi\Input\InformationsPersonnellesInput;
use MonIndemnisationJustice\Entity\Usager;
use MonIndemnisationJustice\Service\InformationsPersonnellesService;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Route API qui enregistre les informations personnelles saisies par l'usager connecté.
 */
#[Route('/api/requerant/informations-personnelles', name: 'api_requerant_informations_personnelles_enregistrer', methods: ['POST'], format: 'json')]
#[IsGranted(Usager::ROLE_REQUERANT, message: 'Accès réservé aux requérants', statusCode: Response::HTTP_FORBIDDEN)]
class EnregistrerInformationsPersonnellesEndpoint
{
    use ValideDepuisRequeteTrait;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly SerializerInterface $serializer,
        private readonly ValidatorInterface $validator,
        private readonly InformationsPersonnellesService $informationsPersonnellesService,
    ) {
    }

    public function __invoke(Request $request, Security $security): Response
    {
        $usager = $security->getUser();

        if (!$usager instanceof Usager) {
            throw new UnauthorizedHttpException('Service réservé aux requérants');
        }

        $resultat = $this->deserialiserEtValider($request, InformationsPersonnellesInput::class, $this->serializer, $this->validator);
        if ($resultat instanceof JsonResponse) {
            return $resultat;
        }

        $this->informationsPersonnellesService->enregistrer($usager, $resultat);
        $this->em->flush();

        return new JsonResponse('', Response::HTTP_OK);
    }
}
