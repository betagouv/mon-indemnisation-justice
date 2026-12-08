<?php

namespace MonIndemnisationJustice\Tests\Api\Requerant\Dossier;

use Doctrine\ORM\EntityManagerInterface;
use MonIndemnisationJustice\Api\Requerant\Dossier\DemarrerSignatureEndpoint;
use MonIndemnisationJustice\Entity\DocumentType;
use MonIndemnisationJustice\Entity\Dossier;
use MonIndemnisationJustice\Entity\EtatDossierType;
use MonIndemnisationJustice\Entity\ReferenceBancaire;
use MonIndemnisationJustice\Entity\TypeReferenceBancaire;
use MonIndemnisationJustice\Message\ActivationSignatureRequerant;
use MonIndemnisationJustice\Service\Signature\Prestataire\Requerant\PrestataireSignatureRequerantInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;

#[CoversClass(DemarrerSignatureEndpoint::class)]
class DemarrerSignatureEndpointTest extends WebTestCase
{
    private const RIB = [
        'type' => 'RIB',
        'codeBanque' => '30004',
        'codeGuichet' => '00031',
        'numeroCompte' => '12345678901',
        'cleRib' => '43',
        'iban' => '',
        'nomBanque' => 'BNP Paribas',
        'titulaireDuCompte' => 'Monsieur Jean Dupont',
    ];

    protected KernelBrowser $client;
    protected EntityManagerInterface $em;
    protected Dossier $dossier;

    protected function setUp(): void
    {
        $this->client = self::createClient(['debug' => true]);
        // Même conteneur pour toutes les requêtes d'un test : conserve le prestataire factice et les messages émis
        $this->client->disableReboot();
        // Aucun prestataire de signature n'est configuré en test : l'activation (asynchrone) n'est pas jouée ici
        self::getContainer()->set(PrestataireSignatureRequerantInterface::class, $this->createStub(PrestataireSignatureRequerantInterface::class));
        $this->em = self::getContainer()->get(EntityManagerInterface::class);

        $this->dossier = current(array_filter(
            $this->em->getRepository(Dossier::class)->findAll(),
            fn (Dossier $dossier) => EtatDossierType::DOSSIER_OK_A_APPROUVER === $dossier->getEtatDossier()->getEtat()
                && $dossier->estEligibleSignatureElectronique()
                && $dossier->peutDemarrerSignature()
        ));
        $this->client->loginUser($this->dossier->getUsager(), 'requerant');
    }

    private static function fichierRib(string $nom = 'photo-1.jpg', string $mime = 'image/jpeg'): UploadedFile
    {
        return new UploadedFile(__DIR__."/../../../ressources/pieces_jointes/$nom", $nom, $mime);
    }

    /**
     * Les coordonnées bancaires sont envoyées en champs de formulaire, accompagnées du fichier du RIB.
     */
    private function demarrer(array $donnees, ?UploadedFile $fichier = null, bool $avecFichier = true): void
    {
        $this->client->request(
            'POST',
            "/api/requerant/dossier/bris-de-porte/{$this->dossier->getId()}/demarrer-signature",
            parameters: $donnees,
            files: $avecFichier ? ['fichier' => $fichier ?? self::fichierRib()] : [],
            server: ['HTTP_ACCEPT' => 'application/json'],
        );
    }

    private function dossierEnBase(): Dossier
    {
        $this->em->clear();

        return $this->em->find(Dossier::class, $this->dossier->getId());
    }

    public function testDemarrerAvecUnRib(): void
    {
        $this->demarrer(self::RIB);

        $this->assertResponseIsSuccessful();

        $dossier = $this->dossierEnBase();
        // La requête de signature porte les coordonnées avec lesquelles elle a été émise
        $reference = $dossier->getRequeteSignatureRequerant()->getReferenceBancaire();
        $this->assertSame(TypeReferenceBancaire::RIB, $reference->getType());
        $this->assertSame('00031', $reference->getCodeGuichet());
        $this->assertNull($reference->getIban());
        $this->assertSame('Monsieur Jean Dupont', $reference->getTitulaireDuCompte());
        // Sans avocat, il s'agit du compte du requérant
        $this->assertFalse($reference->estCompteCarpa());
        // Établissement reconnu d'après le code banque
        $this->assertSame('30004', $reference->getEtablissement()?->getCodeBanque());
        // Tant qu'elles n'ont pas été signées, ce ne sont pas encore les coordonnées du dossier
        $this->assertNull($dossier->getReferenceBancaire());

        /** @var InMemoryTransport $transport */
        $transport = self::getContainer()->get('messenger.transport.async');
        $envoyes = array_map(fn ($enveloppe) => $enveloppe->getMessage(), $transport->getSent());
        // Plus aucun relevé d'identité bancaire n'est généré : seule la signature est activée
        $this->assertCount(1, $envoyes);
        $this->assertInstanceOf(ActivationSignatureRequerant::class, $envoyes[0]);
    }

