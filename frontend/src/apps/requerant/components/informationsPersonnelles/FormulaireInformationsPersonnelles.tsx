import {
  INDICATIF_PAR_DEFAUT,
  INDICATIFS,
} from "@/apps/requerant/components/informationsPersonnelles/indicatifs.ts";
import {
  type CiviliteInformations,
  type DonneesInformationsPersonnelles,
  enregistrerInformationsPersonnelles,
  ErreurInformationsPersonnelles,
  type InformationsPersonnelles,
} from "@/apps/requerant/services/informationsPersonnellesService.ts";
import { Alert } from "@codegouvfr/react-dsfr/Alert";
import { Button } from "@codegouvfr/react-dsfr/Button";
import { Input } from "@codegouvfr/react-dsfr/Input";
import { RadioButtons } from "@codegouvfr/react-dsfr/RadioButtons";
import { Select } from "@codegouvfr/react-dsfr/Select";
import React, { useState } from "react";

type ErreursChamps = Partial<
  Record<keyof DonneesInformationsPersonnelles, string>
>;

type FormulaireInformationsPersonnellesProps = {
  informations: InformationsPersonnelles;
  urlEnregistrement: string;
  onEnregistre: () => void;
};

const CIVILITES: { valeur: CiviliteInformations; libelle: string }[] = [
  { valeur: "M", libelle: "Monsieur" },
  { valeur: "MME", libelle: "Madame" },
];

/**
 * Valide côté client les champs obligatoires, avant l'appel au serveur qui reste l'autorité de validation.
 */
export const validerInformationsPersonnelles = (
  donnees: DonneesInformationsPersonnelles,
  identiteModifiable: boolean,
): ErreursChamps => {
  const erreurs: ErreursChamps = {};

  if (identiteModifiable) {
    if (!donnees.civilite) {
      erreurs.civilite = "La civilité est requise";
    }
    if (!donnees.nomNaissance.trim()) {
      erreurs.nomNaissance = "Le nom de naissance est requis";
    }
    if (!donnees.prenoms.trim()) {
      erreurs.prenoms = "Le prénom est requis";
    }
  }

  return erreurs;
};

