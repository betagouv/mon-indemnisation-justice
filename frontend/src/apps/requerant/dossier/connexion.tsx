import { ConnexionCompteBrisPorteForm } from "@/apps/requerant/dossier/components/ConnexionCompteBrisPorteForm.tsx";
import React from "react";
import ReactDOM from "react-dom/client";

const args = JSON.parse(
  document.getElementById("react-arguments")?.textContent || "{}",
);

const root = document.getElementById("react-app");

if (root) {
  ReactDOM.createRoot(root).render(
    <React.StrictMode>
      <ConnexionCompteBrisPorteForm
        token={args.token}
        identifiant={args.identifiant}
        erreurs={args.erreurs}
        routes={args.routes}
      />
    </React.StrictMode>,
  );
}