    public function testRattacheLeRibTeleverseALaReference(): void
    {
        $this->demarrer(self::RIB, self::fichierRib('Facture 2.pdf', 'application/pdf'));

        $this->assertResponseIsSuccessful();

        $dossier = $this->dossierEnBase();
        $document = $dossier->getRequeteSignatureRequerant()->getReferenceBancaire()->getDocument();
        $this->assertNotNull($document);
        $this->assertSame(DocumentType::TYPE_RIB, $document->getType());
        $this->assertSame('application/pdf', $document->getMime());
        $this->assertSame('Facture 2.pdf', $document->getOriginalFilename());
        $this->assertTrue($document->estAjoutRequerant());
        // Le RIB est également une pièce jointe du dossier, consultable par les agents
        $this->assertContains($document->getId(), array_map(fn ($pieceJointe) => $pieceJointe->getId(), $dossier->getDocumentsParType(DocumentType::TYPE_RIB)));
    }

    public function testRefuseUneSignatureSansRib(): void
    {
        $this->demarrer(self::RIB, avecFichier: false);

        $this->assertResponseStatusCodeSame(422);
        $this->assertNull($this->dossierEnBase()->getRequeteSignatureRequerant()?->getReferenceBancaire());
    }

    public function testRefuseUnRibAuFormatInvalide(): void
    {
        $fichier = tempnam(sys_get_temp_dir(), 'rib');
        file_put_contents($fichier, 'Ceci n\'est pas un RIB');

        $this->demarrer(self::RIB, new UploadedFile($fichier, 'rib.txt', 'text/plain'));

        $this->assertResponseStatusCodeSame(400);
        $this->assertNull($this->dossierEnBase()->getRequeteSignatureRequerant()?->getReferenceBancaire());
        unlink($fichier);
    }

    public function testDemarrerAvecUnIbanEtranger(): void
    {
        $this->demarrer([
            'type' => 'IBAN',
            'iban' => 'de89 3704 0044 0532 0130 00',
            'nomBanque' => 'Commerzbank',
            'titulaireDuCompte' => 'Monsieur Jean Dupont',
        ]);

        $this->assertResponseIsSuccessful();

        $reference = $this->dossierEnBase()->getRequeteSignatureRequerant()->getReferenceBancaire();
        $this->assertSame(TypeReferenceBancaire::IBAN, $reference->getType());
        $this->assertSame('DE89370400440532013000', $reference->getIban());
        $this->assertNull($reference->getEtablissement());
    }

    public function testCreeUneNouvelleReferencePourChaqueSignature(): void
    {
        $this->demarrer(self::RIB);
        $dossier = $this->dossierEnBase();
        $precedente = $dossier->getRequeteSignatureRequerant()->getReferenceBancaire()->getId()->toRfc4122();
        // La signature précédente est annulée : une nouvelle peut être démarrée
        $dossier->getRequeteSignatureRequerant()->annuler();
        $this->em->flush();

        $this->demarrer([...self::RIB, 'nomBanque' => 'Ma banque']);

        $this->assertResponseIsSuccessful();
        $reference = $this->dossierEnBase()->getRequeteSignatureRequerant()->getReferenceBancaire();
        $this->assertNotSame($precedente, $reference->getId()->toRfc4122());
        $this->assertSame('Ma banque', $reference->getNomBanque());
        $this->assertSame('BNP Paribas', $this->em->find(ReferenceBancaire::class, $precedente)->getNomBanque());
    }

    public function testEnregistreLAvocatDUnCompteCarpa(): void
    {
        $this->demarrer([...self::RIB, 'titulaireDuCompte' => 'CARPA de Paris', 'nomAvocat' => '  Marie Durand ']);

        $this->assertResponseIsSuccessful();

        $reference = $this->dossierEnBase()->getRequeteSignatureRequerant()->getReferenceBancaire();
        $this->assertTrue($reference->estCompteCarpa());
        $this->assertSame('Marie Durand', $reference->getNomAvocat());
        $this->assertSame('CARPA de Paris', $reference->getTitulaireDuCompte());
    }

    public function testRefuseDesCoordonneesIncompletes(): void
    {
        $this->demarrer([...self::RIB, 'codeGuichet' => '', 'titulaireDuCompte' => '']);

        $this->assertResponseStatusCodeSame(422);
        $this->assertNull($this->dossierEnBase()->getRequeteSignatureRequerant()?->getReferenceBancaire());
    }
}
