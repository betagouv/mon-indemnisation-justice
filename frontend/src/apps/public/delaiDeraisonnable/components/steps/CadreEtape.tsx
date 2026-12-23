import "@/style/public/cadre-etape.css";
import React, { ReactNode } from "react";

type CadreEtapeProps = {
  /** Titre de l'étape, affiché en tête du cadre */
  titre: string;
  children: ReactNode;
};

/**
 * Cadre d'une étape du test d'éligibilité : un titre, un séparateur puis le contenu de l'étape
 * (question, description et réponses).
 */
export function CadreEtape({ titre, children }: CadreEtapeProps) {
  return (
    <div className="mij-cadre-etape fr-p-4w fr-mb-3w">
      <h2 className="fr-mb-2w">{titre}</h2>
      <hr className="fr-pb-3w" />
      {children}
    </div>
  );
}
