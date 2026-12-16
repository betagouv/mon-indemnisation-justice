<?php

namespace MonIndemnisationJustice\Tests\Controller;

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\DomCrawler\Crawler;

class HomeControllerTest extends PrejudiceControllerTestCase
{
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

        $this->assertSame('/bris-de-porte', parse_url($lien->getUri(), PHP_URL_PATH));
    }

    public static function prejudicesActifs(): array
    {
        return [
            'aucun préjudice' => ['', false, false],
            'délai déraisonnable seul' => ['DELAI', true, false],
            'scellés seuls' => ['SCELLE', false, true],
            'les deux, avec casse et espaces' => [' delai , Scelle', true, true],
            'valeur inconnue' => ['inconnu', false, false],
        ];
    }

    /**
     * ETQ visiteur, sur la page de choix du motif, les tuiles "délai déraisonnable" et "bien sous scellés" ne sont
     * jamais des liens actifs (les pages qui suivent ne sont pas construites), et portent le badge "Bientôt
     * disponible" tant que le préjudice correspondant n'est pas activé via `MIJ_PREJUDICES_ACTIFS`.
     */
    #[DataProvider('prejudicesActifs')]
    public function testTuilesMotifSelonPrejudicesActifs(string $prejudicesActifs, bool $delaiActif, bool $scelleActif): void
    {
        $this->activerPrejudices($prejudicesActifs);

        $crawler = $this->client->request('GET', '/motif/particulier');
        $this->assertResponseIsSuccessful();

        $this->assertTuileMotif($crawler->filter('#deni-de-justice'), 'Un délai déraisonnable de procédure judiciaire', $delaiActif);
        $this->assertTuileMotif($crawler->filter('#scelles'), 'Un bien immobilier sous scellés', $scelleActif);
    }

    private function assertTuileMotif(Crawler $tuile, string $titre, bool $active): void
    {
        $this->assertCount(1, $tuile, "La tuile « $titre » doit être présente");
        $this->assertSame($titre, $tuile->filter('.fr-tile__title a')->text());

        // Les pages qui suivent ne sont pas construites : la tuile n'est jamais un lien actif
        $this->assertCount(0, $tuile->filter('.fr-tile__title a[href]'), "La tuile « $titre » ne doit pas être un lien actif");
        $this->assertSame('true', $tuile->filter('.fr-tile__title a')->attr('aria-disabled'));

        if ($active) {
            $this->assertCount(0, $tuile->filter('.fr-badge'), "La tuile « $titre » ne doit pas porter de badge");
        } else {
            $this->assertSame('Bientôt disponible', $tuile->filter('.fr-badge')->text());
        }
    }

    public static function prejudicesActivantLeDelaiDeraisonnable(): array
    {
        return [
            'aucun préjudice' => ['', false],
            'délai déraisonnable seul' => ['DELAI', true],
            'scellés seuls' => ['SCELLE', false],
        ];
    }

    /**
     * ETQ visiteur, sur la page d'accueil, la tuile du simulateur de délai déraisonnable est un lien actif vers le test
     * d'éligibilité si le préjudice est activé via `MIJ_PREJUDICES_ACTIFS`, et porte le badge "Bientôt disponible"
     * sinon.
     */
    #[DataProvider('prejudicesActivantLeDelaiDeraisonnable')]
    public function testTuileSimulateurDelaiDeraisonnableSelonPrejudicesActifs(string $prejudicesActifs, bool $delaiActif): void
    {
        $this->activerPrejudices($prejudicesActifs);

        $crawler = $this->client->request('GET', '/');
        $this->assertResponseIsSuccessful();

        $tuile = $crawler->filter('#simulateur-delai-deraisonnable');
        $this->assertCount(1, $tuile);
        $this->assertSame("Test d'éligibilité - Délai déraisonnable de justice", $tuile->filter('.fr-tile__title a')->text());

        if ($delaiActif) {
            $this->assertSame('/delai-deraisonnable/tester-mon-eligibilite', $tuile->filter('.fr-tile__title a')->attr('href'));
            $this->assertCount(0, $tuile->filter('.fr-badge'));
        } else {
            $this->assertCount(0, $tuile->filter('.fr-tile__title a[href]'));
            $this->assertSame('true', $tuile->filter('.fr-tile__title a')->attr('aria-disabled'));
            $this->assertSame('Bientôt disponible', $tuile->filter('.fr-badge')->text());
        }
    }

    /**
     * ETQ visiteur non authentifié, je dois pouvoir accéder à la page bris de porte qui reprend l'ancienne accueil.
     */
    public function testPageBrisDePorteAccessibleSansAuthentification(): void
    {
        $this->client->request('GET', '/bris-de-porte');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h3', 'Comment utiliser notre service en ligne ?');
    }
}
