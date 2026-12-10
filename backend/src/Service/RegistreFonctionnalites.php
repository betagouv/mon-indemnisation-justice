<?php

namespace MonIndemnisationJustice\Service;

use Doctrine\Bundle\FixturesBundle\Command\LoadDataFixturesDoctrineCommand;
use MonIndemnisationJustice\Entity\DossierType;
use Symfony\Bundle\FrameworkBundle\Routing\Attribute\AsRoutingConditionService;
use Symfony\Component\Console\Event\ConsoleCommandEvent;
use Symfony\Component\Console\Event\ConsoleTerminateEvent;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsRoutingConditionService]
class RegistreFonctionnalites
{
    /**
     * Suivi des évènements de courriel par Brevo.
     */
    public const string BREVO = 'brevo';
    /**
     * Envoi des courriels quand un dossier change d'état  (voir `DossierTransitionListener`).
     */
    public const string COURRIEL_DOSSIER = 'courriel_dossier';


    /** Indique si le processus courant charge les données de fixtures (commande `doctrine:fixtures:load`). */
    private bool $chargementFixturesEnCours = false;

    /**
     * Liste des types de dossiers actifs sur la plateforme.
     *
     * @var array<DossierType>
     */
    protected array $typesDossiersActifs;

    public function __construct(
        protected readonly CollecteurEvenementBrevo $collecteurEvenementBrevo,
        #[Autowire('%env(APP_ENV)')]
        protected readonly string $env,
        #[Autowire(env: 'string:default::MIJ_PREJUDICES_ACTIFS')]
        string $prejudicesActifs,
    ) {
        $this->typesDossiersActifs = explode(',', $prejudicesActifs)
                // extraction des types de dossier
                |> (fn (array $valeurs) => array_map(DossierType::depuis(...), $valeurs))
                // élimination des valeurs nulles et ajout des bris de porte, actifs systématiquement
                |> (fn (array $types) => [DossierType::BRIS_PORTE, ...array_filter($types)])
                // Dédoublonnage en indexant par valeur (les enums ne sont pas comparables via array_unique)
                |> (fn (array $types) => array_column($types, null, 'value'))
                |> array_values(...);

    }

    public function estActive(string $fonctionnalite): bool
    {
        return match ($fonctionnalite) {
            self::BREVO => $this->collecteurEvenementBrevo->estActif(),
            // Lors du chargement des fixtures, les courriels ne partent que si l'environnement l'autorise
            self::COURRIEL_DOSSIER => !$this->chargementFixturesEnCours || 'test' === $this->env,
            default => false,
        };
    }

    public function estPrejudiceActif(string|DossierType $prejudice): bool
    {
        return in_array(DossierType::depuis($prejudice), $this->typesDossiersActifs, true);
    }

    #[AsEventListener]
    public function debutCommande(ConsoleCommandEvent $event): void
    {
        if ($event->getCommand() instanceof LoadDataFixturesDoctrineCommand) {
            $this->chargementFixturesEnCours = true;
        }
    }

    #[AsEventListener]
    public function finCommande(ConsoleTerminateEvent $event): void
    {
        if ($event->getCommand() instanceof LoadDataFixturesDoctrineCommand) {
            $this->chargementFixturesEnCours = false;
        }
    }
}
