<?php

namespace MonIndemnisationJustice\DataFixtures;

use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use MonIndemnisationJustice\DataFixtures\Helpers\MailpitManager;
use MonIndemnisationJustice\Entity\Administration;
use MonIndemnisationJustice\Entity\Adresse;
use MonIndemnisationJustice\Entity\Agent;
use MonIndemnisationJustice\Entity\Civilite;
use MonIndemnisationJustice\Entity\CoordonneesRequerant;
use MonIndemnisationJustice\Entity\DeclarationFDOBrisPorte;
use MonIndemnisationJustice\Entity\DeclarationFDOBrisPorteErreurType;
use MonIndemnisationJustice\Entity\Document;
use MonIndemnisationJustice\Entity\FDO\EtablissementFDO;
use MonIndemnisationJustice\Entity\GeoCodePostal;
use MonIndemnisationJustice\Entity\ProcedureJudiciaire;
use MonIndemnisationJustice\Entity\Usager;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class FDOFixture extends Fixture implements DependentFixtureInterface
{
    /*
     * Références d'invitation des déclarations dédiées aux tests end-to-end du démarrage depuis une déclaration FDO
     * (`end2end/tests/requerant/brisPorte/demarrage.e2e.test.ts`), chargées uniquement en environnement de `test`.
     */

    /** Activation par courriel et mot de passe, puis dépôt du dossier (`depot-dossier.e2e.test.ts`) */
    public const REFERENCE_INVITATION_ACTIVATION_COURRIEL = 'e2e00000000000000000000000000001';

    /** Activation via FranceConnect, avec l'identité dont le courriel correspond (« Ivan VITE » du bouchon OIDC) */
    public const REFERENCE_INVITATION_ACTIVATION_FRANCE_CONNECT = 'e2e00000000000000000000000000002';

    /** Activation via FranceConnect, avec une identité dont le courriel ne correspond pas */
    public const REFERENCE_INVITATION_FRANCE_CONNECT_MAUVAIS_COURRIEL = 'e2e00000000000000000000000000003';

    /** Connexion avec un compte existant (`requerant-istres`, mot de passe des fixtures) */
    public const REFERENCE_INVITATION_CONNEXION = 'e2e00000000000000000000000000004';

    /** Aiguillage vers la connexion d'un compte existant (`requerant-ancenis`), sans s'y connecter : jamais consommée */
    public const REFERENCE_INVITATION_AIGUILLAGE_CONNEXION = 'e2e00000000000000000000000000005';

    public function __construct(
        protected readonly MailpitManager $mailpitManager,
        #[Autowire('%kernel.environment%')]
        protected readonly string $environnement,
    ) {
    }

    public function getDependencies(): array
    {
        return [
            AgentFixture::class,
            DocumentFixture::class,
            AdministrationFixture::class,
            GeoFixture::class,
            UsagerFixture::class,
        ];
    }

    public function load(ObjectManager $manager): void
    {
        // Suppression des emails
        $this->mailpitManager->supprimerMessages();

        // Établissements
        $commissariatProvins = new EtablissementFDO()
            ->setNom(' Commissariat de police de Provins')
            ->setIdentifiant('')
            ->setCodePostal($this->getReference('code-postal-77160', GeoCodePostal::class))
            ->setAdministration($this->getReference('administration-PN', Administration::class));

        $manager->persist($commissariatProvins);

        $commissariatParis20 = new EtablissementFDO()
            ->setNom('Commissariat de police de Paris 20ème arrondissement')
            ->setIdentifiant('')
            ->setCodePostal($this->getReference('code-postal-75020', GeoCodePostal::class))
            ->setAdministration($this->getReference('administration-PP', Administration::class));

        $manager->persist($commissariatParis20);

        $gendarmerieAuray = new EtablissementFDO()
            ->setNom("Gendarmerie - Brigade d'Auray")
            ->setIdentifiant('1006429')
            ->setCodePostal($this->getReference('code-postal-56400', GeoCodePostal::class))
            ->setAdministration($this->getReference('administration-GN', Administration::class));

        $manager->persist($gendarmerieAuray);

        // Affectations
        $policier = $this->getReference('agent-policier', Agent::class);

        $policier->affecter($commissariatProvins);
        $manager->persist($policier);

        $gendarme = $this->getReference('agent-gendarme', Agent::class);

        $gendarme->affecter($gendarmerieAuray);
        $manager->persist($gendarme);

        // Déclarations de bris de porte
        $brouillonPolice = new DeclarationFDOBrisPorte()
            ->setAgent($this->getReference('agent-policier', Agent::class))
            ->setEstErreur(DeclarationFDOBrisPorteErreurType::DOUTE)
            ->setDateOperation(new \DateTimeImmutable('today')->sub(\DateInterval::createFromDateString('3 days')))
            ->setDescriptionErreur('Cassé la porte')
            ->setAdresse(
                new Adresse()
                    ->setLigne1('127 boulevard des Fleurs')
                    ->setLigne2('Porte B')
                    ->setCodePostal('75021')
                    ->setLocalite('PARIS')
            )
            ->setProcedure(
                new ProcedureJudiciaire()
                    ->setNumeroProcedure('PRO1653')
                    ->setServiceEnqueteur('DPNC')
                    ->setTelephone('0123456789')
            )
            ->setPiecesJointes([
                $this->getReference('document-agent-fdo-pv-1', Document::class),
                $this->getReference('document-agent-fdo-photo-2', Document::class),
            ])
            ->setPrecisionsRequerant('Logement vide lors de la perquisition');
        $manager->persist($brouillonPolice);

        $declarationPolice = new DeclarationFDOBrisPorte()
            ->setEstErreur(DeclarationFDOBrisPorteErreurType::DOUTE)
            ->setDescriptionErreur("On a fracturé la porte d'accès au sous-sol de la résidence")
            ->setDateCreation(
                new \DateTimeImmutable()->sub(
                    \DateInterval::createFromDateString('7 days')
                )
            )
            ->setDateOperation(
                new \DateTimeImmutable()->sub(\DateInterval::createFromDateString('8 days'))
            )
            ->setAgent($this->getReference('agent-policier', Agent::class))
            ->setAdresse(
                new Adresse()
                    ->setLigne1('41 allée des Azalées')
                    ->setCodePostal('31000')
                    ->setLocalite('TOULOUSE')
            )
            ->setDateSoumission(new \DateTimeImmutable())
            ->setProcedure(
                new ProcedureJudiciaire()
                    ->setNumeroProcedure('PRO3177')
                    ->setServiceEnqueteur('DPNC')
                    ->setTelephone('0123456789')
            )
            ->setPiecesJointes([
                $this->getReference('document-agent-fdo-photo-2', Document::class),
            ]);
        $manager->persist($declarationPolice);

        $brouillonGendarmerie = new DeclarationFDOBrisPorte()
            ->setDateCreation(new \DateTimeImmutable()->sub(\DateInterval::createFromDateString('5 days')))
            ->setAgent($this->getReference('agent-gendarme', Agent::class))
            ->setEstErreur(DeclarationFDOBrisPorteErreurType::DOUTE)
            ->setDateOperation(new \DateTimeImmutable('today')->sub(\DateInterval::createFromDateString('6 days')))
            ->setDescriptionErreur('Trompé de porte')
            ->setAdresse(
                new Adresse()
                    ->setLigne1('127 boulevard des Fleurs')
                    ->setCodePostal('69004')
                    ->setLocalite('LYON')
            )
            ->setProcedure(
                new ProcedureJudiciaire()
                    ->setNumeroProcedure('PRO3491')
                    ->setServiceEnqueteur('GPNV')
                    ->setTelephone('0234567891')
                    ->setNomMagistrat('MARTEAU')
                    ->setJuridictionOuParquet('APPEL PARIS')
            )
            ->setPiecesJointes([
                $this->getReference('document-agent-fdo-photo-1', Document::class),
                $this->getReference('document-agent-fdo-photo-3', Document::class),
            ])
            ->setPrecisionsRequerant('Logement vide lors de la perquisition')
            ->setCoordonneesRequerant(
                new CoordonneesRequerant()
                    ->setCivilite(Civilite::MME)
                    ->setNom('RENTE')
                    ->setPrenom('Rekke')
                    ->setTelephone('06 11 11 11 11')
                    ->setCourriel('rekke@courriel.fr')
            );

        $manager->persist($brouillonGendarmerie);

        $declarationGendarmerie = new DeclarationFDOBrisPorte()
            ->setEstErreur(DeclarationFDOBrisPorteErreurType::OUI)
            ->setDescriptionErreur('Intervention à la mauvaise porte')
            ->setDateCreation(
                new \DateTimeImmutable()->sub(
                    \DateInterval::createFromDateString('1 day')
                )
            )
            ->setDateOperation(
                new \DateTimeImmutable()->sub(\DateInterval::createFromDateString('1 day'))
            )
            ->setAgent($this->getReference('agent-gendarme', Agent::class))
            ->setAdresse(
                new Adresse()
                    ->setLigne1('19 rue de la Gare')
                    ->setCodePostal('75019')
                    ->setLocalite('PARIS')
            )
            ->setDateSoumission(new \DateTimeImmutable())
            ->setProcedure(
                new ProcedureJudiciaire()
                    ->setNumeroProcedure('PRO871552')
                    ->setServiceEnqueteur('GNFD')
                    ->setTelephone('0123456789')
            )
            ->setCoordonneesRequerant(
                new CoordonneesRequerant()
                    ->setNom('LEMÉE')
                    ->setPrenom('Pierre')
                    ->setCivilite(Civilite::M)
                    ->setCourriel($this->getReference('requerant-aix-en-provence', Usager::class)->getEmail())
                    ->setTelephone('0123456789')
            );
        $manager->persist($declarationGendarmerie);

        if ('test' === $this->environnement) {
            $this->chargerDeclarationsInvitation($manager);
        }

        $manager->flush();
    }

    protected function chargerDeclarationsInvitation(ObjectManager $manager): void
    {
        $invitations = [
            self::REFERENCE_INVITATION_ACTIVATION_COURRIEL => ['Isabelle', 'NVITÉE', Civilite::MME, 'isabelle.nvitee@courriel.fr'],
            self::REFERENCE_INVITATION_ACTIVATION_FRANCE_CONNECT => ['Ivan', 'VITE', Civilite::M, 'ivan.vite@courriel.fr'],
            self::REFERENCE_INVITATION_FRANCE_CONNECT_MAUVAIS_COURRIEL => ['Paul', 'HYTE', Civilite::M, 'paul.hyte@courriel.fr'],
            self::REFERENCE_INVITATION_CONNEXION => ['Isidore', 'TRES', Civilite::M, $this->getReference('requerant-istres', Usager::class)->getEmail()],
            self::REFERENCE_INVITATION_AIGUILLAGE_CONNEXION => ['Anne', 'CENIS', Civilite::MME, $this->getReference('requerant-ancenis', Usager::class)->getEmail()],
        ];

        foreach ($invitations as $reference => [$prenom, $nom, $civilite, $courriel]) {
            $manager->persist(
                new DeclarationFDOBrisPorte()
                    ->setReference($reference)
                    ->setEstErreur(DeclarationFDOBrisPorteErreurType::OUI)
                    ->setDescriptionErreur('Intervention à la mauvaise porte')
                    ->setDateCreation(new \DateTimeImmutable()->sub(\DateInterval::createFromDateString('2 days')))
                    ->setDateOperation(new \DateTimeImmutable()->sub(\DateInterval::createFromDateString('3 days')))
                    ->setDateSoumission(new \DateTimeImmutable()->sub(\DateInterval::createFromDateString('1 day')))
                    // Un agent sans autre déclaration, pour ne pas modifier les listes des autres agents
                    ->setAgent($this->getReference('agent-interieur', Agent::class))
                    ->setAdresse(
                        new Adresse()
                            ->setLigne1('8 rue des Invitations')
                            ->setCodePostal('75011')
                            ->setLocalite('PARIS')
                    )
                    ->setProcedure(
                        new ProcedureJudiciaire()
                            ->setNumeroProcedure('PRO-E2E')
                            ->setServiceEnqueteur('DPNC')
                            ->setTelephone('0123456789')
                    )
                    ->setCoordonneesRequerant(
                        new CoordonneesRequerant()
                            ->setCivilite($civilite)
                            ->setPrenom($prenom)
                            ->setNom($nom)
                            ->setTelephone('0612345678')
                            ->setCourriel($courriel)
                    )
            );
        }
    }
}