export function FormulaireInformationsPersonnelles({
  informations,
  urlEnregistrement,
  onEnregistre,
}: FormulaireInformationsPersonnellesProps) {
  const identiteModifiable = !informations.estFranceConnect;

  const [donnees, setDonnees] = useState<DonneesInformationsPersonnelles>({
    civilite: informations.civilite,
    nomNaissance: informations.nomNaissance ?? "",
    nomUsage: informations.nomUsage ?? "",
    prenoms: informations.prenoms,
    telephone: informations.telephone ?? "",
    indicatifTelephone:
      informations.indicatifTelephone ?? INDICATIF_PAR_DEFAUT,
    telephoneFixe: informations.telephoneFixe ?? "",
  });
  const [erreurs, setErreurs] = useState<ErreursChamps>({});
  const [erreur, setErreur] = useState<string>();
  const [enCours, setEnCours] = useState(false);

  const modifier = <C extends keyof DonneesInformationsPersonnelles>(
    champ: C,
    valeur: DonneesInformationsPersonnelles[C],
  ) => setDonnees((precedentes) => ({ ...precedentes, [champ]: valeur }));

  const propsChamp = (champ: keyof DonneesInformationsPersonnelles) => ({
    state: erreurs[champ] ? ("error" as const) : ("default" as const),
    stateRelatedMessage: erreurs[champ],
  });

  const soumettre = async (e: React.FormEvent) => {
    e.preventDefault();
    setErreur(undefined);

    const erreursClient = validerInformationsPersonnelles(
      donnees,
      identiteModifiable,
    );
    setErreurs(erreursClient);
    if (Object.keys(erreursClient).length > 0) {
      return;
    }

    setEnCours(true);
    try {
      await enregistrerInformationsPersonnelles(urlEnregistrement, donnees);
      onEnregistre();
    } catch (e) {
      if (e instanceof ErreurInformationsPersonnelles) {
        setErreurs(e.erreursChamps);
        setErreur(
          Object.keys(e.erreursChamps).length > 0 ? undefined : e.message,
        );
      } else {
        setErreur("Une erreur est survenue, veuillez réessayer.");
      }
      setEnCours(false);
    }
  };

  return (
    <form onSubmit={soumettre} noValidate>
      {erreur && (
        <Alert
          severity="error"
          small
          description={erreur}
          className="fr-mb-2w"
        />
      )}

      <h2 className="fr-h4">Vos informations personnelles</h2>

      <RadioButtons
        legend="Civilité"
        orientation="horizontal"
        disabled={!identiteModifiable}
        state={erreurs.civilite ? "error" : "default"}
        stateRelatedMessage={erreurs.civilite}
        options={CIVILITES.map(({ valeur, libelle }) => ({
          label: libelle,
          nativeInputProps: {
            name: "civilite",
            value: valeur,
            checked: donnees.civilite === valeur,
            onChange: () => modifier("civilite", valeur),
          },
        }))}
      />

      <Input
        label="Nom de naissance"
        disabled={!identiteModifiable}
        {...propsChamp("nomNaissance")}
        nativeInputProps={{
          name: "nomNaissance",
          autoComplete: "family-name",
          value: donnees.nomNaissance,
          onChange: (e) => modifier("nomNaissance", e.target.value),
        }}
      />

      <Input
        label="Nom d'usage (optionnel)"
        disabled={!identiteModifiable}
        {...propsChamp("nomUsage")}
        nativeInputProps={{
          name: "nomUsage",
          value: donnees.nomUsage,
          onChange: (e) => modifier("nomUsage", e.target.value),
        }}
      />

      <Input
        label="Prénom(s)"
        disabled={!identiteModifiable}
        {...propsChamp("prenoms")}
        nativeInputProps={{
          name: "prenoms",
          autoComplete: "given-name",
          value: donnees.prenoms,
          onChange: (e) => modifier("prenoms", e.target.value),
        }}
      />

      <h2 className="fr-h4 fr-mt-4w">Vos coordonnées</h2>

      <Input
        label="Courriel"
        hintText="Format attendu : exemple@domaine.xx"
        disabled
        nativeInputProps={{
          type: "email",
          name: "courriel",
          value: informations.courriel,
          readOnly: true,
        }}
      />

      <Input
        label="Numéro de téléphone mobile (optionnel)"
        hintText="Format attendu : 06 22 33 44 55"
        {...propsChamp("telephone")}
        nativeInputProps={{
          type: "tel",
          name: "telephone",
          autoComplete: "tel-national",
          value: donnees.telephone,
          onChange: (e) => modifier("telephone", e.target.value),
        }}
      />

      <div className="fr-grid-row fr-grid-row--gutters">
        <div className="fr-col-12 fr-col-sm-5">
          <Select
            label="Indicatif (optionnel)"
            hint="Exemple : +33 (FRANCE)"
            state={erreurs.indicatifTelephone ? "error" : "default"}
            stateRelatedMessage={erreurs.indicatifTelephone}
            nativeSelectProps={{
              name: "indicatifTelephone",
              value: donnees.indicatifTelephone,
              onChange: (e) => modifier("indicatifTelephone", e.target.value),
            }}
          >
            {INDICATIFS.map(({ valeur, libelle }) => (
              <option key={valeur} value={valeur}>
                {libelle}
              </option>
            ))}
          </Select>
        </div>
        <div className="fr-col-12 fr-col-sm-7">
          <Input
            label="Numéro de téléphone fixe (optionnel)"
            hintText="Format attendu : 01 22 33 44 55"
            {...propsChamp("telephoneFixe")}
            nativeInputProps={{
              type: "tel",
              name: "telephoneFixe",
              value: donnees.telephoneFixe,
              onChange: (e) => modifier("telephoneFixe", e.target.value),
            }}
          />
        </div>
      </div>

      <Button
        type="submit"
        className="mij-bouton-pleine-largeur fr-mt-4w"
        disabled={enCours}
      >
        {enCours ? "Enregistrement en cours" : "Valider"}
      </Button>
    </form>
  );
}
