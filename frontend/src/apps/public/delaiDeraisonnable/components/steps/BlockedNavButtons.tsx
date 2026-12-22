import React from "react";
import { ConditionalButtonsGroup } from "./ConditionalButtonsGroup";

type BlockedNavButtonsProps = {
  onRetour: () => void;
  onPrecedent?: () => void;
};

export function BlockedNavButtons({
  onRetour,
  onPrecedent,
}: BlockedNavButtonsProps) {
  return (
    <ConditionalButtonsGroup
      className="fr-mt-3w"
      inlineLayoutWhen="always"
      alignment="right"
      buttons={[
        {
          button: {
            priority: "secondary",
            iconId: "fr-icon-arrow-left-line",
            iconPosition: "left",
            nativeButtonProps: { type: "button" },
            onClick: onPrecedent,
            children: "Étape précédente",
          },
          condition: !!onPrecedent,
        },
        {
          nativeButtonProps: { type: "button" },
          onClick: onRetour,
          children: "Retour à l'accueil",
        },
      ]}
    />
  );
}
