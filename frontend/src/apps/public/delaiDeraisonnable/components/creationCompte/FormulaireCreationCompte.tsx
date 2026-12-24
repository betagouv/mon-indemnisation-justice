import {
  ErreurInscription,
  inscrireUsager,
  type ProfilInscription,
} from "@/apps/public/delaiDeraisonnable/services/inscriptionService";
import {
  CreationDeCompte,
  motDePasseValide,
} from "@common/composants/authentification/CreationDeCompte.tsx";
import { TuileFranceConnect } from "@common/composants/authentification/EcranFranceConnect.tsx";
import { MotDePasseDsfr } from "@common/composants/dsfr/champs/MotDePasseDsfr.tsx";
import { Input } from "@codegouvfr/react-dsfr/Input";
import React, { useState } from "react";

const REGEX_COURRIEL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

type FormulaireCreationCompteProps = {
  profil: ProfilInscription;
  urlInscription: string;
  urlCgu: string;
  jetonCsrf: string;
  onDemandeFranceConnect?: () => void;
  onSucces: (courriel: string) => void;
};

export function FormulaireCreationCompte({
  profil,
  urlInscription,
  urlCgu,
  jetonCsrf,
  onDemandeFranceConnect,
  onSucces,
}: FormulaireCreationCompteProps) {
  const [courriel, setCourriel] = useState("");
  const [motDePasse, setMotDePasse] = useState("");
  const [confirmation, setConfirmation] = useState("");
  const [cguOk, setCguOk] = useState(false);
  const [erreurCourriel, setErreurCourriel] = useState<string>();
  const [erreur, setErreur] = useState<string>();
  const [enCours, setEnCours] = useState(false);

  const labelCourriel =
    profil === "particulier" ? "Adresse email" : "Adresse email professionnelle";

  const valider = (): boolean => {
    setErreurCourriel(undefined);
    setErreur(undefined);

    if (!REGEX_COURRIEL.test(courriel)) {
      setErreurCourriel("L'adresse email n'est pas valide");
      return false;
    }

    const erreurMotDePasse = motDePasseValide(motDePasse);
    if (erreurMotDePasse) {
      setErreur(erreurMotDePasse);
      return false;
    }

    if (motDePasse !== confirmation) {
      setErreur("Les deux mots de passe doivent être identiques");
      return false;
    }

    if (!cguOk) {
      setErreur("Vous devez accepter les conditions générales d'utilisation");
      return false;
    }

    return true;
  };

  const soumettre = async (e: React.FormEvent) => {
    e.preventDefault();

    if (!valider()) {
      return;
    }

    setEnCours(true);
    try {
      await inscrireUsager(urlInscription, jetonCsrf, {
        profil,
        courriel,
        motDePasse,
        confirmation,
        cguOk,
      });
      onSucces(courriel);
    } catch (e) {
      if (e instanceof ErreurInscription) {
        const { courriel: erreurDuCourriel, ...autres } = e.erreursChamps;
        setErreurCourriel(erreurDuCourriel);
        setErreur(Object.values(autres)[0] ?? (erreurDuCourriel ? undefined : e.message));
      } else {
        setErreur("Une erreur est survenue, veuillez réessayer.");
      }
    } finally {
      setEnCours(false);
    }
  };

  return (
    <>
      <form onSubmit={soumettre} noValidate>
        <Input
          label={labelCourriel}
          state={erreurCourriel ? "error" : "default"}
          stateRelatedMessage={erreurCourriel}
          nativeInputProps={{
            type: "email",
            autoComplete: "email",
            value: courriel,
            onChange: (e) => setCourriel(e.target.value),
          }}
        />

        <CreationDeCompte
          motDePasse={motDePasse}
          confirmation={confirmation}
          cguOk={cguOk}
          cguUrl={urlCgu}
          onMotDePasseChange={setMotDePasse}
          onConfirmationChange={setConfirmation}
          onCguOkChange={setCguOk}
          erreur={erreur}
          enCours={enCours}
          champMotDePasse={MotDePasseDsfr}
        />
      </form>

      {onDemandeFranceConnect && (
        <>
          <p className="fr-hr-or fr-my-3w">ou</p>
          <TuileFranceConnect
            detail="Vous êtes résident et/ou citoyen français."
            onClick={onDemandeFranceConnect}
          />
        </>
      )}
    </>
  );
}
