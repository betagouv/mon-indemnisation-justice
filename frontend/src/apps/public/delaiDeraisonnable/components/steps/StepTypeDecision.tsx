import React from "react";
import { useForm, useStore } from "@tanstack/react-form";
import { Alert } from "@codegouvfr/react-dsfr/Alert";
import Checkbox from "@codegouvfr/react-dsfr/Checkbox";
import { TypeDecision } from "../types";
import { SchemaEtapeTypeDecision } from "../formulaires/eligibilite.schemas";
import type { StepProps } from "../types";
import { NavButtons } from "./NavButtons";
import { BlockedNavButtons } from "./BlockedNavButtons";
import { CadreEtape } from "./CadreEtape";
import { useInjection } from "inversify-react";
import { TestEligibiliteDelaiDeraisonnableManagerInterface } from "@/apps/public/delaiDeraisonnable/services/TestEligibiliteDelaiDeraisonnableManager";

const TYPE_DECISION_LABELS: Record<TypeDecision, string> = {
  [TypeDecision.JugementPremiereInstance]: "Décision de première instance",
  [TypeDecision.ArretCourAppel]: "Décision de la Cour d'Appel",
  [TypeDecision.ArretCourCassation]: "Décision de la Cour de Cassation",
  [TypeDecision.Aucune]: "Je ne dispose pas de décision",
};

const DECISIONS_DISPONIBLES = [
  TypeDecision.JugementPremiereInstance,
  TypeDecision.ArretCourAppel,
  TypeDecision.ArretCourCassation,
];

export function StepTypeDecision({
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
    validators: { onSubmit: SchemaEtapeTypeDecision },
    defaultValues: {
      typeDecision: test?.typeDecision ?? ([] as TypeDecision[]),
    },
    onSubmit: async ({ formApi }) => {
      if (formApi.state.isValid) {
        onSuivant();
      }
    },
  });

  const typeDecision = useStore(
    formulaire.store,
    (state) => state.values.typeDecision,
  );
  const aucuneSelectionnee = typeDecision.includes(TypeDecision.Aucune);

  return (
    <form
      onSubmit={async (e) => {
        e.preventDefault();
        e.stopPropagation();
        await formulaire.handleSubmit();
      }}
    >
      <CadreEtape titre="Décisions de justice">
        <formulaire.Field
          name="typeDecision"
          listeners={{
            onChange: ({ value }) => manager.modifier({ typeDecision: value }),
          }}
          children={(field) => {
            const toggle = (decision: TypeDecision) => {
              if (decision === TypeDecision.Aucune) {
                field.handleChange(
                  field.state.value.includes(TypeDecision.Aucune)
                    ? []
                    : [TypeDecision.Aucune],
                );
              } else {
                const sansCetteDecision = field.state.value.filter(
                  (d) => d !== decision && d !== TypeDecision.Aucune,
                );
                field.handleChange(
                  field.state.value.includes(decision)
                    ? sansCetteDecision
                    : [...sansCetteDecision, decision],
                );
              }
            };

            return (
              <Checkbox
                legend="De quelles décisions de justice disposez-vous ?"
                hintText="Pour déterminer le délai déraisonnable de procédure, l'ensemble des décisions rendues par les juridictions est nécessaire."
                options={[...DECISIONS_DISPONIBLES, TypeDecision.Aucune].map(
                  (decision) => ({
                    label: TYPE_DECISION_LABELS[decision],
                    nativeInputProps: {
                      checked: field.state.value.includes(decision),
                      onChange: () => toggle(decision),
                    },
                  }),
                )}
              />
            );
          }}
        />
        {aucuneSelectionnee && (
          <Alert
            severity="error"
            title="Une décision de justice est requise"
            description="Avant de commencer votre demande d'indemnisation, il est indispensable de vous munir d'une copie de la décision de justice concernée par le délai déraisonnable de procédure."
          />
        )}
      </CadreEtape>
      {aucuneSelectionnee && onRetour ? (
        <BlockedNavButtons onRetour={onRetour} onPrecedent={onPrecedent} />
      ) : (
        <NavButtons
          onPrecedent={onPrecedent}
          onAnnuler={onAnnuler}
          suivantDesactive={typeDecision.length === 0}
        />
      )}
    </form>
  );
}
