<?php

namespace MonIndemnisationJustice\Twig;

use Doctrine\ORM\EntityManagerInterface;
use MonIndemnisationJustice\Entity\Adresse;
use MonIndemnisationJustice\Entity\DossierType;
use MonIndemnisationJustice\Entity\GeoCodePostal;
use MonIndemnisationJustice\Entity\GeoDepartement;
use MonIndemnisationJustice\Entity\Usager;
use MonIndemnisationJustice\Security\Authenticator\FranceConnectAuthenticator;
use MonIndemnisationJustice\Service\MontantAfficheur;
use MonIndemnisationJustice\Service\RegistreFonctionnalites;
use Pentatrion\ViteBundle\Exception\EntrypointNotFoundException;
use Pentatrion\ViteBundle\Service\EntrypointsLookup;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Extension\RuntimeExtensionInterface;

class AppRuntime implements RuntimeExtensionInterface
{
    protected string $publicDirectory;

    public function __construct(
        protected readonly EntrypointsLookup $entrypointLookup,
        #[Autowire(param: 'kernel.project_dir')]
        string $projectDirectory,
        protected readonly EntityManagerInterface $em,
        protected readonly UrlGeneratorInterface $router,
        protected readonly FranceConnectAuthenticator $franceConnectAuthenticator,
        protected readonly RegistreFonctionnalites $registreFonctionnalites,
        protected readonly MontantAfficheur $montantAfficheur,
    ) {
        $this->publicDirectory = "{$projectDirectory}/public";
    }

    public function urlDeconnexion(Usager $requerant, Request $request): ?string
    {
        if ($requerant->estFranceConnect() && null !== ($logoutUrl = $this->franceConnectAuthenticator->getUrlDeconnexion($request))) {
            return $logoutUrl;
        }

        return $this->router->generate('securite_usager_deconnexion');
    }

    public function montantLitteral(float $amount): string
    {
        return $this->montantAfficheur->afficherMontantLitteral($amount);

    }

    public function codeDepartemental(Adresse $adresse): string
    {
        /** @var GeoDepartement|null $departement */
        $departement = $adresse->getCommune()?->getDepartement();
        if (null === $departement) {
            $departement = $this->em->getRepository(GeoCodePostal::class)
                ->findOneBy(['codePostal' => $adresse->getCodePostal()])
                ?->getCommune()
                ?->getDepartement();

        }

        return $departement?->getCode() ?? $adresse->getCodeDepartemental() ?? '';
    }

    public function estViteServerActif(): bool
    {
        return null !== $this->entrypointLookup->getViteServer();
    }

    public function estPrejudiceActif(string|DossierType $prejudice): bool
    {
        return $this->registreFonctionnalites->estPrejudiceActif($prejudice);
    }

    public function viteEntreeExiste(string $entree): bool
    {
        try {
            return !empty($this->entrypointLookup->getJSFiles($entree));
        } catch (EntrypointNotFoundException $e) {
            return false;
        }
    }
}
