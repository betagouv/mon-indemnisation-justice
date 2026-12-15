import "@/apps/_init.ts";
import "@/style/index.css";
import { TesterMonEligibilite } from "@/apps/public/components/tester-eligibilite/TesterMonEligibilite";
import { container } from "@/apps/public/container";
import { startReactDsfr } from "@codegouvfr/react-dsfr/spa";
import { ColorScheme } from "@codegouvfr/react-dsfr/useIsDark";
import { Provider } from "inversify-react";
import React, { StrictMode } from "react";
import ReactDOM from "react-dom/client";

startReactDsfr({
  defaultColorScheme:
    (localStorage.getItem("scheme") as ColorScheme) ?? "system",
});

// Arguments injectés par Symfony dans le HTML initial (cf. templates/delai_deraisonnable/tester_mon_eligibilite.html.twig)
const args: { connecte?: boolean } = JSON.parse(
  document.getElementById("react-arguments")?.textContent || "{}",
);

const racine = document.getElementById("react-app");

if (racine) {
  ReactDOM.createRoot(racine).render(
    <StrictMode>
      <Provider container={container}>
        <TesterMonEligibilite connecte={args.connecte === true} />
      </Provider>
    </StrictMode>,
  );
}
