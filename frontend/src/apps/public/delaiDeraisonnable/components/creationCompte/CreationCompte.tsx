import type { ProfilInscription } from "@/apps/public/delaiDeraisonnable/services/inscriptionService";
import { EcranFranceConnect } from "@common/composants/authentification/EcranFranceConnect.tsx";
import { Alert } from "@codegouvfr/react-dsfr/Alert";
import { Button } from "@codegouvfr/react-dsfr/Button";
import { FranceConnectButton } from "@codegouvfr/react-dsfr/FranceConnectButton";
import { RadioButtons } from "@codegouvfr/react-dsfr/RadioButtons";
import React, { useState } from "react";
import { FormulaireCreationCompte } from "./FormulaireCreationCompte";

export type RoutesCreationCompte = {
  inscription: string;
  cgu: string;
  connexion: string;
};

type CreationCompteProps = {
  jetonCsrf: string;
  routes: RoutesCreationCompte;
};

const URL_LANCEMENT_FRANCE_CONNECT = "/connexion/usager/lancer";

const AVERTISSEMENT_FRANCE_CONNECT =
  "Si vous vous inscrivez à la suite d’une déclaration des forces de l’ordre, " +
  "assurez-vous que l’adresse mail fournie est associée à votre compte FranceConnect.";

const PROFILS: { valeur: ProfilInscription; label: string }[] = [
  { valeur: "particulier", label: "Un particulier" },
  { valeur: "personne_morale", label: "Une personne morale" },
  { valeur: "avocat", label: "Un avocat" },
];

export function CreationCompte({ jetonCsrf, routes }: CreationCompteProps) {
  const [profil, setProfil] = useState<ProfilInscription>("particulier");
  const [afficherFranceConnect, setAfficherFranceConnect] = useState(false);
  const [courrielInscrit, setCourrielInscrit] = useState<string>();

  return (
    <div className="fr-container fr-my-3w">
      <h1>Mon Indemnisation Justice</h1>

      <div className="fr-grid-row fr-grid-row--center">
        <div className="fr-col-12">
          {!courrielInscrit && (
            <div className="fr-grid-row fr-grid-row--right">
              <p className="fr-text--sm fr-text-mention--grey fr-mb-1w">
                Tous les champs sont obligatoires, sauf mention contraire.
              </p>
            </div>
          )}

          <section className="mij-cadre-etape fr-p-4w">
            <div className="fr-grid-row fr-grid-row--center">
              <div className="fr-col-10 fr-col-lg-8 fr-px-6w">
                {courrielInscrit ? (
                  <Alert
                    severity="success"
                    title="Votre compte a bien été créé"
                    description={
                      <>
                        Un email d'activation a été envoyé à{" "}
                        <strong>{courrielInscrit}</strong>. Cliquez sur le lien
                        qu'il contient pour activer votre compte.
                      </>
                    }
                  />
                ) : afficherFranceConnect ? (
                  <EcranFranceConnect
                    onRetour={() => setAfficherFranceConnect(false)}
                    avertissement={AVERTISSEMENT_FRANCE_CONNECT}
                    bouton={
                      <FranceConnectButton url={URL_LANCEMENT_FRANCE_CONNECT} />
                    }
                  />
                ) : (
                  <>
                    <h2 className="fr-h4">Création de compte</h2>

                    <div className="fr-grid-row fr-grid-row--middle fr-mb-3w">
                      <p className="fr-mb-0 fr-mr-2w" aria-hidden="true">
                        Je suis :
                      </p>
                      <RadioButtons
                        orientation="horizontal"
                        legend="Je suis :"
                        classes={{
                          legend: "fr-sr-only",
                          root: "fr-mb-0 mij-fieldset-legende-externe",
                        }}
                        options={PROFILS.map(({ valeur, label }) => ({
                          label,
                          nativeInputProps: {
                            checked: profil === valeur,
                            onChange: () => setProfil(valeur),
                          },
                        }))}
                      />
                    </div>

                    <FormulaireCreationCompte
                      key={profil}
                      profil={profil}
                      urlInscription={routes.inscription}
                      urlCgu={routes.cgu}
                      jetonCsrf={jetonCsrf}
                      onDemandeFranceConnect={
                        profil === "particulier"
                          ? () => setAfficherFranceConnect(true)
                          : undefined
                      }
                      onSucces={setCourrielInscrit}
                    />
                  </>
                )}
              </div>
            </div>
          </section>

          {!courrielInscrit && !afficherFranceConnect && (
            <div className="fr-px-4w fr-mt-3w">
              <div className="fr-grid-row fr-grid-row--center">
                <div className="fr-col-10 fr-col-lg-8 fr-px-6w">
                  <Button
                    priority="secondary"
                    className="mij-bouton-pleine-largeur"
                    linkProps={{ href: routes.connexion }}
                  >
                    J'ai déjà un compte
                  </Button>
                </div>
              </div>
            </div>
          )}
        </div>
      </div>
    </div>
  );
}
