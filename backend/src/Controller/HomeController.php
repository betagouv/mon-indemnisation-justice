<?php

namespace MonIndemnisationJustice\Controller;

use MonIndemnisationJustice\Controller\Trait\DysfonctionnementDisponibleTrait;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    use DysfonctionnementDisponibleTrait;

    #[Route('/', name: 'app_homepage')]
    public function index(): Response
    {
        return $this->render('home/index.html.twig', [
            'dysfonctionnementDisponible' => $this->dysfonctionnementDisponible(),
        ]);
    }

    #[Route('/motif/{profil}', name: 'app_homepage_motif', requirements: ['profil' => 'particulier|entreprise|avocat'])]
    public function motif(string $profil): Response
    {
        return $this->render('home/motif.html.twig', [
            'profil' => $profil,
            'dysfonctionnementDisponible' => $this->dysfonctionnementDisponible(),
            'scelleDisponible' => $this->scelleeDisponible(),
        ]);
    }

    #[Route('/bris-de-porte/', name: 'bris_porte_accueil')]
    #[Route('/declarer-un-prejudice', name: 'app_category')]
    public function brisDePorte(): Response
    {
        return $this->render('bris-de-porte.html.twig');
    }

    #[Route('/faq', name: 'public_faq')]
    public function faq(): Response
    {
        return $this->render('faq.html.twig');
    }

    #[Route('/qui-sommes-nous', name: 'app_qui_sommes_nous')]
    public function quiSommesNous(): Response
    {
        return $this->render('qui-sommes-nous.html.twig');
    }

    #[Route('/mentions-legales', name: 'public_mentions_legales')]
    public function mentionsLegales(): Response
    {
        return $this->render('mentions-legales.html.twig');
    }

    #[Route('/politique-de-confidentialite', name: 'public_politique_de_confidentialite')]
    public function politiqueDeConfidentialite(): Response
    {
        return $this->render('politique-de-confidentialite.html.twig');
    }

    #[Route('/accessibilite-numerique', name: 'public_accessibilite_numerique')]
    public function accessibiliteNumerique(): Response
    {
        return $this->render('accessibilite-numerique.html.twig');
    }

    #[Route('/conditions-generales-d-utilisation', name: 'public_cgu')]
    public function cgu(): Response
    {
        return $this->render('cgu.html.twig');
    }
}
