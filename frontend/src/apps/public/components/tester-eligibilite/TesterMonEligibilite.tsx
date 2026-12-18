import {
  BlockedNavButtons,
  NavButtons,
  StepActionContentieuse,
  StepDateDecision,
  StepDiligences,
  StepPiecesProc,
  StepTypeDecision,
  TOTAL_STEPS,
} from "@/apps/public/components/steps";
import type { StepProps } from "@/apps/public/components/types";
import type { TestEligibilite } from "@/apps/public/models/TestEligibilite";
import { criteresDe } from "@/apps/public/services/eligibiliteStore";
import { TestEligibiliteManagerInterface } from "@/apps/public/services/TestEligibiliteManager";
import {
  EtatParcours,
  Parcours,
  useParcours,
} from "@common/composants/dsfr/Parcours";
import { Alert } from "@codegouvfr/react-dsfr/Alert";
import Breadcrumb from "@codegouvfr/react-dsfr/Breadcrumb";
import { ButtonsGroup } from "@codegouvfr/react-dsfr/ButtonsGroup";
import { RadioButtons } from "@codegouvfr/react-dsfr/RadioButtons";
import { useInjection } from "inversify-react";
import React, { useEffect, useRef, useState } from "react";

type Ecran = "test" | "resultat";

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
  onComplete?: (test: TestEligibilite) => void | Promise<void>;
};

export function TesterMonEligibilite({ connecte, onComplete }: Props) {
  const manager = useInjection<TestEligibiliteManagerInterface>(
    TestEligibiliteManagerInterface.$,
  );
  // Reprend le test là où il en était
  const [etapeEnregistree] = useState(() => manager.get()?.etape);
  const [ecran, setEcran] = useState<Ecran>(
    etapeEnregistree === "RESULTAT" ? "resultat" : "test",
  );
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
    setEcran("resultat");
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
      titre: "Date de la décision de justice",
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
          isLastStep
        />
      ),
    },
  };
  const parcours = useParcours<NomEtape>(
    definitions,
    etapeEnregistree as NomEtape | undefined,
  );

  const recommencer = () => {
    effacerReponses();
    parcours.setEtape("ETAT_PROCEDURE");
    setEcran("test");
  };

  // Mémorise l'endroit où reprendre le test
  useEffect(() => {
    const position = ecran === "resultat" ? "RESULTAT" : parcours.etape;
    if (manager.get()?.etape !== position) {
      manager.modifier({ etape: position });
    }
  }, [ecran, parcours.etape]);

  // Ramène le scroll en haut de la page à chaque changement d'écran ou d'étape
  useEffect(() => {
    debut.current?.scrollIntoView({ behavior: "instant" });
  }, [ecran, parcours.etape]);

  return (
    <div ref={debut} className="fr-container fr-my-3w">
      <Breadcrumb
        currentPageLabel={
          ecran === "resultat"
            ? "Résultat du test d'éligibilité"
            : "Test d'éligibilité"
        }
        homeLinkProps={{ href: "/" }}
        segments={[]}
      />

      {ecran === "test" && (
        <>
          <h1>Test d'éligibilité</h1>

          {parcours.estPremiere && (
            <p className="fr-mb-3w">
              Ce test vous permet de vérifier si votre situation est susceptible
              de relever d’un délai déraisonnable de procédure et de faire
              l’objet d’une demande de réparation. Répondez aux questions
              suivantes pour poursuivre votre démarche.
            </p>
          )}

          <Parcours parcours={parcours} />
        </>
      )}

      {ecran === "resultat" && (
        <Resultat connecte={connecte} onRecommencer={recommencer} />
      )}
    </div>
  );
}

type EtatProcedureProps = {
  onSuivant: () => void;
  onAnnuler: () => void;
  onRetour: () => void;
};

