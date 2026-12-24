import "@/apps/_init.ts";
import "@/style/index.css";
import "@/style/public/cadre-etape.css";
import {
  InformationsPersonnelles,
  type RoutesInformationsPersonnelles,
} from "@/apps/requerant/components/informationsPersonnelles/InformationsPersonnelles";
import type { InformationsPersonnelles as DonneesInformationsPersonnelles } from "@/apps/requerant/services/informationsPersonnellesService";
import { startReactDsfr } from "@codegouvfr/react-dsfr/spa";
import { ColorScheme } from "@codegouvfr/react-dsfr/useIsDark";
import React, { StrictMode } from "react";
import ReactDOM from "react-dom/client";

startReactDsfr({
  defaultColorScheme:
    (localStorage.getItem("scheme") as ColorScheme) ?? "system",
});

// Arguments injectés par Symfony dans le HTML initial (cf. templates/requerant/informations_personnelles.html.twig)
const args: {
  informations?: DonneesInformationsPersonnelles;
  routes?: RoutesInformationsPersonnelles;
} = JSON.parse(
  document.getElementById("react-arguments")?.textContent || "{}",
);

const racine = document.getElementById("react-app");

if (racine && args.informations && args.routes) {
  ReactDOM.createRoot(racine).render(
    <StrictMode>
      <InformationsPersonnelles
        informations={args.informations}
        routes={args.routes}
      />
    </StrictMode>,
  );
}
