import { FormulaireInformationsPersonnelles } from "@/apps/requerant/components/informationsPersonnelles/FormulaireInformationsPersonnelles.tsx";
import type { InformationsPersonnelles as InformationsUsager } from "@/apps/requerant/services/informationsPersonnellesService.ts";
import React from "react";

export type RoutesInformationsPersonnelles = {
  enregistrement: string;
  espaceRequerant: string;
  compte: string;
};

type InformationsPersonnellesProps = {
  informations: InformationsUsager;
  routes: RoutesInformationsPersonnelles;
};

export function InformationsPersonnelles({
  informations,
  routes,
}: InformationsPersonnellesProps) {
  // Rechargement complet : l'espace requérant réévalue alors les informations de l'usager
  const retournerALEspace = () => window.location.assign(routes.espaceRequerant);

  return (
    <div className="fr-container fr-mt-3w fr-mb-6w">
      <h1>Mon Indemnisation Justice</h1>

      <div className="fr-grid-row fr-grid-row--right">
        <p className="fr-text--sm fr-text-mention--grey fr-mb-1w">
          Tous les champs sont obligatoires, sauf mention contraire. Les données
          non modifiables proviennent de FranceConnect.
        </p>
      </div>

      <section className="mij-cadre-etape fr-p-4w">
        <div className="fr-grid-row fr-grid-row--center">
          <div className="fr-col-12 fr-col-md-8 fr-col-lg-6">
            <FormulaireInformationsPersonnelles
              informations={informations}
              urlEnregistrement={routes.enregistrement}
              onEnregistre={retournerALEspace}
            />
          </div>
        </div>
      </section>
    </div>
  );
}
