<?php

namespace MonIndemnisationJustice\Controller;

use Doctrine\ORM\EntityManagerInterface;
use MonIndemnisationJustice\Api\Public\Dysfonctionnement\InscrireUsagerEndpoint;
use MonIndemnisationJustice\Entity\Usager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

class PublicController extends AbstractController
{
    public function __construct(
        protected readonly EntityManagerInterface $em,
        #[Autowire(service: 'security.password_hasher')]
        protected readonly UserPasswordHasherInterface $hasher,
        protected readonly TokenStorageInterface $tokenStorage,
        private readonly CsrfTokenManagerInterface $csrfTokenManager,
    ) {
    }

    #[Route('/dysfonctionnement/{extra}', name: 'public_dysfonctionnement_react', requirements: ['extra' => '.*'], condition: 'est_prejudice_actif("SCELLE")')]
    #[Route('/delai-deraisonnable/{extra}', name: 'public_delai_resaisonnable_react', requirements: ['extra' => '.*'], condition: 'est_prejudice_actif("SCELLE")')]
    public function react(string $extra = ''): Response
    {
        $usager = $this->getUser();

        if ($usager instanceof Usager && '' === $extra) {
            return $this->redirectToRoute('requerant_home_index');
        }

        if (!$usager instanceof Usager && str_starts_with($extra, 'tester-mon-eligibilite')) {
            return $this->redirectToRoute('public_dysfonctionnement_react', ['extra' => '']);
        }

        return $this->render('public/public.html.twig', [
            'react' => [
                'jetonsCsrf' => [
                    'authenticate' => $this->csrfTokenManager->getToken('authenticate')->getValue(),
                    InscrireUsagerEndpoint::CSRF_INTENTION => $this->csrfTokenManager
                        ->getToken(InscrireUsagerEndpoint::CSRF_INTENTION)->getValue(),
                ],
            ],
            'title' => 'test',
        ]);
    }

    #[Route('/dysfonctionnement/avocats/inscription', name: 'public_dysfonctionnement_avocats_inscription', methods: ['POST'], condition: 'est_prejudice_actif("SCELLE")')]
    public function inscriptionAvocat(Request $request): Response
    {
        return $this->render('public/public.html.twig', [
            'react' => [
                'connexion' => [
                    'username' => $request->request->get('username'),
                    'password' => $request->request->get('password'),
                ],
                'erreurs' => [
                    'usager' => 'Compte avocat non reconnu',
                ],
            ],
        ]);
    }

    #[Route('/dysfonctionnement/avocats/connexion', name: 'public_dysfonctionnement_avocats_connexion', methods: ['POST'], condition: 'est_prejudice_actif("SCELLE")')]
    public function connexionAvocat(Request $request): Response
    {
        $usager = $this->em->getRepository(Usager::class)->findAvocat($request->request->get('username'));

        if ($this->hasher->verify($request->request->get('username'), $usager->getPassword())) {
            $token = new UsernamePasswordToken(
                $usager,
                'requerant',
                $usager->getRoles()
            );
            $this->tokenStorage->setToken($token);

            return $this->redirectToRoute('requerant_home_index');
        }

        return $this->render('public/public.html.twig', [
            'react' => [
                'connexion' => [
                    'username' => $request->request->get('username'),
                    'password' => $request->request->get('password'),
                ],
                'erreurs' => [
                    'usager' => 'Compte avocat non reconnu',
                ],
            ],
        ]);
    }
}
