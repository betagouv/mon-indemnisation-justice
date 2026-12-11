import { ConnexionCompte } from "@common/composants/authentification/ConnexionCompte.tsx";
import { Button } from "@codegouvfr/react-dsfr/Button";
import React, { useState } from "react";

/** Erreurs renvoyées par le serveur (`formulaire` pour celles qui portent sur le formulaire entier). */
export type ErreursConnexionCompte = Partial<Record<"formulaire", string>>;

type ConnexionCompteBrisPorteFormProps = {
  token: string;
  identifiant: string;
  erreurs?: ErreursConnexionCompte;
  routes: {
    /** Point d'entrée de l'authentificateur `form_login` */
    authentification: string;
    /** Redirection après connexion réussie : l'invitation, qui rattache alors la déclaration */
    succes: string;
    /** Redirection après échec : cette même page */
    echec: string;
    /** Page d'inscription depuis l'invitation */
    inscription: string;
    motDePasseOublie?: string;
  };
};

/**
 * Formulaire de connexion d'un requérant invité suite à une déclaration des forces de l'ordre, qui possède déjà un
 * compte associé au courriel de la déclaration.
 *
 * Formulaire HTML classique, soumis à l'authentificateur `form_login` du pare-feu requérant.
 */
export const ConnexionCompteBrisPorteForm = ({
  token,
  identifiant,
  erreurs = {},
  routes,
}: ConnexionCompteBrisPorteFormProps) => {
  const [motDePasse, setMotDePasse] = useState("");
  const [erreur, setErreur] = useState<string | undefined>(erreurs.formulaire);
  const [envoiEnCours, setEnvoiEnCours] = useState(false);

  const onSubmit = (e: React.FormEvent<HTMLFormElement>) => {
    if (motDePasse === "") {
      e.preventDefault();
      setErreur("Veuillez saisir votre mot de passe");
      return;
    }

    setErreur(undefined);
    setEnvoiEnCours(true);
  };

  return (
    <>
      <form
        method="post"
        action={routes.authentification}
        noValidate
        onSubmit={onSubmit}
      >
        <input type="hidden" name="_csrf_token" value={token} />
        <input type="hidden" name="_target_path" value={routes.succes} />
        <input type="hidden" name="_failure_path" value={routes.echec} />
        <ConnexionCompte
          identifiant={identifiant}
          motDePasse={motDePasse}
          onMotDePasseChange={setMotDePasse}
          erreur={erreur}
          urlMotDePasseOublie={routes.motDePasseOublie}
          enCours={envoiEnCours}
        />
      </form>

      <Button
        priority="secondary"
        className="fr-mt-2w"
        style={{ width: "100%", justifyContent: "center" }}
        linkProps={{ href: routes.inscription }}
      >
        Je n'ai pas de compte
      </Button>
    </>
  );
};
