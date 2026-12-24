<?php

declare(strict_types=1);

namespace MonIndemnisationJustice\Tests\Api\Public\Dysfonctionnement;

use Doctrine\ORM\EntityManagerInterface;
use MonIndemnisationJustice\Api\Public\Dysfonctionnement\InscrireUsagerEndpoint;
use MonIndemnisationJustice\Entity\DossierType;
use MonIndemnisationJustice\Entity\Usager;
use MonIndemnisationJustice\Tests\Controller\PrejudiceControllerTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Response;

#[CoversClass(InscrireUsagerEndpoint::class)]
class InscrireUsagerEndpointTest extends PrejudiceControllerTestCase
{
    private const string URL_PAGE = '/delai-deraisonnable/creation-de-compte';
    private const string URL_INSCRIPTION = '/api/public/dysfonctionnement/inscription';

    private const array PAYLOAD_VALIDE = [
        'profil' => 'particulier',
        'courriel' => 'Nouvel.Usager@Courriel.fr',
        'motDePasse' => 'Un-mot-de-passe-1',
        'confirmation' => 'Un-mot-de-passe-1',
        'cguOk' => true,
    ];

    protected EntityManagerInterface $em;

    protected function setUp(): void
    {
        parent::setUp();

        $this->activerPrejudices(DossierType::DELAI_DERAISONNABLE);

        $this->em = self::getContainer()->get(EntityManagerInterface::class);
    }

    private function jetonCsrf(): string
    {
        $this->client->request('GET', self::URL_PAGE);

        return json_decode($this->client->getCrawler()->filter('#react-arguments')->text(), true)['jetonCsrf'];
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function inscrire(array $payload, ?string $jetonCsrf = null): void
    {
        $this->client->request(
            'POST',
            self::URL_INSCRIPTION,
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_X-Csrf-Token' => $jetonCsrf ?? $this->jetonCsrf()],
            json_encode($payload),
        );
    }

    /**
     * @return array<string, string>
     */
    private function erreurs(): array
    {
        return json_decode($this->client->getResponse()->getContent(), true)['erreurs'];
    }

    /**
     * ETQ visiteur, je crée un compte avec mon seul courriel et un mot de passe : le compte est créé inactif et un
     * courriel d'activation m'est envoyé.
     */
    public function testCreeUnCompteParticulierInactif(): void
    {
        $this->inscrire(self::PAYLOAD_VALIDE);

        $this->assertResponseStatusCodeSame(Response::HTTP_CREATED);

        $usager = $this->em->getRepository(Usager::class)->findOneBy(['email' => 'nouvel.usager@courriel.fr']);
        $this->assertNotNull($usager);
        $this->assertFalse($usager->isPersonneMorale());
        $this->assertFalse($usager->estVerifieCourriel());
        $this->assertNotNull($usager->getJetonVerification());
        $this->assertNotSame('Un-mot-de-passe-1', $usager->getPassword());
        $this->assertEmailCount(1);
    }

    public function testCreeUnCompteDePersonneMorale(): void
    {
        $this->inscrire([...self::PAYLOAD_VALIDE, 'profil' => 'personne_morale']);

        $this->assertResponseStatusCodeSame(Response::HTTP_CREATED);

        $usager = $this->em->getRepository(Usager::class)->findOneBy(['email' => 'nouvel.usager@courriel.fr']);
        $this->assertTrue($usager->isPersonneMorale());
    }

    public function testAccepteLeProfilAvocat(): void
    {
        $this->inscrire([...self::PAYLOAD_VALIDE, 'profil' => 'avocat']);

        $this->assertResponseStatusCodeSame(Response::HTTP_CREATED);
    }

    public function testRejetteUnJetonCsrfInvalide(): void
    {
        $this->inscrire(self::PAYLOAD_VALIDE, 'jeton-invalide');

        $this->assertResponseStatusCodeSame(Response::HTTP_NOT_ACCEPTABLE);
        $this->assertNull($this->em->getRepository(Usager::class)->findOneBy(['email' => 'nouvel.usager@courriel.fr']));
        $this->assertEmailCount(0);
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function payloadsInvalides(): array
    {
        return [
            'profil manquant' => [['profil' => null], 'profil'],
            'profil inconnu' => [['profil' => 'magistrat'], 'profil'],
            'courriel vide' => [['courriel' => ''], 'courriel'],
            'courriel invalide' => [['courriel' => 'pas-un-courriel'], 'courriel'],
            'courriel déjà utilisé' => [['courriel' => 'raquelrandt@courriel.fr'], 'courriel'],
            'mot de passe trop court' => [['motDePasse' => 'Court-1', 'confirmation' => 'Court-1'], 'motDePasse'],
            'mot de passe sans caractère spécial' => [['motDePasse' => 'Unmotdepasse123', 'confirmation' => 'Unmotdepasse123'], 'motDePasse'],
            'mot de passe sans chiffre' => [['motDePasse' => 'Un-mot-de-passe-long', 'confirmation' => 'Un-mot-de-passe-long'], 'motDePasse'],
            'confirmation différente' => [['confirmation' => 'Autre-mot-de-passe-2'], 'confirmation'],
            'CGU non acceptées' => [['cguOk' => false], 'cguOk'],
        ];
    }

    /**
     * @param array<string, mixed> $modifications
     */
    #[DataProvider('payloadsInvalides')]
    public function testRejetteUnePayloadInvalide(array $modifications, string $champEnErreur): void
    {
        $this->inscrire([...self::PAYLOAD_VALIDE, ...$modifications]);

        $this->assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);
        $this->assertArrayHasKey($champEnErreur, $this->erreurs());
        $this->assertEmailCount(0);
    }

    public function testRejetteUnCorpsNonJson(): void
    {
        $this->client->request(
            'POST',
            self::URL_INSCRIPTION,
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_X-Csrf-Token' => $this->jetonCsrf()],
            'ceci n\'est pas du json',
        );

        $this->assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);
    }
}
