<?php

namespace MonIndemnisationJustice\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Event\PrePersistEventArgs;
use Doctrine\ORM\Mapping as ORM;
use MonIndemnisationJustice\Event\Listener\DossierEntitylistener;
use MonIndemnisationJustice\Repository\DossierRepository;

#[ORM\Entity(repositoryClass: DossierRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[ORM\Table(name: 'dossiers')]
#[ORM\EntityListeners([DossierEntitylistener::class])]
#[\AllowDynamicProperties]
class Dossier
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'IDENTITY')]
    #[ORM\Column]
    public ?int $id = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $reference = null;

    #[ORM\Column(length: 64, enumType: DossierType::class)]
    protected DossierType $type;

    #[ORM\ManyToOne(targetEntity: Usager::class, cascade: ['persist'], inversedBy: 'dossiers')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    // L'usager qui a initié la requête
    protected Usager $usager;

    #[ORM\ManyToOne(targetEntity: Agent::class, cascade: ['persist'], inversedBy: 'dossiers')]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    // L'agent rédacteur qui instruit le dossier
    protected ?Agent $redacteur = null;

    #[ORM\ManyToOne(targetEntity: PersonnePhysique::class, cascade: ['persist', 'remove'], inversedBy: 'dossiers')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'CASCADE')]
    protected ?PersonnePhysique $requerantPersonnePhysique;

    #[ORM\ManyToOne(targetEntity: PersonneMorale::class, cascade: ['persist', 'remove'], inversedBy: 'dossiers')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'CASCADE')]
    protected ?PersonneMorale $requerantPersonneMorale;

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    protected bool $estPersonneMorale = false;

    #[ORM\Column(type: 'text', nullable: true)]
    protected ?string $notes = null;

    #[ORM\OneToOne(targetEntity: EtatDossier::class, inversedBy: null)]
    #[ORM\JoinColumn(name: 'etat_actuel_id', referencedColumnName: 'id', onDelete: 'SET NULL')]
    protected ?EtatDossier $etatDossier = null;

    #[ORM\OneToMany(targetEntity: EtatDossier::class, mappedBy: 'dossier', cascade: ['persist', 'remove'], fetch: 'EAGER', orphanRemoval: true)]
    #[ORM\OrderBy(['dateEntree' => \SortDirection::Ascending])]
    /** @var Collection<EtatDossier> */
    protected Collection $historiqueEtats;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: false)]
    protected \DateTimeImmutable $dateCreation;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    protected ?\DateTimeImmutable $dateDepot = null;

    #[ORM\JoinTable(name: 'document_dossiers')]
    #[ORM\JoinColumn(name: 'dossier_id', referencedColumnName: 'id', onDelete: 'CASCADE')]
    #[ORM\ManyToMany(targetEntity: Document::class, inversedBy: 'dossiers', cascade: ['persist', 'remove'], orphanRemoval: true)]
    /** @var Collection<Document> */
    protected Collection $piecesJointes;
    protected ?array $documentsParType = null;

    #[ORM\OneToOne(targetEntity: BrisPorte::class, inversedBy: 'dossier', cascade: ['persist', 'remove'])]
    #[ORM\JoinColumn(name: 'bris_porte_id', nullable: true)]
    protected ?BrisPorte $brisPorte = null;

    #[ORM\Column(type: Types::FLOAT, precision: 10, scale: 2, nullable: true)]
    private ?float $propositionIndemnisation = null;

    /**
     * Requête de signature actuelle, la plus récente de {@see $requetesSignatureRequerant}.
     */
    #[ORM\OneToOne(targetEntity: RequeteSignatureRequerant::class, inversedBy: null)]
    #[ORM\JoinColumn(name: 'requete_signature_actuelle_id', referencedColumnName: 'id', onDelete: 'SET NULL')]
    protected ?RequeteSignatureRequerant $requeteSignatureRequerant = null;

    /**
     * Historique des requêtes de signature : une nouvelle requête peut remplacer l'actuelle une fois celle-ci fermée
     * (expirée ou annulée).
     *
     * @var Collection<RequeteSignatureRequerant>
     */
    #[ORM\OneToMany(targetEntity: RequeteSignatureRequerant::class, mappedBy: 'dossier', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['dateCreation' => \SortDirection::Ascending])]
    protected Collection $requetesSignatureRequerant;

    public function __construct()
    {
        $this->brisPorte = new BrisPorte();
        $this->dateCreation = new \DateTimeImmutable();
        $this->piecesJointes = new ArrayCollection([]);
        $this->historiqueEtats = new ArrayCollection([]);
        $this->requetesSignatureRequerant = new ArrayCollection([]);
    }

    #[ORM\PrePersist]
    public function onPrePersist(PrePersistEventArgs $args): void
    {
        if ($this->historiqueEtats->isEmpty()) {
            $this->changerStatut(EtatDossierType::DOSSIER_A_FINALISER, requerant: null === $this->brisPorte->getDeclarationFDO(), agent: $this->brisPorte->getDeclarationFDO()?->getAgent());
        }
    }

    #[ORM\PostLoad]
    public function onLoaded(): void
    {
        $this->documentsParType = $this->piecesJointes->reduce(
            function (array $carry, Document $document) {
                if (!isset($carry[$document->getType()->value])) {
                    $carry[$document->getType()->value] = [];
                }

                $carry[$document->getType()->value][] = $document;

                return $carry;
            },
            []
        );
    }

    public function getPid(): ?int
    {
        return $this->getId();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getIdOuReference(): string
    {
        return $this->reference ?? strval($this->id);
    }

    /**
     * Détail à rajouter à la référence : nom prénom de la personne physique ou raison sociale de la personne morale.
     */
    public function getDetailReference(): string
    {
        return $this->estPersonneMorale ? $this->requerantPersonneMorale->getRaisonSociale() : $this->requerantPersonnePhysique->getNomCourant(capital: true);
    }

    public function estPersonneMorale(): ?bool
    {
        return $this->estPersonneMorale;
    }

    public function setPersonneMorale(?bool $estPersonneMorale = false): self
    {
        if (null !== $estPersonneMorale) {
            $this->estPersonneMorale = $estPersonneMorale;
        }

        return $this;
    }

    public function getRequerantPersonneMorale(): ?PersonneMorale
    {
        return $this->requerantPersonneMorale;
    }

    public function getRequerantPersonnePhysique(): ?PersonnePhysique
    {
        return $this->requerantPersonnePhysique;
    }

    public function getRequerantPersonne(): ?Personne
    {
        return $this->estPersonneMorale() && null !== $this->requerantPersonneMorale?->getRepresentantLegal()->getNom() ?
            $this->requerantPersonneMorale?->getRepresentantLegal()
            : $this->requerantPersonnePhysique?->getPersonne();
    }

    public function getAdresseRequerant(): ?Adresse
    {
        return $this->estPersonneMorale() ? $this->requerantPersonneMorale->getAdresse() : $this->requerantPersonnePhysique->getAdresse();
    }

    public function getCourrielRequerant(): string
    {
        return $this->getRequerantPersonne()->getCourriel();
    }

    public function setRequerant(PersonnePhysique|PersonneMorale $requerant): self
    {
        if ($requerant instanceof PersonneMorale) {
            $this->requerantPersonneMorale = $requerant;
        } else {
            $this->requerantPersonnePhysique = $requerant;
        }

        return $this;
    }

    /**
     * Affiche l'appellation officielle du requérant, soit:
     * - "Monsieur DUPONT Jean" pour un particulier
     * - "la société ACME représentée par Madame DUPONT, née MARTIN, Jeanne" pour un particulier
     */
    public function getNomCompletRequerant(): string
    {
        return ($this->requerantPersonneMorale
                ? "la société {$this->requerantPersonneMorale->getRaisonSociale()} représentée par " : '').$this->requerantPersonnePhysique->getNomComplet();
    }

    public function getUsager(): ?Usager
    {
        return $this->usager;
    }

    public function setUsager(?Usager $usager): self
    {
        $this->usager = $usager;

        return $this;
    }

    public function getBrisPorte(): ?BrisPorte
    {
        return $this->brisPorte;
    }

    public function setBrisPorte(?BrisPorte $brisPorte): Dossier
    {
        $this->brisPorte = $brisPorte;

        return $this;
    }

    public function getRedacteur(): ?Agent
    {
        return $this->redacteur;
    }

    public function setRedacteur(?Agent $redacteur): Dossier
    {
        $this->redacteur = $redacteur;

        return $this;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(?string $notes): Dossier
    {
        $this->notes = $notes;

        return $this;
    }

    public function changerStatut(EtatDossierType $type, bool $requerant = false, ?Agent $agent = null, ?array $contexte = null): self
    {
        if ($requerant) {
            return $this->setEtat(EtatDossier::creerRequerant($this, $type, $contexte));
        }
        if (null !== $agent) {
            return $this->setEtat(EtatDossier::creerAgent($this, $type, $agent, $contexte));
        }

        return $this->setEtat(EtatDossier::creer($this, $type, $contexte));
    }

    public function annulerEtat(): self
    {
        $this->etatDossier = $this->historiqueEtats->get($this->historiqueEtats->count() - 2);
        $this->historiqueEtats->remove($this->historiqueEtats->count() - 1);

        return $this;
    }

    public function revenir(int $nbEtapes): self
    {
        if ($nbEtapes >= $this->historiqueEtats->count()) {
            throw new \LogicException(sprintf('Impossible de revenir plus de %d état(s) en arrière', $this->historiqueEtats->count() - 1));
        }

        /** @var EtatDossier $etatPrecedent */
        $etatPrecedent = $this->historiqueEtats->get($this->historiqueEtats->count() - ($nbEtapes + 1));

        $this->setEtat(
            EtatDossier::creer($this, $etatPrecedent->getEtat(), $etatPrecedent->getContexte())
                ->setAgent($etatPrecedent->getAgent())
                ->setRequerant($etatPrecedent->getRequerant()),
            false
        );

        return $this;
    }

    public function getLastStatut(): EtatDossier
    {
        return $this->getEtatDossier();
    }

    public function getEtatPrecedent(): ?EtatDossier
    {
        return $this->historiqueEtats->filter(fn (EtatDossier $etat) => $etat->getDateEntree() < $this->etatDossier->getDateEntree())->last();
    }

    public function getEtatDossier(): ?EtatDossier
    {
        return $this->etatDossier;
    }

    public function setEtatDossier(?EtatDossier $etatDossier): self
    {
        return $this;
    }

    public function getHistoriqueEtats(): Collection
    {
        return $this->historiqueEtats;
    }

    /**
     * @param EtatDossier[] $etats
     */
    public function setHistoriqueEtats(array $etats): void
    {
        foreach ($etats as $etat) {
            $this->historiqueEtats->add($etat->setDossier($this));
        }

        $this->etatDossier = $this->historiqueEtats->last();
    }

    public function estEditable(): bool
    {
        return $this->etatDossier->estEditable();
    }

    public function estCloturable(): bool
    {
        return $this->etatDossier->estCloturable();
    }

    public function estAAttribuer(): bool
    {
        return $this->etatDossier->estAAttribuer();
    }

    public function peutEtreReattribue(): bool
    {
        return $this->etatDossier->peutEtreReattribue();
    }

    public function estASigner(): bool
    {
        return $this->etatDossier->estASigner();
    }

    public function estSigne(): bool
    {
        return $this->etatDossier->estSigne();
    }

    public function estDecide(): bool
    {
        return $this->etatDossier->estDecide();
    }

    public function estAccepte(): bool
    {
        return $this->etatDossier->estAccepte();
    }

    public function estRejete(): bool
    {
        return $this->etatDossier->estRejete();
    }

    public function getEtat(EtatDossierType $type): ?EtatDossier
    {
        return $this->historiqueEtats->findFirst(fn (int $index, EtatDossier $etat) => $etat->getEtat() === $type);
    }

    public function estCloture(): bool
    {
        return EtatDossierType::DOSSIER_CLOTURE === $this->getEtatDossier()->getEtat();
    }

    public function estDepose(): bool
    {
        return null !== $this->getDateDeclaration();
    }

    public function getDateCreation(): \DateTimeInterface
    {
        return $this->dateCreation;
    }

    public function setDateCreation(\DateTimeImmutable $dateCreation): static
    {
        $this->dateCreation = $dateCreation;

        return $this;
    }

    public function getDateDepot(): ?\DateTimeImmutable
    {
        return $this->dateDepot;
    }

    public function setDateDepot(\DateTimeImmutable $dateDepot): Dossier
    {
        $this->dateDepot = $dateDepot;

        return $this;
    }

    public function getDateDeclaration(): ?\DateTimeImmutable
    {
        return $this->getDateDepot();
    }

    public function getDateSignatureAgent(): ?\DateTimeImmutable
    {
        return $this->getDateEtat(EtatDossierType::DOSSIER_OK_A_APPROUVER);
    }

    public function getDateSignatureRequerant(): ?\DateTimeImmutable
    {
        return $this->getDateEtat(EtatDossierType::DOSSIER_OK_A_VERIFIER);
    }

    public function getReference(): ?string
    {
        return $this->reference;
    }

    public function setReference(string $reference): self
    {
        $this->reference = $reference;

        return $this;
    }

    public function ajouterDocument(Document $document): static
    {
        $this->piecesJointes->add($document);
        $this->documentsParType[$document->getType()->value][] = $document;

        return $this;
    }

    public function supprimerDocumentsParType(DocumentType $type): void
    {
        foreach ($this->piecesJointes->filter(fn (Document $d) => $d->getType() === $type) as $document) {
            $this->piecesJointes->removeElement($document);
        }

        $this->documentsParType[$type->value] = [];
    }

    public function getPiecesJointes(): Collection
    {
        return $this->piecesJointes;
    }

    public function getDocumentsATransmettre(): Collection
    {
        return $this->piecesJointes->filter(fn (Document $document) => in_array($document->getType(), [
            DocumentType::TYPE_COURRIER_REQUERANT,
            DocumentType::TYPE_ARRETE_PAIEMENT,
            DocumentType::TYPE_CARTE_IDENTITE,
            DocumentType::TYPE_RIB,
        ]));
    }

    public function getDocumentParType(DocumentType $type): ?Document
    {
        return $this->documentsParType[$type->value][0] ?? null;
    }

    public function getOrCreatePropositionIndemnisation(): Document
    {
        return $this->getOrCreateDocument(DocumentType::TYPE_COURRIER_MINISTERE);
    }

    public function getOrCreateArretePaiement(): Document
    {
        return $this->getOrCreateDocument(DocumentType::TYPE_ARRETE_PAIEMENT);
    }

    /**
     * @return Document[]
     */
    public function getDocumentsParType(DocumentType $type): array
    {
        return $this->documentsParType[$type->value] ?? [];
    }

    public function getCourrierDecision(): ?Document
    {
        return $this->getDocumentParType(DocumentType::TYPE_COURRIER_MINISTERE);
    }

    public function getArretePaiement(): ?Document
    {
        return $this->getDocumentParType(DocumentType::TYPE_ARRETE_PAIEMENT);
    }

    public function getPropositionIndemnisation(): ?string
    {
        return $this->propositionIndemnisation;
    }

    public function getMontantIndemnisation(): ?float
    {
        return $this->propositionIndemnisation ? floatval($this->propositionIndemnisation) : null;
    }

    public function setPropositionIndemnisation(float $propositionIndemnisation): self
    {
        $this->propositionIndemnisation = $propositionIndemnisation;

        return $this;
    }

    public function estEligibleSignatureElectronique(): bool
    {
        return DossierType::BRIS_PORTE === $this->type && !$this->estPersonneMorale();
    }

    public function getRequeteSignatureRequerant(): ?RequeteSignatureRequerant
    {
        return $this->requeteSignatureRequerant;
    }

    /**
     * Rattache la requête de signature au dossier, l'ajoute à l'historique et en fait la requête actuelle.
     */
    public function ajouterRequeteSignatureRequerant(RequeteSignatureRequerant $requeteSignatureRequerant): Dossier
    {
        $requeteSignatureRequerant->setDossier($this);

        if (!$this->requetesSignatureRequerant->contains($requeteSignatureRequerant)) {
            $this->requetesSignatureRequerant->add($requeteSignatureRequerant);
        }

        $this->requeteSignatureRequerant = $requeteSignatureRequerant;

        return $this;
    }

    /**
     * @return Collection<RequeteSignatureRequerant>
     */
    public function getRequetesSignatureRequerant(): Collection
    {
        return $this->requetesSignatureRequerant;
    }

    /**
     * Requête de signature signée la plus récente, i.e. la dernière acceptation du requérant.
     */
    public function getDerniereRequeteSignatureRequerantSignee(): ?RequeteSignatureRequerant
    {
        foreach (array_reverse($this->requetesSignatureRequerant->toArray()) as $requete) {
            if ($requete->estSignee()) {
                return $requete;
            }
        }

        return null;
    }

    /**
     * Coordonnées bancaires du compte sur lequel verser l'indemnisation : celles que le requérant a acceptées lors de
     * sa dernière signature. Elles sont portées par chaque requête de signature, qui conserve ainsi les coordonnées avec
     * lesquelles elle a été émise.
     */
    public function getReferenceBancaire(): ?ReferenceBancaire
    {
        return $this->getDerniereRequeteSignatureRequerantSignee()?->getReferenceBancaire();
    }

    /**
     * Une (nouvelle) signature peut être démarrée s'il n'y en a pas encore, ou si l'actuelle est fermée.
     */
    public function peutDemarrerSignature(): bool
    {
        return null === $this->requeteSignatureRequerant || $this->requeteSignatureRequerant->estFermee();
    }

    public function getType(): DossierType
    {
        return $this->type;
    }

    public function setType(DossierType $type): Dossier
    {
        $this->type = $type;

        return $this;
    }

    public function getMotifCloture(): ?string
    {
        return $this->getEtatDossier()->getElementContexte('motif');
    }

    public function getExplicationCloture(): ?string
    {
        return $this->getEtatDossier()->getElementContexte('explication');
    }

    public function getOrCreateDocument(DocumentType $type): Document
    {
        /** @var Document|null $document */
        $document = null;
        if ($type->estUnique()) {
            $document = $this->getDocumentParType($type);
        }

        return $document ?? new Document()->setType($type)->ajouterAuDossier($this);
    }

    public function retirerPieceJointe(Document $pieceJointe): self
    {
        $this->piecesJointes->removeElement($pieceJointe);
        // On réordonne les pièces jointes pour que les indices soient cohérents
        $this->piecesJointes = new ArrayCollection($this->piecesJointes->getValues());

        return $this;
    }

    /**
     * @param bool|null $progression est-ce qu'il s'agit d'une avancée d'un état vers le suivant ou d'un retour arrière ?
     *
     * @return $this
     */
    protected function setEtat(EtatDossier $etat, ?bool $progression = true): static
    {
        $this->historiqueEtats->add($etat);
        $this->etatDossier = $this->historiqueEtats->last();

        $this->etatDossier->postActivation($progression);

        return $this;
    }

    protected function getDateEtat(EtatDossierType $etat): ?\DateTimeImmutable
    {
        return $this->historiqueEtats
            ->findFirst(
                fn (int $index, EtatDossier $e) => $etat === $e->getEtat()
            )?->getDate();
    }

    public static function brisDePorte(): Dossier
    {
        return new self()->setType(DossierType::BRIS_PORTE);
    }

    public static function brisDePorteDepuisTestEligibilite(TestEligibiliteBrisPorte $testEligibilite): Dossier
    {
        return Dossier::brisDePorte()
            ->setUsager($testEligibilite->usager)
            ->setRequerant(
                RapportAuLogement::BAILLEUR_SOCIAL === $testEligibilite->rapportAuLogement ?
                    new PersonneMorale()
                        ->setRepresentantLegal($testEligibilite->usager->getPersonne())
                        ->setType(PersonneMoraleType::BAILLEUR_SOCIAL) :
                    // Si l'usager a déjà une personne physique associée, on utilise celle-ci
                    $testEligibilite->usager->getPersonne()->getPersonnePhysique() ??
                    new PersonnePhysique()
                        ->setPersonne($testEligibilite->usager->getPersonne())
            )
            ->setPersonneMorale(RapportAuLogement::BAILLEUR_SOCIAL === $testEligibilite->rapportAuLogement)
            ->setBrisPorte(
                new BrisPorte()
                    ->setRapportAuLogement($testEligibilite->rapportAuLogement)
                    ->setTestEligibilite($testEligibilite)
            );
    }
}
