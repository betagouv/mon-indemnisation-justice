<?php

namespace MonIndemnisationJustice\Service;

use Doctrine\ORM\EntityManagerInterface;
use MonIndemnisationJustice\Entity\Usager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Service manager compétent sur les actions liées aux usagers.
 */
class UsagerManager
{
    public function __construct(
        protected readonly EntityManagerInterface $em,
        private readonly UserPasswordHasherInterface $userPasswordHasher,
        private readonly Mailer $mailer,
    ) {
    }

    public function activer(Usager $usager, string $motDePasse): void
    {
        $usager->setPassword($this->userPasswordHasher->hashPassword($usager, $motDePasse));
        $usager->genererJetonVerification();

        $this->em->persist($usager);
        $this->em->flush();

        $this->mailer
            ->toRequerant($usager)
            ->subject("Activation de votre compte sur l'application Mon Indemnisation Justice")
            ->htmlTemplate('email/inscription_a_finaliser.html.twig', [
                'usager' => $usager,
            ])
            ->send();
    }
}
