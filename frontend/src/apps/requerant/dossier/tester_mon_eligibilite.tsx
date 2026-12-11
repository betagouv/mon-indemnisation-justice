import { TestEligibiliteBrisPorteForm } from "@/apps/requerant/dossier/components/TestEligibiliteBrisPorteForm.tsx";
import "@/style/requerant/dossier/test_mon_eligibilite.css";
import { startReactDsfr } from "@codegouvfr/react-dsfr/spa";
import { ColorScheme } from "@codegouvfr/react-dsfr/useIsDark";
import React from "react";
import ReactDOM from "react-dom/client";

startReactDsfr({
  defaultColorScheme:
    (localStorage.getItem("scheme") as ColorScheme) ?? "system",
});

const args = JSON.parse(
  document.getElementById("react-arguments")?.textContent || "{}",
);

const root = document.getElementById("react-app");

if (root) {
  ReactDOM.createRoot(root).render(
    <React.StrictMode>
      <TestEligibiliteBrisPorteForm />
    </React.StrictMode>,
  );
}
