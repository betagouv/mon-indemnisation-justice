import { ConnexionCompteBrisPorteForm } from "@/apps/requerant/dossier/components/ConnexionCompteBrisPorteForm.tsx";
import { CreationCompteBrisPorteForm } from "@/apps/requerant/dossier/components/CreationCompteBrisPorteForm.tsx";
import React from "react";
import ReactDOM from "react-dom/client";

const args = JSON.parse(
  document.getElementById("react-arguments")?.textContent || "{}",
);

const root = document.getElementById("react-app");

if (root) {
  ReactDOM.createRoot(root).render(
    <React.StrictMode>
      {args.formulaire === "connexion" ? (
        <ConnexionCompteBrisPorteForm
          token={args.token}
          identifiant={args.identifiant}
          erreurs={args.erreurs}
          routes={{
            connexion: args.routes.connexion,
            succes: args.routes.succes,
            echec: args.routes.echec,
            inscription: args.routes.inscription,
            motDePasseOublie: args.routes.motDePasseOublie,
          }}
        />
      ) : (
        <CreationCompteBrisPorteForm
          token={args.token}
          identifiant={args.identifiant}
          cguUrl={args.routes?.cgu}
          erreurs={args.erreurs}
          urlConnexion={args.routes?.connexion}
        />
      )}
    </React.StrictMode>,
  );
}
