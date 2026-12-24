import {
  MotDePasseInput,
  type MotDePasseInputProps,
  type RegleMotDePasse,
} from "@common/composants/dsfr/champs/MotDePasseInput.tsx";
import { Alert } from "@codegouvfr/react-dsfr/Alert";
import { Button } from "@codegouvfr/react-dsfr/Button";
import { Checkbox } from "@codegouvfr/react-dsfr/Checkbox";
import { Input } from "@codegouvfr/react-dsfr/Input";
import React, { type ComponentType } from "react";

export type { RegleMotDePasse };

// Règles par défaut (parcours dysfonctionnement). Le parcours bris-de-porte garde volontairement sa
// propre règle historique (8 caractères minimum, sans caractère spécial) en la passant explicitement
// via la prop `regles`, pour ne rien changer à son comportement de production.
export const REGLES_MOT_DE_PASSE_DEFAUT: RegleMotDePasse[] = [
  { label: "12 caractères minimum", test: (m) => m.length >= 12 },
  { label: "1 caractère spécial minimum", test: (m) => /[^a-zA-Z0-9]/.test(m) },
  { label: "1 chiffre minimum", test: (m) => /\d/.test(m) },
];

export function motDePasseValide(
  motDePasse: string,
  regles: RegleMotDePasse[] = REGLES_MOT_DE_PASSE_DEFAUT,
): string | undefined {
  const regleEnDefaut = regles.find((regle) => !regle.test(motDePasse));

  return regleEnDefaut
    ? `Le mot de passe doit contenir au moins ${regleEnDefaut.label}`
    : undefined;
}

type CreationDeCompteProps = {
  identifiant?: string; // si fourni : affiché en lecture seule (cas d'une invitation, identité déjà connue)
  motDePasse: string;
  confirmation: string;
  cguOk: boolean;
  cguUrl: string;
  onMotDePasseChange: (valeur: string) => void;
  onConfirmationChange: (valeur: string) => void;
  onCguOkChange: (valeur: boolean) => void;
  erreur?: string;
  libelleSubmit?: string;
  enCours?: boolean;
  regles?: RegleMotDePasse[];
  /** Champ de mot de passe à utiliser (`MotDePasseInput` par défaut) */
  champMotDePasse?: ComponentType<MotDePasseInputProps>;
};

export function CreationDeCompte({
  identifiant,
  motDePasse,
  confirmation,
  cguOk,
  cguUrl,
  onMotDePasseChange,
  onConfirmationChange,
  onCguOkChange,
  erreur,
  libelleSubmit = "Créer mon compte",
  enCours = false,
  regles = REGLES_MOT_DE_PASSE_DEFAUT,
  champMotDePasse: ChampMotDePasse = MotDePasseInput,
}: CreationDeCompteProps) {
  return (
    <>
      {erreur && (
        <Alert
          severity="error"
          small
          description={erreur}
          className="fr-mb-2w"
        />
      )}

      {identifiant && (
        <Input
          label="Identifiant"
          disabled
          nativeInputProps={{
            id: "creation-de-compte-identifiant",
            type: "text",
            value: identifiant,
            readOnly: true,
          }}
        />
      )}

      <ChampMotDePasse
        label="Mot de passe"
        regles={regles}
        nativeInputProps={{
          id: "creation-de-compte-mot-de-passe",
          name: "motDePasse",
          autoComplete: "new-password",
          value: motDePasse,
          onChange: (e) => onMotDePasseChange(e.target.value),
        }}
      />

      <ChampMotDePasse
        label="Confirmation du mot de passe"
        // Signalée dès la saisie, mais seulement une fois la confirmation commencée
        erreur={
          confirmation !== "" && confirmation !== motDePasse
            ? "Les deux mots de passe doivent être identiques"
            : undefined
        }
        nativeInputProps={{
          id: "creation-de-compte-confirmation",
          name: "confirmation",
          autoComplete: "new-password",
          value: confirmation,
          onChange: (e) => onConfirmationChange(e.target.value),
        }}
      />

      <Checkbox
        id="creation-de-compte-cgu"
        className="fr-my-2w"
        options={[
          {
            label: (
              <>
                J'atteste avoir pris connaissances des&nbsp;
                <a
                  className="fr-link"
                  href={cguUrl}
                  target="_blank"
                  rel="noreferrer"
                >
                  Conditions générales d'utilisation
                </a>
              </>
            ),
            nativeInputProps: {
              // Pas d'`id` ici : il écraserait celui auquel le libellé est associé (dérivé de l'`id` du groupe)
              name: "cguOk",
              checked: cguOk,
              onChange: (e) => onCguOkChange(e.target.checked),
            },
          },
        ]}
      />

      <Button
        type="submit"
        disabled={enCours}
        style={{ width: "100%", justifyContent: "center" }}
      >
        {enCours ? "Création en cours" : libelleSubmit}
      </Button>
    </>
  );
}
