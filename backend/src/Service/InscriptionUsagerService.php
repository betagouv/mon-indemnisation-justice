<?php

namespace MonIndemnisationJustice\Service;

use Doctrine\ORM\EntityManagerInterface;
use MonIndemnisationJustice\Api\Public\Dysfonctionnement\Input\InscriptionUsagerInput;
use MonIndemnisationJustice\Api\Public\Dysfonctionnement\SauvegarderTestEligibiliteDysfonctionnementEndpoint;
use MonIndemnisationJustice\Entity\Personne;
use MonIndemnisationJustice\Entity\TestEligibiliteDysfonctionnement;
use MonIndemnisationJustice\Entity\Usager;
use MonIndemnisationJustice\Enum\ProfilInscription;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Logique de création de compte d'un usager (PP/PM).
 */
class InscriptionUsagerService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserPasswordHasherInterface $userPasswordHasher,
        private readonly Mailer $mailer,
    ) {
    }

    /**
     * Crée et persiste (sans flush) l'usager et le rattache au test d'éligibilité de la session courante, le cas échéant.
     */
    public function creerUsager(InscriptionUsagerInput $input, Request $request): Usager
    {
        $courriel = strtolower($input->courriel);

        $usager = new Usager()
            ->setEmail($courriel)
            ->setPersonne(new Personne()->setCourriel($courriel))
            ->setIsPersonneMorale(ProfilInscription::PERSONNE_MORALE === $input->profil);

        $usager->setPassword($this->userPasswordHasher->hashPassword($usager, $input->motDePasse));
        $usager->genererJetonVerification();

        $this->em->persist($usager);

        $testId = $request->getSession()->get(SauvegarderTestEligibiliteDysfonctionnementEndpoint::CLEF_SESSION);
        if ($testId) {
            $test = $this->em->getRepository(TestEligibiliteDysfonctionnement::class)->find($testId);
            if (null !== $test) {
                $test->usager = $usager;
                $this->em->persist($test);
            }
        }

        return $usager;
    }

    public function envoyerEmailActivation(Usager $usager): void
    {
        $this->mailer
            ->toRequerant($usager)
            ->subject("Activation de votre compte sur l'application Mon Indemnisation Justice")
            ->htmlTemplate('email/delaiDeraisonnable/activation_compte.html.twig', ['usager' => $usager])
            ->send();
    }
}
