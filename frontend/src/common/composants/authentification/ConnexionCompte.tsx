import { MotDePasseInput } from "@common/composants/dsfr/champs/MotDePasseInput.tsx";
import { Alert } from "@codegouvfr/react-dsfr/Alert";
import { Button } from "@codegouvfr/react-dsfr/Button";
import { Input } from "@codegouvfr/react-dsfr/Input";
import React from "react";

type ConnexionCompteProps = {
  /** Identifiant imposé (ex : courriel d'une invitation), affiché en lecture seule mais soumis avec le formulaire */
  identifiant: string;
  motDePasse: string;
  onMotDePasseChange: (valeur: string) => void;
  erreur?: string;
  /** Lien vers la réinitialisation du mot de passe */
  urlMotDePasseOublie?: string;
  libelleSubmit?: string;
  enCours?: boolean;
};

/**
 * Pendant de `CreationDeCompte` pour un compte existant : les champs sont nommés selon les attentes de l'authentificateur
 * `form_login` de Symfony (`_username`, `_password`), le formulaire englobant restant à la charge de l'appelant.
 */
export function ConnexionCompte({
  identifiant,
  motDePasse,
  onMotDePasseChange,
  erreur,
  urlMotDePasseOublie,
  libelleSubmit = "Me connecter",
  enCours = false,
}: ConnexionCompteProps) {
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

      <Input
        label="Identifiant"
        nativeInputProps={{
          id: "connexion-compte-identifiant",
          name: "_username",
          type: "email",
          value: identifiant,
          // Lecture seule plutôt que désactivé : la valeur doit être soumise
          readOnly: true,
        }}
      />

      <MotDePasseInput
        label="Mot de passe"
        nativeInputProps={{
          id: "connexion-compte-mot-de-passe",
          name: "_password",
          autoComplete: "current-password",
          value: motDePasse,
          onChange: (e) => onMotDePasseChange(e.target.value),
        }}
      />

      {urlMotDePasseOublie && (
        <p>
          <a href={urlMotDePasseOublie} className="fr-link fr-text--sm">
            Mot de passe oublié ?
          </a>
        </p>
      )}

      <Button
        type="submit"
        disabled={enCours}
        style={{ width: "100%", justifyContent: "center" }}
      >
        {enCours ? "Connexion en cours" : libelleSubmit}
      </Button>
    </>
  );
}
