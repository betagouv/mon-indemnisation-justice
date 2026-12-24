<?php

namespace MonIndemnisationJustice\Controller;

use MonIndemnisationJustice\Api\Public\Dysfonctionnement\InscrireUsagerEndpoint;
use MonIndemnisationJustice\Entity\Agent;
use MonIndemnisationJustice\Entity\Usager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

/**
 * Pages Twig du parcours de délai déraisonnable, chacune montant une application React unique : test d'éligibilité
 * (visiteur comme requérant connecté) et création de compte (visiteur uniquement).
 */
class DelaiDeraisonnableController extends AbstractController
{
    #[Route(
        '/delai-deraisonnable/tester-mon-eligibilite',
        name: 'delai_deraisonnable_tester_eligibilite',
        methods: ['GET'],
        condition: 'est_prejudice_actif("DELAI")',
        priority: 10,
    )]
    public function tester(): Response
    {
        return $this->render('delaiDeraisonnable/tester_mon_eligibilite.html.twig', [
            // Un visiteur garde son test dans le navigateur ; un requérant connecté l'enregistre aussi côté serveur
            'react' => ['connecte' => $this->getUser() instanceof Usager],
        ]);
    }

    #[Route(
        '/delai-deraisonnable/creation-de-compte',
        name: 'delai_deraisonnable_creation_compte',
        methods: ['GET'],
        condition: 'est_prejudice_actif("DELAI")',
        priority: 10,
    )]
    public function creerCompte(CsrfTokenManagerInterface $csrfTokenManager): Response
    {
        if ($this->getUser() instanceof Agent) {
            return $this->redirectToRoute('agent_index');
        }

        if ($this->getUser() instanceof Usager) {
            return $this->redirectToRoute('requerant_home_index');
        }

        return $this->render('delaiDeraisonnable/creation_compte.html.twig', [
            'react' => [
                'jetonCsrf' => $csrfTokenManager->getToken(InscrireUsagerEndpoint::CSRF_INTENTION)->getValue(),
                'routes' => [
                    'inscription' => $this->generateUrl('api_public_dysfonctionnement_inscription'),
                    'cgu' => $this->generateUrl('public_cgu'),
                    'connexion' => $this->generateUrl('securite_connexion'),
                ],
            ],
        ]);
    }
}
