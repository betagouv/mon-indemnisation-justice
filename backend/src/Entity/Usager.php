<?php

namespace MonIndemnisationJustice\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Event\PrePersistEventArgs;
use Doctrine\ORM\Mapping as ORM;
use MonIndemnisationJustice\Repository\UsagerRepository;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: UsagerRepository::class)]
#[ORM\Table(name: 'usagers')]
#[ORM\UniqueConstraint(name: 'UNIQ_IDENTIFIER_EMAIL', fields: ['email'])]
#[ORM\UniqueConstraint(name: 'UNIQ_IDENTIFIER_SUB', fields: ['sub'])]
#[ORM\HasLifecycleCallbacks]
#[UniqueEntity(fields: ['email'], message: 'Cette adresse courriel est déjà utilisée')]
#[\AllowDynamicProperties]
class Usager implements UserInterface, PasswordAuthenticatedUserInterface
{
    public const string ROLE_REQUERANT = 'ROLE_REQUERANT';

    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'IDENTITY')]
    #[ORM\Column]
    protected ?int $id = null;

    #[ORM\Column(nullable: true)]
    protected ?string $password = null;

    #[ORM\Column(nullable: true)]
    protected ?string $sub = null;

    #[ORM\Column(type: 'boolean')]
    protected bool $estVerifieCourriel = false;

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank(message: 'L\'adresse courriel est obligatoire')]
    #[Assert\Email(message: "L'adresse courriel n'est pas valide")]
    protected ?string $email = null;

    /**
     * @var list<string> The user roles
     */
    #[ORM\Column(type: 'simple_array')]
    protected array $roles = [self::ROLE_REQUERANT];

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: false)]
    protected \DateTimeImmutable $dateInscription;

    #[ORM\Column(type: 'string', length: 12, nullable: true)]
    protected ?string $jetonVerification;

    #[ORM\Column(options: ['default' => false])]
    protected bool $isPersonneMorale = false;

    #[ORM\OneToMany(targetEntity: Dossier::class, mappedBy: 'usager', cascade: ['remove'])]
    #[ORM\OrderBy(['dateCreation' => \SortDirection::Ascending])]
    /** @var Collection<Dossier> */
    protected Collection $dossiers;


    #[ORM\OneToOne(targetEntity: Personne::class, cascade: ['persist', 'remove'])]
    #[ORM\JoinColumn(nullable: false)]
    protected Personne $personne;

    // Présence d'un avocat rattaché = usager avocat.
    #[ORM\OneToOne(targetEntity: Avocat::class)]
    #[ORM\JoinColumn(name: 'avocat_id', referencedColumnName: 'numero_cnbf', nullable: true)]
    protected ?Avocat $avocat = null;

    public function __construct()
    {
        $this->dossiers = new ArrayCollection();
    }

    public function __toString(): string
    {
        return $this->personne->__toString();
    }

    public function getNomCourant(bool $civilite = false, bool $capital = false): string
    {
        return $this->personne->getNomCourant($civilite, $capital);
    }

    public function getNomComplet(): string
    {
        return $this->personne->getNomComplet();
    }

    #[ORM\PrePersist]
    public function onPrePersist(PrePersistEventArgs $args): void
    {
        $this->dateInscription = new \DateTimeImmutable();
    }

    public function getPId(): ?int
    {
        return $this->getId();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * @deprecated préférer `getCourriel())`
     */
    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function getCourriel(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;

        return $this;
    }

    public function estFeminin(): bool
    {
        return $this->personne->estFeminin();
    }

    public function getPlaintextRole(): string
    {
        return '';
    }

    public function hasRole(string $role): bool
    {
        return in_array($role, $this->getRoles());
    }

    public function addRole(string $role): self
    {
        if (self::ROLE_REQUERANT === $role
            && !in_array($role, $this->roles)
        ) {
            $this->roles[] = $role;
        }

        return $this;
    }

    /**
     * A visual identifier that represents this user.
     *
     * @see UserInterface
     */
    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }

    /**
     * @return list<string>
     *
     * @see UserInterface
     */
    public function getRoles(): array
    {
        $roles = $this->roles;
        // guarantee every user at least has ROLE_USER
        $roles[] = 'ROLE_USER';

        return array_unique($roles);
    }

    /**
     * @param list<string> $roles
     */
    public function setRoles(array $roles): static
    {
        $this->roles = $roles;

        return $this;
    }

    /**
     * @see PasswordAuthenticatedUserInterface
     */
    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    public function getSub(): ?string
    {
        return $this->sub;
    }

    public function setSub(?string $sub): Usager
    {
        $this->sub = $sub;

        return $this;
    }

    public function getEstFranceConnect(): bool
    {
        return $this->estFranceConnect();
    }

    public function estFranceConnect(): bool
    {
        return null !== $this->sub;
    }

    /**
     * @see UserInterface
     */
    public function eraseCredentials(): void
    {
        // If you store any temporary, sensitive data on the user, clear it here
        // $this->plainPassword = null;
    }

    public function getUsername(): ?string
    {
        return $this->email;
    }

    public function getDateInscription(): ?\DateTimeInterface
    {
        return $this->dateInscription;
    }

    public function getJetonVerification(): ?string
    {
        return $this->jetonVerification;
    }

    public function supprimerJetonVerification(): self
    {
        $this->jetonVerification = null;

        return $this;
    }

    public function genererJetonVerification(): void
    {
        $alphabet = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $this->jetonVerification = '';

        for ($i = 0; $i < 12; ++$i) {
            $this->jetonVerification .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
    }

    public function estVerifieCourriel(): bool
    {
        return $this->estVerifieCourriel;
    }

    public function setVerifieCourriel(): static
    {
        $this->jetonVerification = null;
        $this->estVerifieCourriel = true;

        return $this;
    }

    public function isPersonneMorale(): bool
    {
        return $this->isPersonneMorale;
    }

    public function setIsPersonneMorale(bool $isPersonneMorale): static
    {
        $this->isPersonneMorale = $isPersonneMorale;

        return $this;
    }

    public function getPersonne(): Personne
    {
        return $this->personne;
    }

    public function setPersonne(Personne $personne): Usager
    {
        $this->personne = $personne;

        return $this;
    }

    public function getAvocat(): ?Avocat
    {
        return $this->avocat;
    }

    public function setAvocat(?Avocat $avocat): static
    {
        $this->avocat = $avocat;

        return $this;
    }

    public function estAvocat(): bool
    {
        return null !== $this->avocat;
    }

    public function getDernierDossier(): ?Dossier
    {
        return $this->dossiers->isEmpty() ? null : $this->dossiers->last();
    }

    /**
     * @return Dossier[]|Collection
     */
    public function getDossiersBrisDePorte(): array|Collection
    {
        return $this->dossiers->filter(fn (Dossier $dossier) => DossierType::BRIS_PORTE === $dossier->getType());
    }

    public function nbDossiersEnAttente(): int
    {
        return $this->dossiers->filter(fn (Dossier $dossier) => !$dossier->estDepose())->count();
    }

    public static function creerDepuisDeclaration(DeclarationFDOBrisPorte $declaration): self
    {
        $coordonneesRequerant = $declaration->getCoordonneesRequerant();

        return new self()
            ->setEmail($coordonneesRequerant->getCourriel())
            ->setPersonne(
                new Personne()
                    ->setCivilite($coordonneesRequerant->getCivilite())
                    ->setPrenom($coordonneesRequerant->getPrenom())
                    ->setCourriel($coordonneesRequerant->getCourriel())
                    ->setTelephone($coordonneesRequerant->getTelephone())
                    ->setNom($coordonneesRequerant->getNom())
                    ->setNomNaissance($coordonneesRequerant->getNom())
            );
    }
}
