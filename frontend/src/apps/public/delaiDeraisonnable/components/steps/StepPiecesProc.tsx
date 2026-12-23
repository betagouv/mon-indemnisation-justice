import React from "react";
import { useForm, useStore } from "@tanstack/react-form";
import { Alert } from "@codegouvfr/react-dsfr/Alert";
import Checkbox from "@codegouvfr/react-dsfr/Checkbox";
import { PieceProcedure } from "../types";
import { SchemaEtapePiecesProc } from "../formulaires/eligibilite.schemas";
import type { StepProps } from "../types";
import { NavButtons } from "./NavButtons";
import { BlockedNavButtons } from "./BlockedNavButtons";
import { CadreEtape } from "./CadreEtape";
import { useInjection } from "inversify-react";
import { TestEligibiliteDelaiDeraisonnableManagerInterface } from "@/apps/public/delaiDeraisonnable/services/TestEligibiliteDelaiDeraisonnableManager";

const PIECES_LABELS: Record<PieceProcedure, string> = {
  [PieceProcedure.ActeIntroductif]:
    "Acte introductif de la procédure (requête, assignation, citation, déclaration d'appel, etc.)",
  [PieceProcedure.Ecritures]: "Conclusions, mémoires ou autres écritures",
  [PieceProcedure.Convocations]:
    "Convocations, avis d'audience ou notifications",
  [PieceProcedure.Echanges]:
    "Courriers ou échanges avec la juridiction ou le greffe",
  [PieceProcedure.DocumentsProcedure]:
    "Documents relatifs au déroulement de la procédure (renvois, calendrier de procédure, mise en état, etc.)",
  [PieceProcedure.Aucune]: "Je ne dispose d'aucun de ces documents",
};

const PIECES_DISPONIBLES = [
  PieceProcedure.ActeIntroductif,
  PieceProcedure.Ecritures,
  PieceProcedure.Convocations,
  PieceProcedure.Echanges,
  PieceProcedure.DocumentsProcedure,
];

export function StepPiecesProc({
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
    validators: { onSubmit: SchemaEtapePiecesProc },
    defaultValues: { piecesProc: test?.piecesProc ?? ([] as PieceProcedure[]) },
    onSubmit: async ({ formApi }) => {
      if (formApi.state.isValid) {
        onSuivant();
      }
    },
  });

  const piecesProc = useStore(
    formulaire.store,
    (state) => state.values.piecesProc,
  );
  const aucuneSelectionnee = piecesProc.includes(PieceProcedure.Aucune);

  return (
    <form
      onSubmit={async (e) => {
        e.preventDefault();
        e.stopPropagation();
        await formulaire.handleSubmit();
      }}
    >
      <CadreEtape titre="Pièces de la procédure">
        <formulaire.Field
          name="piecesProc"
          listeners={{
            onChange: ({ value }) => manager.modifier({ piecesProc: value }),
          }}
          children={(field) => {
            const toggle = (piece: PieceProcedure) => {
              if (piece === PieceProcedure.Aucune) {
                field.handleChange(
                  field.state.value.includes(PieceProcedure.Aucune)
                    ? []
                    : [PieceProcedure.Aucune],
                );
              } else {
                const sansCettePiece = field.state.value.filter(
                  (p) => p !== piece && p !== PieceProcedure.Aucune,
                );
                field.handleChange(
                  field.state.value.includes(piece)
                    ? sansCettePiece
                    : [...sansCettePiece, piece],
                );
              }
            };

            return (
              <Checkbox
                legend="De quelles pièces de la procédure disposez-vous ?"
                hintText="Ces documents permettent de déterminer le délai déraisonnable de procédure."
                options={[...PIECES_DISPONIBLES, PieceProcedure.Aucune].map(
                  (piece) => ({
                    label: PIECES_LABELS[piece],
                    nativeInputProps: {
                      checked: field.state.value.includes(piece),
                      onChange: () => toggle(piece),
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
            title="Vous n'êtes pas éligible à l'indemnisation"
            description="L'examen de la demande d'indemnisation nécessite la communication de documents permettant de retracer le déroulement de la procédure concernée."
          />
        )}
      </CadreEtape>
      {aucuneSelectionnee && onRetour ? (
        <BlockedNavButtons onRetour={onRetour} onPrecedent={onPrecedent} />
      ) : (
        <NavButtons
          onPrecedent={onPrecedent}
          onAnnuler={onAnnuler}
          suivantDesactive={piecesProc.length === 0}
        />
      )}
    </form>
  );
}
