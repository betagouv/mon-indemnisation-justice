<?php

namespace MonIndemnisationJustice\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class HomeControllerTest extends WebTestCase
{
    protected KernelBrowser $client;

    public function setUp(): void
    {
        $this->client = self::createClient(['debug' => 0]);
    }

    /**
     * ETQ visiteur, sur la page d'accueil je dois voir les 3 tuiles de profil : particulier, entreprise, avocat.
     */
    public function testAccueilPresenteLesTroisTuilesDeProfil(): void
    {
        $crawler = $this->client->request('GET', '/');

        $this->assertResponseIsSuccessful();

        $this->assertSelectorTextContains('h1', 'Le Ministère de la Justice peut vous indemniser.');

        $this->assertCount(1, $crawler->selectLink('Particulier (personne physique)'));
        $this->assertCount(1, $crawler->selectLink('Entreprise, organisme ou collectivité (personne morale)'));
        $this->assertCount(1, $crawler->selectLink('Avocat'));
    }

    /**
     * ETQ visiteur, choisir un profil sur la page d'accueil m'amène sur la page de choix du motif avec ce profil.
     */
    public function testTuileDeProfilMeneVersLePageDeChoixDuMotif(): void
    {
        $crawler = $this->client->request('GET', '/');

        $lien = $crawler->selectLink('Particulier (personne physique)')->link();

        $this->assertSame('/motif/particulier', parse_url($lien->getUri(), PHP_URL_PATH));
    }

    /**
     * ETQ visiteur, un profil absent ou inconnu dans l'URL de choix du motif ne doit correspondre à aucune route.
     */
    public function testChoixDuMotifAvecProfilInconnuRenvoie404(): void
    {
        $this->client->request('GET', '/motif');
        $this->assertResponseStatusCodeSame(404);

        $this->client->request('GET', '/motif/inconnu');
        $this->assertResponseStatusCodeSame(404);
    }

    /**
     * ETQ visiteur, la tuile "bris de porte" de la page de choix du motif doit m'amener sur la page dédiée au bris
     * de porte.
     */
    public function testTuileBrisDePorteMeneVersLaPageBrisDePorte(): void
    {
        $crawler = $this->client->request('GET', '/motif/particulier');

        $lien = $crawler->selectLink('Un bris de porte')->link();

        $this->assertSame('/bris-de-porte/', parse_url($lien->getUri(), PHP_URL_PATH));
    }

    /**
     * ETQ visiteur, dans un environnement où la brique dysfonctionnement est exposée, la tuile "déni de justice" de
     * la page de choix du motif est un lien actif vers "/dysfonctionnement", sans mention "Bientôt disponible".
     */
    public function testTuileDeniDeJusticeActiveQuandDysfonctionnementExpose(): void
    {
        $crawler = $this->client->request('GET', '/motif/particulier');

        $lien = $crawler->selectLink('Un délai déraisonnable de procédure judiciaire')->link();

        $this->assertSame('/dysfonctionnement', parse_url($lien->getUri(), PHP_URL_PATH));
        $this->assertStringNotContainsString('Bientôt disponible', $crawler->text());
    }

    /**
     * ETQ visiteur non authentifié, je dois pouvoir accéder à la page bris de porte qui reprend l'ancienne accueil.
     */
    public function testPageBrisDePorteAccessibleSansAuthentification(): void
    {
        $this->client->request('GET', '/bris-de-porte/');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h3', 'Comment utiliser notre service en ligne ?');
    }

    /**
     * ETQ visiteur, `/declarer-un-prejudice` continue d'afficher la page bris de porte (ancienne accueil).
     */
    public function testDeclarerUnPrejudiceAfficheLaPageBrisDePorte(): void
    {
        $this->client->request('GET', '/declarer-un-prejudice');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h3', 'Comment utiliser notre service en ligne ?');
    }
}
