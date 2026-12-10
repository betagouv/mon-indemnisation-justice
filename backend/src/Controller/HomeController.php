<?php

namespace MonIndemnisationJustice\Controller;

use MonIndemnisationJustice\Entity\DossierType;
use MonIndemnisationJustice\Service\RegistreFonctionnalites;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_homepage', condition: "est_prejudice_actif('brevo')")]
    public function index(RegistreFonctionnalites $registreFonctionnalites): Response
    {
        return $this->render('home/index.html.twig', [
            'dysfonctionnementDisponible' => $registreFonctionnalites->estPrejudiceActif(DossierType::DELAI_DERAISONNABLE),
        ]);
    }

    #[Route('/motif/{profil}', name: 'app_homepage_motif', requirements: ['profil' => 'particulier|entreprise|avocat'])]
    public function motif(string $profil, RegistreFonctionnalites $registreFonctionnalites): Response
    {
        return $this->render('home/motif.html.twig', [
            'profil' => $profil,
            'dysfonctionnementDisponible' => $registreFonctionnalites->estPrejudiceActif(DossierType::DELAI_DERAISONNABLE),
            'scelleDisponible' => $registreFonctionnalites->estPrejudiceActif(DossierType::LOGEMENT_SOUS_SCELLE),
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
