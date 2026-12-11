<?php

namespace MonIndemnisationJustice\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/atterrissage')]
class AtterrissageController extends AbstractController
{
    #[Route('/bris-de-porte', name: 'atterrissage_bris_de_porte', methods: ['GET'])]
    public function brisDePorte(Request $request): Response
    {
        return $this->redirectToRoute('bris_porte_accueil');
    }
}
