import {
  BlockedNavButtons,
  CadreEtape,
  NavButtons,
  StepActionContentieuse,
  StepDateDecision,
  StepDiligences,
  StepPiecesProc,
  StepTypeDecision,
} from "@/apps/public/delaiDeraisonnable/components/steps";
import type { StepProps } from "@/apps/public/delaiDeraisonnable/components/types";
import type { TestEligibiliteDelaiDeraisonnable } from "@/apps/public/delaiDeraisonnable/models/TestEligibiliteDelaiDeraisonnable";
import { TestEligibiliteDelaiDeraisonnableManagerInterface } from "@/apps/public/delaiDeraisonnable/services/TestEligibiliteDelaiDeraisonnableManager";
import {
  EtatParcours,
  Parcours,
  useParcours,
} from "@common/composants/dsfr/Parcours";
import { Alert } from "@codegouvfr/react-dsfr/Alert";
import Breadcrumb from "@codegouvfr/react-dsfr/Breadcrumb";
import { RadioButtons } from "@codegouvfr/react-dsfr/RadioButtons";
import { useInjection } from "inversify-react";
import React, { useEffect, useRef, useState } from "react";

type NomEtape =
  | "ETAT_PROCEDURE"
  | "DATE_DECISION"
  | "ACTION_CONTENTIEUSE"
  | "DECISIONS"
  | "PIECES"
  | "DILIGENCES";

type Props = {
  /** Un requérant est connecté : le dépôt de dossier lui est proposé. */
  connecte: boolean;
  /** Appelée à la fin du test, par exemple pour l'enregistrer côté serveur. */
  onComplete?: (
    test: TestEligibiliteDelaiDeraisonnable,
  ) => void | Promise<void>;
};

export function TesterMonEligibilite({ connecte, onComplete }: Props) {
  const manager =
    useInjection<TestEligibiliteDelaiDeraisonnableManagerInterface>(
      TestEligibiliteDelaiDeraisonnableManagerInterface.$,
    );
  // Reprend le test là où il en était (l'ancien écran de résultat reprend à la dernière étape)
  const [etapeEnregistree] = useState(() => {
    const etape = manager.get()?.etape;
    return etape === "RESULTAT" ? "DILIGENCES" : etape;
  });
  const debut = useRef<HTMLDivElement>(null);

  const effacerReponses = () => manager.effacer();

  // « Annuler » conserve les réponses, « Retour à l'accueil » (test bloqué) les efface
  const annuler = () => window.location.assign("/");
  const quitter = () => {
    effacerReponses();
    annuler();
  };

  /** Les étapes 2 à 6 partagent la même navigation, seul le composant du formulaire change. */
  const etapeFormulaire =
    (Composant: React.ComponentType<StepProps>) =>
    ({ precedente, suivante }: EtatParcours<NomEtape>) => (
      <Composant
        test={manager.get()}
        onPrecedent={precedente}
        onSuivant={suivante}
        onAnnuler={annuler}
        onRetour={quitter}
      />
    );

  const terminer = async () => {
    await onComplete?.(manager.get()!);
  };

  const definitions = {
    ETAT_PROCEDURE: {
      titre: "État de la procédure",
      // Une réponse négative à cette première question bloque le test
      composant: ({ suivante }: EtatParcours<NomEtape>) => (
        <EtatProcedure
          onSuivant={suivante}
          onAnnuler={annuler}
          onRetour={quitter}
        />
      ),
    },
    DATE_DECISION: {
      titre: "Date de la décision",
      composant: etapeFormulaire(StepDateDecision),
    },
    ACTION_CONTENTIEUSE: {
      titre: "État de la procédure",
      composant: etapeFormulaire(StepActionContentieuse),
    },
    DECISIONS: {
      titre: "Décisions de justice",
      composant: etapeFormulaire(StepTypeDecision),
    },
    PIECES: {
      titre: "Pièces de procédure",
      composant: etapeFormulaire(StepPiecesProc),
    },
    DILIGENCES: {
      titre: "Diligences",
      composant: ({ precedente }: EtatParcours<NomEtape>) => (
        <StepDiligences
          test={manager.get()}
          onPrecedent={precedente}
          onSuivant={terminer}
          onAnnuler={annuler}
          onRetour={quitter}
          connecte={connecte}
        />
      ),
    },
  };
  const parcours = useParcours<NomEtape>(
    definitions,
    etapeEnregistree as NomEtape | undefined,
  );

  // Mémorise l'endroit où reprendre le test
  useEffect(() => {
    if (manager.get()?.etape !== parcours.etape) {
      manager.modifier({ etape: parcours.etape });
    }
  }, [parcours.etape]);

  // Ramène le scroll en haut de la page à chaque changement d'étape
  useEffect(() => {
    debut.current?.scrollIntoView({ behavior: "instant" });
  }, [parcours.etape]);

  return (
    <div ref={debut} className="fr-container fr-my-3w">
      <Breadcrumb
        currentPageLabel="Test d'éligibilité"
        homeLinkProps={{ href: "/" }}
        segments={[
          {
            label: "Délai déraisonnable de procédure judiciaire",
            linkProps: { href: "/" },
          },
        ]}
      />

      <h1>Test d'éligibilité</h1>

      <Parcours parcours={parcours} />
    </div>
  );
}

type EtatProcedureProps = {
  onSuivant: () => void;
  onAnnuler: () => void;
  onRetour: () => void;
};

function EtatProcedure({ onSuivant, onAnnuler, onRetour }: EtatProcedureProps) {
  const manager =
    useInjection<TestEligibiliteDelaiDeraisonnableManagerInterface>(
      TestEligibiliteDelaiDeraisonnableManagerInterface.$,
    );
  const [procedureTerminee, setProcedureTerminee] = useState<
    boolean | undefined
  >(() => manager.get()?.procedureTerminee);
  const [soumis, setSoumis] = useState(false);

  const nonEligible = soumis && procedureTerminee === false;

  const repondre = (valeur: boolean) => {
    setProcedureTerminee(valeur);
    manager.modifier({ procedureTerminee: valeur });
    // Changer de réponse lève le blocage : l'usager peut corriger son choix
    setSoumis(false);
  };

  return (
    <form
      onSubmit={(e) => {
        e.preventDefault();
        if (procedureTerminee) {
          onSuivant();
        } else {
          setSoumis(true);
        }
      }}
    >
      <CadreEtape titre="État de la procédure">
        <RadioButtons
          orientation="horizontal"
          legend="La procédure est-elle terminée ?"
          hintText="Vous ne pouvez poursuivre ce test que si la juridiction concernée par votre demande d’indemnisation a rendu sa décision."
          options={[
            {
              label: "Oui",
              nativeInputProps: {
                value: "oui",
                checked: procedureTerminee === true,
                onChange: () => repondre(true),
              },
            },
            {
              label: "Non",
              nativeInputProps: {
                value: "non",
                checked: procedureTerminee === false,
                onChange: () => repondre(false),
              },
            },
          ]}
        />
        {nonEligible && (
          <Alert
            severity="error"
            title="Vous n’êtes pas éligible à l’indemnisation"
            description={
              <>
                <p>
                  La procédure concernée par votre demande est toujours en
                  cours.
                </p>
                <p>
                  Vous pourrez renouveler votre démarche une fois la décision
                  rendue par la juridiction.
                </p>
              </>
            }
          />
        )}
      </CadreEtape>
      {nonEligible ? (
        <BlockedNavButtons onRetour={onRetour} />
      ) : (
        <NavButtons
          onAnnuler={onAnnuler}
          peutContinuer={procedureTerminee !== undefined}
        />
      )}
    </form>
  );
}
