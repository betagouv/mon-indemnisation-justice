<?php

namespace MonIndemnisationJustice\Controller\Requerant;

use MonIndemnisationJustice\Entity\Usager;
use MonIndemnisationJustice\Service\InformationsPersonnellesService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Page où l'usager renseigne ses informations personnelles lors de sa première connexion.
 */
#[IsGranted(Usager::ROLE_REQUERANT)]
class InformationsPersonnellesController extends AbstractController
{
    #[Route('/requerant/informations-personnelles', name: 'requerant_informations_personnelles', methods: ['GET'], priority: 10)]
    public function __invoke(InformationsPersonnellesService $informationsPersonnellesService): Response
    {
        /** @var Usager $usager */
        $usager = $this->getUser();

        return $this->render('requerant/informations_personnelles.html.twig', [
            'react' => [
                'informations' => $informationsPersonnellesService->vue($usager),
                'routes' => [
                    'enregistrement' => $this->generateUrl('api_requerant_informations_personnelles_enregistrer'),
                    'espaceRequerant' => $this->generateUrl('requerant_home_index'),
                    'compte' => $this->generateUrl('requerant_informations_personnelles'),
                ],
            ],
        ]);
    }
}
