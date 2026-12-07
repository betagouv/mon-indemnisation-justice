<?php

namespace MonIndemnisationJustice\Tests\Service;

use Doctrine\ORM\EntityManagerInterface;
use MonIndemnisationJustice\Entity\Document;
use MonIndemnisationJustice\Entity\DocumentType;
use MonIndemnisationJustice\Entity\Dossier;
use MonIndemnisationJustice\Entity\ReferenceBancaire;
use MonIndemnisationJustice\Entity\RequeteSignatureRequerant;
use MonIndemnisationJustice\Service\DocumentManager;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Process\Process;

/**
 * Le relevé d'identité bancaire transmis au bureau du budget est celui téléversé à l'appui des coordonnées saisies lors
 * de la signature, à défaut ceux joints au dossier par le requérant.
 */
#[CoversClass(DocumentManager::class)]
class DocumentsATransmettreReleveIdentiteBancaireTest extends KernelTestCase
{
    private const FICHIER_RIB = "Relevé d'identité bancaire.pdf";

    protected DocumentManager $documentManager;
    protected Dossier $dossier;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->documentManager = self::getContainer()->get(DocumentManager::class);
        $this->dossier = current(array_filter(
            self::getContainer()->get(EntityManagerInterface::class)->getRepository(Dossier::class)->findAll(),
            fn (Dossier $dossier) => null !== $dossier->getReference()
        ));
        // RIB téléversé par le requérant
        $this->documentManager->ajouterFichierLocal($this->dossier, __DIR__.'/../ressources/pieces_jointes/Facture 2.pdf', DocumentType::TYPE_RIB);
    }

    private function contenuRibTransmis(): ?string
    {
        $zip = $this->documentManager->genererListeDocumentsATransmettre($this->dossier);
        // Les entrées ajoutées ne sont lisibles qu'une fois l'archive écrite sur disque (libzip < 1.10, comme en CI)
        $fichier = $zip->filename;
        $zip->close();
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($fichier, \ZipArchive::RDONLY));
        $contenu = $zip->getFromName(self::FICHIER_RIB);
        $zip->close();
        unlink($fichier);

        return false !== $contenu ? $contenu : null;
    }

    private static function nombrePages(string $pdf): int
    {
        $fichier = tempnam(sys_get_temp_dir(), 'zip').'.pdf';
        file_put_contents($fichier, $pdf);
        $process = new Process(['pdfinfo', $fichier]);
        $process->mustRun();
        unlink($fichier);

        preg_match('/^Pages:\s+(\d+)/m', $process->getOutput(), $correspondances);

        return (int) ($correspondances[1] ?? 0);
    }

    /**
     * Signe une requête de signature dont la référence bancaire porte le fichier donné, comme téléversé par le requérant.
     */
    private function signerAvecRib(string $nomFichier, string $mime, string $extension): void
    {
        $document = $this->documentManager->ajouterDocument(
            $this->dossier,
            new Document()
                ->setType(DocumentType::TYPE_RIB)
                ->setMime($mime)
                ->setOriginalFilename($nomFichier)
                ->setAjoutRequerant(true)
                ->ajouterAuDossier($this->dossier),
            file_get_contents(__DIR__."/../ressources/pieces_jointes/$nomFichier"),
            $extension
        );
        $referenceBancaire = ReferenceBancaire::depuisIban('FR7630004000031234567890143', 'Jean Dupont')
            ->setNomBanque('BNP Paribas')
            ->setDocument($document);
        $this->dossier->ajouterRequeteSignatureRequerant(
            new RequeteSignatureRequerant()->setIdentifiantExterieur('test')->setReferenceBancaire($referenceBancaire)->setSignee()
        );
    }

    public function testPrefereLeRibDeLaReferenceBancaire(): void
    {
        $this->signerAvecRib('Facture 1.png', 'image/png', 'png');

        $contenu = $this->contenuRibTransmis();

        // L'image téléversée est convertie en PDF, sans reprendre les autres RIB joints au dossier
        $this->assertNotNull($contenu);
        $this->assertStringStartsWith('%PDF', $contenu);
        $this->assertSame(1, self::nombrePages($contenu));
    }

    public function testUtiliseLesRibTeleversesADefaut(): void
    {
        $this->assertNull($this->dossier->getReferenceBancaire());

        $contenu = $this->contenuRibTransmis();

        $this->assertNotNull($contenu);
        $this->assertStringStartsWith('%PDF', $contenu);
    }
}