function EtatProcedure({ onSuivant, onAnnuler, onRetour }: EtatProcedureProps) {
  const manager = useInjection<TestEligibiliteManagerInterface>(
    TestEligibiliteManagerInterface.$,
  );
  const [procedureTerminee, setProcedureTerminee] = useState<
    boolean | undefined
  >(() => manager.get()?.procedureTerminee);
  const [soumis, setSoumis] = useState(false);

  const nonEligible = soumis && procedureTerminee === false;

  const repondre = (valeur: boolean) => {
    setProcedureTerminee(valeur);
    manager.modifier({ procedureTerminee: valeur });
  };

  return (
    <>
      {nonEligible ? (
        <>
          <Alert
            className="fr-mb-3w"
            severity="error"
            title="Vous n’êtes pas éligible à déposer un dossier."
            description={
              <>
                <p>
                  La procédure concernée par votre demande est toujours en
                  cours.
                </p>
                <p>
                  Une demande de réparation au titre d’un délai déraisonnable de
                  procédure ne peut être déposée qu’après que la juridiction
                  concernée a rendu sa décision.
                </p>
              </>
            }
          />
          <BlockedNavButtons onRetour={onRetour} />
        </>
      ) : (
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
          <RadioButtons
            legend="La juridiction concernée a-t-elle rendu sa décision ?"
            hintText="Vous ne pouvez poursuivre ce test que si la juridiction dont vous souhaitez contester la durée de traitement a rendu sa décision. "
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
          <NavButtons
            onAnnuler={onAnnuler}
            peutContinuer={procedureTerminee !== undefined}
          />
        </form>
      )}
    </>
  );
}


type ResultatProps = {
  connecte: boolean;
  onRecommencer: () => void;
};

function Resultat({ connecte, onRecommencer }: ResultatProps) {
  const manager = useInjection<TestEligibiliteManagerInterface>(
    TestEligibiliteManagerInterface.$,
  );
  const criteres = criteresDe(manager.get());
  const eligible = criteres.length > 0 && criteres.every((c) => c.rempli);

  return (
    <>
      <div
        className="fr-stepper fr-mb-2w"
        style={
          {
            "--background-active-blue-france": "var(--background-flat-success)",
          } as React.CSSProperties
        }
      >
        <div
          className="fr-stepper__steps"
          data-fr-current-step={TOTAL_STEPS}
          data-fr-steps={TOTAL_STEPS}
        />
      </div>

      <h1>Résultat du test d'éligibilité</h1>

      <div
        className="fr-mb-3w"
        style={{
          border: "1px solid var(--border-default-grey)",
          borderRadius: "4px",
          overflow: "hidden",
        }}
      >
        {criteres.map(({ label, rempli, detail }, index) => (
          <div
            key={label}
            style={{
              display: "flex",
              alignItems: "flex-start",
              gap: "0.75rem",
              padding: "0.75rem 1rem",
              borderTop:
                index > 0 ? "1px solid var(--border-default-grey)" : undefined,
              backgroundColor: "var(--background-default-grey)",
            }}
          >
            <span
              className={
                rempli
                  ? "fr-icon-checkbox-circle-fill fr-text-default--success"
                  : "fr-icon-close-circle-fill fr-text-default--error"
              }
              aria-hidden="true"
              style={{ flexShrink: 0, marginTop: "2px" }}
            />
            <div>
              <strong style={{ color: "var(--text-default-grey)" }}>
                {label}
              </strong>
              <br />
              <span
                className={`fr-text--sm ${rempli ? "fr-text-default--success" : "fr-text-default--error"}`}
              >
                {detail}
              </span>
            </div>
          </div>
        ))}
      </div>

      {criteres.length > 0 && (
        <Alert
          className="fr-mb-3w"
          severity={eligible ? "success" : "error"}
          title={
            eligible
              ? "Vous pouvez déposer votre dossier"
              : "Demande non éligible en l'état"
          }
          description={
            eligible
              ? undefined
              : "Un ou plusieurs critères ne sont pas remplis. Consultez le détail ci-dessus."
          }
        />
      )}

      <ButtonsGroup
        inlineLayoutWhen="always"
        buttons={[
          {
            priority: "tertiary no outline",
            iconId: "fr-icon-arrow-left-line",
            iconPosition: "left",
            nativeButtonProps: { type: "button" },
            onClick: onRecommencer,
            children: "Recommencer le test",
          },
          // Le dépôt de dossier n'est pas proposé à un visiteur non connecté
          ...(connecte
            ? [
                {
                  nativeButtonProps: {
                    type: "button" as const,
                    disabled: true,
                  },
                  children: "Déposer un dossier",
                },
              ]
            : []),
        ]}
      />
    </>
  );
}
