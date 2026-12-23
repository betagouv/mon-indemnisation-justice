import { TestEligibiliteDelaiDeraisonnableManagerInterface } from "@/apps/public/delaiDeraisonnable/services/TestEligibiliteDelaiDeraisonnableManager";
import { Alert } from "@codegouvfr/react-dsfr/Alert";
import { FormRadioButtons } from "@common/composants/dsfr/champs/form/FormRadioButtons.tsx";
import { useForm } from "@tanstack/react-form";
import { useInjection } from "inversify-react";
import React from "react";
import { SchemaEtapeActionContentieuse } from "../formulaires/eligibilite.schemas";
import type { StepProps } from "../types";
import { ActionContentieuse } from "../types";
import { BlockedNavButtons } from "./BlockedNavButtons";
import { CadreEtape } from "./CadreEtape";
import { NavButtons } from "./NavButtons";

export function StepActionContentieuse({
  onPrecedent,
  onSuivant,
  onAnnuler,
  onRetour,
  test,
}: StepProps) {
  const manager =
    useInjection<TestEligibiliteDelaiDeraisonnableManagerInterface>(
      TestEligibiliteDelaiDeraisonnableManagerInterface.$,
    );

  const formulaire = useForm({
    validators: { onSubmit: SchemaEtapeActionContentieuse },
    defaultValues: { actionContentieuse: test?.actionContentieuse } as {
      actionContentieuse?: ActionContentieuse;
    },
    onSubmit: async ({ formApi }) => {
      if (formApi.state.isValid) {
        onSuivant();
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
      <CadreEtape titre="État de la procédure">
        <formulaire.Field
          name="actionContentieuse"
          listeners={{
            onChange: ({ value }) =>
              manager.modifier({ actionContentieuse: value }),
          }}
          children={(field) => (
            <FormRadioButtons
              legend="Avez-vous engagé une action en justice contre l’Agent Judiciaire de l’État pour le délai déraisonnable de procédure ?"
              hintText="Une action en justice rend votre demande amiable d’indemnisation irrecevable."
              options={[
                {
                  label: "Non, aucune action en justice",
                  nativeInputProps: {
                    value: ActionContentieuse.Non,
                    checked: field.state.value === ActionContentieuse.Non,
                    onChange: () => field.handleChange(ActionContentieuse.Non),
                  },
                },
                {
                  label: "Oui, j’ai engagé une action en justice",
                  nativeInputProps: {
                    value: ActionContentieuse.Oui,
                    checked: field.state.value === ActionContentieuse.Oui,
                    onChange: () => field.handleChange(ActionContentieuse.Oui),
                  },
                },
              ]}
            />
          )}
        />
        <formulaire.Subscribe
          selector={(state) => state.values.actionContentieuse}
          children={(actionContentieuse) =>
            actionContentieuse === ActionContentieuse.Oui && (
              <Alert
                severity="error"
                title="Vous n’êtes pas éligible à l’indemnisation"
                description="Une action en justice rend la démarche amiable irrecevable."
              />
            )
          }
        />
      </CadreEtape>
      <formulaire.Subscribe
        selector={(state) => state.values.actionContentieuse}
        children={(actionContentieuse) =>
          actionContentieuse === ActionContentieuse.Oui && onRetour ? (
            <BlockedNavButtons onRetour={onRetour} onPrecedent={onPrecedent} />
          ) : (
            <NavButtons
              onPrecedent={onPrecedent}
              onAnnuler={onAnnuler}
              suivantDesactive={!actionContentieuse}
            />
          )
        }
      />
    </form>
  );
}
