import "@/apps/_init.ts";
import "@/style/index.css";
import "@/style/public/cadre-etape.css";
import {
  CreationCompte,
  type RoutesCreationCompte,
} from "@/apps/public/delaiDeraisonnable/components/creationCompte/CreationCompte";
import { startReactDsfr } from "@codegouvfr/react-dsfr/spa";
import { ColorScheme } from "@codegouvfr/react-dsfr/useIsDark";
import React, { StrictMode } from "react";
import ReactDOM from "react-dom/client";

startReactDsfr({
  defaultColorScheme:
    (localStorage.getItem("scheme") as ColorScheme) ?? "system",
});

// Arguments injectés par Symfony dans le HTML initial (cf. templates/delaiDeraisonnable/creation_compte.html.twig)
const args: { jetonCsrf?: string; routes?: RoutesCreationCompte } = JSON.parse(
  document.getElementById("react-arguments")?.textContent || "{}",
);

const racine = document.getElementById("react-app");

if (racine && args.routes) {
  ReactDOM.createRoot(racine).render(
    <StrictMode>
      <CreationCompte jetonCsrf={args.jetonCsrf ?? ""} routes={args.routes} />
    </StrictMode>,
  );
}
