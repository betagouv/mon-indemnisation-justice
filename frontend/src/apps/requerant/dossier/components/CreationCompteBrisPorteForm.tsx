import {
  CreationDeCompte,
  motDePasseValide,
  RegleMotDePasse,
} from "@common/composants/authentification/CreationDeCompte.tsx";
import { Button } from "@codegouvfr/react-dsfr/Button";
import React, { useState } from "react";

// Règle historique du parcours bris-de-porte (8 caractères minimum) — volontairement différente de
// la règle par défaut du composant partagé (12 caractères minimum). Elle doit rester alignée sur les
// contraintes du DTO `ActivationCompteBrisPorte` côté backend.
const reglesMotDePasseBrisPorte: RegleMotDePasse[] = [
  { label: "8 caractères", test: (m) => m.length >= 8 },
  { label: "1 chiffre", test: (m) => /\d/.test(m) },
  { label: "1 caractère spécial", test: (m) => /[^a-zA-Z0-9]/.test(m) },
];

/** Erreurs renvoyées par le serveur, par champ (`formulaire` pour celles qui portent sur le formulaire entier). */
export type ErreursActivationCompte = Partial<
  Record<"motDePasse" | "confirmation" | "formulaire", string>
>;

type CreationCompteBrisPorteFormProps = {
  token: string;
  identifiant: string;
  cguUrl: string;
  erreurs?: ErreursActivationCompte;
  /** Page de connexion depuis l'invitation, pour un requérant ayant déjà un compte */
  urlConnexion: string;
};

/**
 * Formulaire d'activation du compte d'un requérant invité suite à une déclaration des forces de l'ordre : seul un mot
 * de passe est à définir, l'identifiant étant le courriel de la déclaration.
 *
 * Il s'agit d'un formulaire HTML classique, soumis par le navigateur (rechargement de page) : les vérifications faites
 * ici ne servent qu'à éviter un aller-retour inutile, le serveur reste seul juge.
 */
export const CreationCompteBrisPorteForm = ({
  token,
  identifiant,
  cguUrl,
  erreurs = {},
  urlConnexion,
}: CreationCompteBrisPorteFormProps) => {
  const [motDePasse, setMotDePasse] = useState("");
  const [confirmation, setConfirmation] = useState("");
  const [cguOk, setCguOk] = useState(false);
  const [erreur, setErreur] = useState<string | undefined>(
    erreurs.formulaire ?? erreurs.motDePasse ?? erreurs.confirmation,
  );
  const [envoiEnCours, setEnvoiEnCours] = useState(false);

  const verifier = (): string | undefined => {
    const erreurMotDePasse = motDePasseValide(
      motDePasse,
      reglesMotDePasseBrisPorte,
    );
    if (erreurMotDePasse) {
      return erreurMotDePasse;
    }
    if (motDePasse !== confirmation) {
      return "Les deux mots de passe doivent être identiques";
    }
    if (!cguOk) {
      return "Vous devez accepter les conditions générales d'utilisation";
    }
    return undefined;
  };

  const onSubmit = (e: React.FormEvent<HTMLFormElement>) => {
    const erreurSaisie = verifier();

    if (erreurSaisie) {
      // On bloque l'envoi : rien à soumettre au serveur tant que la saisie est incorrecte
      e.preventDefault();
      setErreur(erreurSaisie);
      return;
    }

    // Sinon, on laisse le navigateur soumettre le formulaire
    setErreur(undefined);
    setEnvoiEnCours(true);
  };

  return (
    <>
      <form method="post" noValidate onSubmit={onSubmit}>
        <input type="hidden" name="_token" value={token} />
        <CreationDeCompte
          identifiant={identifiant}
          motDePasse={motDePasse}
          confirmation={confirmation}
          cguOk={cguOk}
          cguUrl={cguUrl}
          onMotDePasseChange={setMotDePasse}
          onConfirmationChange={setConfirmation}
          onCguOkChange={setCguOk}
          erreur={erreur}
          libelleSubmit="Activer mon compte"
          enCours={envoiEnCours}
          regles={reglesMotDePasseBrisPorte}
        />
      </form>

      <Button
        priority="secondary"
        className="fr-mt-2w"
        style={{ width: "100%", justifyContent: "center" }}
        linkProps={{ href: urlConnexion }}
      >
        J'ai déjà un compte
      </Button>
    </>
  );
};
