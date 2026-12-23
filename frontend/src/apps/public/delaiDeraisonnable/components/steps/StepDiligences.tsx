import { TestEligibiliteDelaiDeraisonnableManagerInterface } from "@/apps/public/delaiDeraisonnable/services/TestEligibiliteDelaiDeraisonnableManager";
import { Alert } from "@codegouvfr/react-dsfr/Alert";
import { FormRadioButtons } from "@common/composants/dsfr/champs/form/FormRadioButtons.tsx";
import { useForm } from "@tanstack/react-form";
import { useInjection } from "inversify-react";
import React from "react";
import { SchemaEtapeDiligences } from "../formulaires/eligibilite.schemas";
import type { StepProps } from "../types";
import { BlockedNavButtons } from "./BlockedNavButtons";
import { CadreEtape } from "./CadreEtape";
import { ConditionalButtonsGroup } from "./ConditionalButtonsGroup";

const URL_CREATION_COMPTE = "/delai-deraisonnable/creation-de-compte";
const LIBELLE_CREATION_COMPTE = "Créer un compte pour déposer un dossier";

export function StepDiligences({
  onPrecedent,
  onSuivant,
  onAnnuler,
  onRetour,
  connecte = false,
  test,
}: StepProps) {
  const manager =
    useInjection<TestEligibiliteDelaiDeraisonnableManagerInterface>(
      TestEligibiliteDelaiDeraisonnableManagerInterface.$,
    );

  const formulaire = useForm({
    validators: { onSubmit: SchemaEtapeDiligences },
    defaultValues: { preuvesDiligences: test?.preuvesDiligences } as {
      preuvesDiligences?: boolean;
    },
    onSubmit: async ({ formApi }) => {
      if (formApi.state.isValid) {
        await onSuivant();
      }
    },
  });

  return (
    <form
      onSubmit={async (e) => {
        e.preventDefault();
        e.stopPropagation();
        await formulaire.handleSubmit();
      }}
    >
      <CadreEtape titre="Diligences accomplies">
        <p className="fr-text--sm fr-text-default--info">
          <span
            className="fr-icon-information-line fr-icon--sm"
            aria-hidden="true"
          />{" "}
          L’appréciation du caractère raisonnable de la durée d’une procédure
          judiciaire tient compte du comportement des parties.
        </p>
        <p className="fr-text--sm fr-text-mention--grey fr-ml-1w">
          Exemples :
          <br />
          Relances auprès du greffe, demandes d’information sur l’avancement de
          la procédure, demandes de fixation d’audience, courriers adressés à la
          juridiction ou tout autre échange relatif au traitement de l’affaire.
        </p>
        <formulaire.Field
          name="preuvesDiligences"
          listeners={{
            onChange: ({ value }) =>
              manager.modifier({ preuvesDiligences: value }),
          }}
          children={(field) => (
            <FormRadioButtons
              legend="Disposez-vous de justificatifs des démarches que vous avez effectuées auprès de la juridiction ?"
              options={[
                {
                  label: "Oui, j’ai des preuves de mes démarches",
                  nativeInputProps: {
                    value: "oui",
                    checked: field.state.value === true,
                    onChange: () => field.handleChange(true),
                  },
                },
                {
                  label: "Non, je n’ai pas de traces écrites",
                  nativeInputProps: {
                    value: "non",
                    checked: field.state.value === false,
                    onChange: () => field.handleChange(false),
                  },
                },
              ]}
            />
          )}
        />
        <formulaire.Subscribe
          selector={(state) => state.values.preuvesDiligences}
          children={(preuvesDiligences) =>
            preuvesDiligences === false && (
              <Alert
                severity="error"
                title="Demande non éligible"
                description={
                  <>
                    <p>
                      Pour déposer votre dossier, vous devez fournir des
                      documents écrits délivrés par votre juridiction.
                    </p>
                    <p>
                      Ces documents retracent le déroulement de votre procédure.
                    </p>
                  </>
                }
              />
            )
          }
        />
      </CadreEtape>
      <formulaire.Subscribe
        selector={(state) => state.values.preuvesDiligences}
        children={(preuvesDiligences) =>
          preuvesDiligences === false && onRetour ? (
            <BlockedNavButtons onRetour={onRetour} onPrecedent={onPrecedent} />
          ) : (
            <ConditionalButtonsGroup
              className="fr-mt-3w"
              inlineLayoutWhen="always"
              alignment="right"
              buttons={[
                {
                  button: {
                    priority: "tertiary no outline",
                    nativeButtonProps: { type: "button" },
                    onClick: onAnnuler,
                    children: "Annuler",
                  },
                  condition: !!onAnnuler,
                },
                {
                  button: {
                    priority: "secondary",
                    iconId: "fr-icon-arrow-left-line",
                    iconPosition: "left",
                    nativeButtonProps: { type: "button" },
                    onClick: onPrecedent,
                    children: "Étape précédente",
                  },
                  condition: true,
                },
                connecte
                  ? {
                      iconId: "fr-icon-check-line",
                      iconPosition: "right",
                      // Le dépôt de dossier n'est pas encore disponible
                      nativeButtonProps: { type: "button", disabled: true },
                      children: "Continuer vers le dépôt de dossier",
                    }
                  : preuvesDiligences === true
                    ? {
                        linkProps: { href: URL_CREATION_COMPTE },
                        children: LIBELLE_CREATION_COMPTE,
                      }
                    : {
                        nativeButtonProps: { type: "button", disabled: true },
                        children: LIBELLE_CREATION_COMPTE,
                      },
              ]}
            />
          )
        }
      />
    </form>
  );
}
