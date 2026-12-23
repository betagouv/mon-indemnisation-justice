import {
  calculerDateFin,
  calculerPrescription,
} from "@/apps/public/delaiDeraisonnable/services/prescription";
import { dateSimple } from "@common/services/date.ts";

export type CritereEligibilite = {
  label: string;
  rempli: boolean;
  detail: string;
};

export function criterePrescription(dateDecision: Date): CritereEligibilite {
  const datePrescription = calculerPrescription(dateDecision);
  const dateFin = calculerDateFin(datePrescription);
  const estRempli = new Date() < (datePrescription as Date);
  return {
    label: "Prescription",
    rempli: estRempli,
    detail: estRempli
      ? `Vous pouvez présenter votre demande jusqu’au ${dateSimple(dateFin as Date)} inclus.`
      : `Le délai pour présenter votre demande a expiré le  ${dateSimple(datePrescription as Date)}.`,
  };
}
