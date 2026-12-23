import { criterePrescription } from "@/apps/public/delaiDeraisonnable/services/eligibiliteDelaiDeraisonnableStore";
import {
  calculerDateFin,
  calculerPrescription,
} from "@/apps/public/delaiDeraisonnable/services/prescription";
import { TestEligibiliteDelaiDeraisonnableManagerInterface } from "@/apps/public/delaiDeraisonnable/services/TestEligibiliteDelaiDeraisonnableManager";
import { dateChiffre, dateSimple } from "@/common/services/date";
import { Accordion } from "@codegouvfr/react-dsfr/Accordion";
import { Alert } from "@codegouvfr/react-dsfr/Alert";
import { CheckInput } from "@common/composants/dsfr/champs/check/CheckInput.tsx";
import { useForm, useStore } from "@tanstack/react-form";
import { useInjection } from "inversify-react";
import React, { useMemo } from "react";
import { SchemaEtapeDateDecision } from "../formulaires/eligibilite.schemas";
import type { StepProps } from "../types";
import { BlockedNavButtons } from "./BlockedNavButtons";
import { CadreEtape } from "./CadreEtape";
import { NavButtons } from "./NavButtons";

export function StepDateDecision({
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
    validators: { onSubmit: SchemaEtapeDateDecision },
    defaultValues: { dateDecision: test?.dateDecision },
    onSubmit: async ({ value, formApi }) => {
      if (formApi.state.isValid) {
        if (!criterePrescription(value.dateDecision as Date).rempli) return;
        onSuivant();
      }
    },
  });

  const dateDecision = useStore(
    formulaire.store,
    (state) => state.values.dateDecision,
  );

  const datePrescription = useMemo(
    () => (dateDecision ? calculerPrescription(dateDecision) : undefined),
    [dateDecision],
  );

  const estRecevable = useMemo<boolean | undefined>(
    () => (datePrescription ? new Date() < datePrescription : undefined),
    [datePrescription],
  );

  const dateExemple = useMemo(
    () => dateDecision ?? new Date(new Date().getFullYear() - 3, 2, 15),
    [dateDecision],
  );
  const datePrescriptionExemple = calculerPrescription(dateExemple) as Date;
  const dateFinExemple = calculerDateFin(datePrescriptionExemple) as Date;

  return (
    <form
      onSubmit={async (e) => {
        e.preventDefault();
        e.stopPropagation();
        await formulaire.handleSubmit();
      }}
    >
      <CadreEtape titre="Date de la décision">
        <div className="fr-grid-row">
          <div className="fr-col-12 fr-col-lg-3">
            <formulaire.Field
              name="dateDecision"
              listeners={{
                onChange: ({ value }) =>
                  manager.modifier({ dateDecision: value as unknown as Date }),
              }}
              children={(field) => (
                <CheckInput
                  label="Date de la décision"
                  hintText="Indiquez la date de la décision rendue par la juridiction concernée par votre demande."
                  validation={false}
                  nativeInputProps={{
                    type: "date",
                    defaultValue: dateChiffre(field.state.value),
                    onChange: (e) => {
                      const date = new Date(e.target.value);

                      if (!isNaN(date.getTime())) {
                        field.setValue(date);
                      }
                    },
                  }}
                />
              )}
            />
          </div>
        </div>

        <p className="fr-text--sm fr-text-default--info fr-mt-2w">
          <span
            className="fr-icon-information-line fr-icon--sm"
            aria-hidden="true"
          />{" "}
          La prescription est quadriennale : vous disposez de 4 ans à compter du
          1er janvier de l’année suivant celle de la décision pour faire votre
          demande d’indemnisation.
        </p>

        <Accordion
          label="Référence juridique et exemple"
          className="fr-mt-2w fr-mb-2w"
          defaultExpanded
        >
          <div className="fr-callout">
            <p className="fr-text--sm">
              Référence juridique : Art. 1er, loi n°68-1250 du 31/12/1968 — Civ.
              1re, 15/06/2017, n°16-18.769
            </p>
            <p className="fr-text--sm fr-mb-0">
              Exemple : Décision rendue le {dateSimple(dateExemple)} → délai du
              1er janvier {dateExemple.getFullYear() + 1} au 31 décembre{" "}
              {dateFinExemple.getFullYear()}. Au 1er janvier{" "}
              {datePrescriptionExemple.getFullYear()}, votre demande
              d’indemnisation n’est plus recevable.
            </p>
          </div>
        </Accordion>

        <formulaire.Subscribe
          selector={(state) => ({
            dateDecision: state.values.dateDecision,
            showError: state.submissionAttempts > 0,
          })}
          children={({ dateDecision, showError }) => {
            if (showError && !dateDecision) {
              return (
                <Alert
                  severity="error"
                  title="Veuillez indiquer la date de la décision"
                />
              );
            }
            if (dateDecision && !estRecevable) {
              return (
                <Alert
                  severity="error"
                  title="Votre demande n’est pas recevable"
                  description={`La prescription est acquise depuis le ${dateSimple(datePrescription as Date)}.`}
                />
              );
            }
            return null;
          }}
        />
      </CadreEtape>

      {dateDecision && !estRecevable && onRetour ? (
        <BlockedNavButtons onRetour={onRetour} onPrecedent={onPrecedent} />
      ) : (
        <NavButtons
          onPrecedent={onPrecedent}
          onAnnuler={onAnnuler}
          peutContinuer={estRecevable}
        />
      )}
    </form>
  );
}
