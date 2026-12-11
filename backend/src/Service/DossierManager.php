<?php

namespace MonIndemnisationJustice\Service;

use MonIndemnisationJustice\Entity\Adresse;
use MonIndemnisationJustice\Entity\Agent;
use MonIndemnisationJustice\Entity\BrisPorte;
use MonIndemnisationJustice\Entity\DeclarationFDOBrisPorte;
use MonIndemnisationJustice\Entity\Dossier;
use MonIndemnisationJustice\Entity\DossierType;
use MonIndemnisationJustice\Entity\EtatDossierType;
use MonIndemnisationJustice\Entity\PersonnePhysique;
use MonIndemnisationJustice\Entity\Usager;
use MonIndemnisationJustice\Repository\AgentRepository;
use MonIndemnisationJustice\Repository\DossierRepository;

/**
 * Service qui assure les opérations essentielles autour du dossier, notamment la gestion de l'état.
 */
class DossierManager
{
    public function __construct(
        protected readonly DossierRepository $dossierRepository,
        protected readonly AgentRepository $agentRepository,
    ) {
    }

    /**
     * On parle de revenir à un n-ème état précédent, mais en réalité on va juste re-créer un nouvel état équivalent en
     * dessus de la pile d'historique d'état, lequel devient alors l'état courant.
     */
    public function revenir(Dossier $dossier, int $nbEtapes): void
    {
        $dossier->revenir($nbEtapes);
        $this->dossierRepository->save($dossier);
    }

    public function avancer(Dossier $dossier, ?Agent $agent = null, ?array $contexte = null): Dossier
    {
        /** @var EtatDossierType $etat */
        $etat = $dossier->getEtatDossier()->etatSuivant($contexte ?? []);

        $dossier->changerStatut(
            $etat,
            requerant: null === $agent && $etat->estActionRequerant(),
            agent: $agent,
            contexte: $contexte
        );

        $this->dossierRepository->save($dossier);

        return $dossier;
    }

    /**
     * On annule l'état courant en le supprimant de l'historique, l'état actuel repointant sur l'état précédant.
     */
    public function annuler(Dossier $dossier): void
    {
        $dossier->annulerEtat();
        $this->dossierRepository->save($dossier);
    }

    public function creerDepuisDeclaration(DeclarationFDOBrisPorte $declarationFDO, Usager $usager): Dossier
    {
        $dossier = Dossier::brisDePorte()
            ->setType(DossierType::BRIS_PORTE)
            ->setUsager($usager)
            ->setRequerant(
                // Si l'usager a déjà une personne physique associée, on utilise celle-ci
                $usager->getPersonne()->getPersonnePhysique() ??
                new PersonnePhysique()
                    ->setPersonne($usager->getPersonne())
            )
            ->setBrisPorte(
                new BrisPorte()
                    ->setDateOperation($declarationFDO->getDateOperation())
                    ->setAdresse(
                        new Adresse()
                            // On recopie les valeurs de l'adresse de la déclaration pour permettre au requérant de modifier
                            ->setLigne1($declarationFDO->getAdresse()->getLigne1())
                            ->setLigne2($declarationFDO->getAdresse()->getLigne2())
                            ->setCodePostal($declarationFDO->getAdresse()->getCodePostal())
                            ->setLocalite($declarationFDO->getAdresse()->getLocalite())
                    )
            );
        $declarationFDO->setBrisPorte($dossier->getBrisPorte());

        $this->dossierRepository->save($dossier);

        return $dossier;
    }
}
