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
import {
  clearCriteres,
  critereProcedureTerminee,
  getCriteres,
  saveCritere,
} from "@/apps/public/services/eligibiliteStore";
import { TestEligibiliteManagerInterface } from "@/apps/public/services/TestEligibiliteManager";
import { Alert } from "@codegouvfr/react-dsfr/Alert";
import Breadcrumb from "@codegouvfr/react-dsfr/Breadcrumb";
import { Button } from "@codegouvfr/react-dsfr/Button";
import { ButtonsGroup } from "@codegouvfr/react-dsfr/ButtonsGroup";
import { CallOut } from "@codegouvfr/react-dsfr/CallOut";
import { RadioButtons } from "@codegouvfr/react-dsfr/RadioButtons";
import { Stepper } from "@codegouvfr/react-dsfr/Stepper";
import { useInjection } from "inversify-react";
import React, { useEffect, useRef, useState } from "react";

const LIBELLE_DEMARCHE = "Déclarer un délai déraisonnable de procédure";

type EtapeFormulaire = 1 | 2 | 3 | 4 | 5 | 6;
type Etape = "accueil" | EtapeFormulaire | "resultat";

/**
 * Description des étapes 2 à 6, qui ne diffèrent que par leur composant et leurs intitulés (l'étape 1 a sa propre
 * logique : une réponse négative bloque le test).
 */
const ETAPES: Record<
  Exclude<EtapeFormulaire, 1>,
  {
    Composant: React.ComponentType<StepProps>;
    titre: string;
    suivant?: string;
  }
> = {
  2: {
    Composant: StepDateDecision,
    titre: "Date de la décision de justice ",
    suivant: "État de la procédure",
  },
  3: {
    Composant: StepActionContentieuse,
    titre: "État de la procédure",
    suivant: "Décisions de justice",
  },
  4: {
    Composant: StepTypeDecision,
    titre: "Décisions de justice",
    suivant: "Pièces de procédure",
  },
  5: {
    Composant: StepPiecesProc,
    titre: "Pièces de procédure",
    suivant: "Diligences",
  },
  6: { Composant: StepDiligences, titre: "Diligences" },
};

type Props = {
  /** Un requérant est connecté : le test est alors aussi enregistré côté serveur. */
  connecte: boolean;
};

export function TesterMonEligibilite({ connecte }: Props) {
  const manager = useInjection<TestEligibiliteManagerInterface>(
    TestEligibiliteManagerInterface.$,
  );
  const [etape, setEtape] = useState<Etape>("accueil");
  const debut = useRef<HTMLDivElement>(null);

  // Ramène le scroll en haut de la page à chaque changement d'étape
  useEffect(() => {
    debut.current?.scrollIntoView({ behavior: "instant" });
  }, [etape]);

  const recommencer = () => {
    manager.effacer();
    clearCriteres();
    setEtape("accueil");
  };

  return (
    <div ref={debut} className="fr-container fr-my-3w">
      {etape === "accueil" ? (
        <Breadcrumb
          currentPageLabel={LIBELLE_DEMARCHE}
          homeLinkProps={{ href: "/" }}
          segments={[]}
        />
      ) : (
        <Breadcrumb
          currentPageLabel={
            etape === "resultat"
              ? "Résultat du test d'éligibilité"
              : "Test d'éligibilité"
          }
          homeLinkProps={{ href: "/" }}
          segments={[
            {
              label: LIBELLE_DEMARCHE,
              linkProps: {
                href: "#",
                onClick: (e: React.MouseEvent) => {
                  e.preventDefault();
                  setEtape("accueil");
                },
              },
            },
          ]}
        />
      )}

      {etape === "accueil" && <Accueil onCommencer={() => setEtape(1)} />}

      {etape === 1 && (
        <EtatProcedure
          onSuivant={() => setEtape(2)}
          onAnnuler={() => setEtape("accueil")}
          onRetour={recommencer}
        />
      )}

      {typeof etape === "number" && etape >= 2 && (
        <EtapeFormulaireGenerique
          numero={etape as Exclude<EtapeFormulaire, 1>}
          onPrecedent={() => setEtape((etape - 1) as EtapeFormulaire)}
          onSuivant={async () => {
            if (etape === 6) {
              // Un visiteur non connecté garde son test dans le navigateur : l'API exige un requérant connecté
              if (connecte) {
                await manager.soumettre();
              }
              setEtape("resultat");
            } else {
              setEtape((etape + 1) as EtapeFormulaire);
            }
          }}
          onAnnuler={() => setEtape("accueil")}
          onRetour={recommencer}
        />
      )}

      {etape === "resultat" && (
        <Resultat connecte={connecte} onRecommencer={recommencer} />
      )}
    </div>
  );
}

