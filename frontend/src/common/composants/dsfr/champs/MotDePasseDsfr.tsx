import { PasswordInput } from "@codegouvfr/react-dsfr/blocks/PasswordInput";
import React from "react";
import {
  type MotDePasseInputProps,
  severiteRegle,
} from "./MotDePasseInput.tsx";

/**
 * Messages affichés sous le champ : les règles (réévaluées à chaque saisie), puis l'éventuelle erreur propre au champ.
 */
export const messagesMotDePasse = (
  valeur: string,
  regles: MotDePasseInputProps["regles"] = [],
  erreur?: MotDePasseInputProps["erreur"],
) => [
  ...regles.map((regle) => ({
    severity: severiteRegle(regle, valeur),
    message: regle.label,
  })),
  ...(erreur ? [{ severity: "error" as const, message: erreur }] : []),
];

/**
 * Champ de saisie de mot de passe fondé sur le `PasswordInput` du DSFR (case à cocher « Afficher »).
 *
 * Accepte les mêmes props que `MotDePasseInput`, dont il peut être le remplaçant direct.
 */
export const MotDePasseDsfr = ({
  label,
  hintText,
  id,
  className,
  regles = [],
  messagesHint,
  erreur,
  nativeInputProps = {},
}: MotDePasseInputProps) => (
  <PasswordInput
    label={label}
    hintText={hintText}
    id={id}
    className={className}
    // Sans règle, aucune introduction n'a de sens devant la seule erreur du champ
    messagesHint={regles.length > 0 ? messagesHint : ""}
    messages={messagesMotDePasse(
      String(nativeInputProps.value ?? ""),
      regles,
      erreur,
    )}
    nativeInputProps={nativeInputProps}
  />
);
