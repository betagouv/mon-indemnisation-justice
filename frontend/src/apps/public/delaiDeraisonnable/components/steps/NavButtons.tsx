import React from "react";
import { ConditionalButtonsGroup } from "./ConditionalButtonsGroup";

type NavButtonsProps = {
  onPrecedent?: () => void;
  onAnnuler?: () => void;
  peutContinuer?: boolean;
  suivantDesactive?: boolean;
};

export function NavButtons({ onPrecedent, onAnnuler, peutContinuer = true, suivantDesactive = false }: NavButtonsProps) {
  return (
    <ConditionalButtonsGroup
      className="fr-mt-3w"
      inlineLayoutWhen="always"
      alignment="right"
      buttons={[
        { button: { priority: "tertiary no outline", nativeButtonProps: { type: "button" }, onClick: onAnnuler, children: "Annuler" }, condition: !!onAnnuler },
        { button: { priority: "secondary", iconId: "fr-icon-arrow-left-line", iconPosition: "left", nativeButtonProps: { type: "button" }, onClick: onPrecedent, children: "Étape précédente" }, condition: !!onPrecedent },
        { button: { nativeButtonProps: { type: "submit", disabled: suivantDesactive }, children: "Étape suivante" }, condition: peutContinuer },
      ]}
    />
  );
}