function Accueil({ onCommencer }: { onCommencer: () => void }) {
  return (
    <>
      <h1>{LIBELLE_DEMARCHE}</h1>

      <p className="fr-mb-3w">
        Ce service vous permet de déclarer une situation susceptible de
        constituer un déni de justice en raison d’un délai de traitement que
        vous estimez anormalement long dans le cadre d’une procédure judiciaire
        terminée, afin de solliciter l’examen de votre droit à réparation des
        préjudices qui pourraient en résulter.
      </p>
      <p>
        Ce dispositif ne permet ni de contester une décision de justice ni
        d’obtenir des informations sur l’état d’avancement d’une procédure en
        cours.{" "}
      </p>

      <CallOut
        iconId="fr-icon-information-line"
        title="Liste des documents demandés pour une déclaration de délai déraisonnable de procédure"
        bodyAs="div"
      >
        <p>
          Avant de commencer votre démarche, assurez-vous de disposer de
          l'ensemble des pièces nécessaires. Une préparation complète de votre
          dossier facilitera son traitement et vous permettra de mener votre
          déclaration dans de bonnes conditions.
        </p>

        <p>
          Documents et informations à fournir pour une déclaration d'un délai
          déraisonnable de procédure :
        </p>
        <ul>
          <li>Pièce d'identité en cours de validité</li>
          <li>
            Décision de justice ayant mis fin à la procédure (jugement, arrêt,
            ordonnance)
          </li>
          <li>
            Acte introductif d’instance (requête, assignation, déclaration
            d’appel, citation, plainte avec constitution de partie civile)
          </li>
          <li>
            Tout document permettant d’établir les principales étapes de la
            procédure (convocations, avis d’audience, notifications,
            significations, courriers de la juridiction)
          </li>
          <li>
            Justificatifs des démarches effectuées auprès de la juridiction ou
            du greffe (courriers, relances, accusés de réception, échanges
            électroniques)
          </li>
        </ul>
      </CallOut>

      <div className="fr-mt-3w fr-grid-row fr-grid-row--center">
        <Button size="large" onClick={onCommencer}>
          Tester mon éligibilité à l'indemnisation
        </Button>
      </div>
    </>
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

  return (
    <>
      <h1>Test d'éligibilité</h1>

      <p className="fr-mb-3w">
        Ce test vous permet de vérifier si votre situation est susceptible de
        relever d’un délai déraisonnable de procédure et de faire l’objet d’une
        demande de réparation. Répondez aux questions suivantes pour poursuivre
        votre démarche.
      </p>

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
        <>
          <Stepper
            currentStep={1}
            stepCount={TOTAL_STEPS}
            title="État de la procédure"
            nextTitle="Date de la décision"
          />

          <form
            onSubmit={(e) => {
              e.preventDefault();
              manager.get() ?? manager.creer();
              manager.modifier({ procedureTerminee: procedureTerminee! });
              if (procedureTerminee) {
                saveCritere("procedureTerminee", critereProcedureTerminee());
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
                    onChange: () => setProcedureTerminee(true),
                  },
                },
                {
                  label: "Non",
                  nativeInputProps: {
                    value: "non",
                    checked: procedureTerminee === false,
                    onChange: () => setProcedureTerminee(false),
                  },
                },
              ]}
            />
            <NavButtons
              onAnnuler={onAnnuler}
              peutContinuer={procedureTerminee !== undefined}
            />
          </form>
        </>
      )}
    </>
  );
}

type EtapeFormulaireGeneriqueProps = {
  numero: Exclude<EtapeFormulaire, 1>;
  onPrecedent: () => void;
  onSuivant: () => void | Promise<void>;
  onAnnuler: () => void;
  onRetour: () => void;
};

function EtapeFormulaireGenerique({
  numero,
  onPrecedent,
  onSuivant,
  onAnnuler,
  onRetour,
}: EtapeFormulaireGeneriqueProps) {
  const manager = useInjection<TestEligibiliteManagerInterface>(
    TestEligibiliteManagerInterface.$,
  );
  const { Composant, titre, suivant } = ETAPES[numero];
  const derniere = numero === TOTAL_STEPS;

  return (
    <>
      <h1>Test d'éligibilité</h1>
      <Stepper
        currentStep={numero}
        stepCount={TOTAL_STEPS}
        title={titre}
        nextTitle={suivant}
      />
      <Composant
        test={manager.get()}
        onPrecedent={onPrecedent}
        onSuivant={onSuivant}
        onAnnuler={onAnnuler}
        onRetour={derniere ? undefined : onRetour}
        isLastStep={derniere}
      />
    </>
  );
}

type ResultatProps = {
  connecte: boolean;
  onRecommencer: () => void;
};

function Resultat({ connecte, onRecommencer }: ResultatProps) {
  const criteres = getCriteres();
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
