<?php

namespace MonIndemnisationJustice\Controller;

use MonIndemnisationJustice\Entity\Usager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Test d'éligibilité de délai déraisonnable : page Twig montant une application React unique, accessible à un
 * visiteur comme à un requérant connecté.
 *
 * Les routes sont prioritaires sur les routes génériques `/delai-deraisonnable/{extra}` et
 * `/dysfonctionnement/{extra}` de `PublicController`.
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
        return $this->render('delai_deraisonnable/tester_mon_eligibilite.html.twig', [
            // Un visiteur garde son test dans le navigateur ; un requérant connecté l'enregistre aussi côté serveur
            'react' => ['connecte' => $this->getUser() instanceof Usager],
        ]);
    }

    /**
     * Ancien emplacement du test, servi par l'application React publique.
     */
    #[Route(
        '/dysfonctionnement/tester-mon-eligibilite/{extra}',
        name: 'delai_deraisonnable_tester_eligibilite_ancienne_url',
        requirements: ['extra' => '.*'],
        defaults: ['extra' => ''],
        condition: 'est_prejudice_actif("DELAI")',
        priority: 10,
    )]
    public function ancienneUrl(string $extra = ''): Response
    {
        return $this->redirectToRoute('delai_deraisonnable_tester_eligibilite');
    }
}
