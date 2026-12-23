import {
  ActionContentieuse,
  PieceProcedure,
  TypeDecision,
} from "@/apps/public/delaiDeraisonnable/components/types";
import { calculerPrescription } from "@/apps/public/delaiDeraisonnable/services/prescription";
import DateTransform from "@/common/normalisation/transformers/DateTransform";
import { Transform } from "class-transformer";

export class TestEligibiliteDelaiDeraisonnable {
  public procedureTerminee?: boolean;

  @DateTransform(true)
  public dateDecision?: Date;

  public actionContentieuse?: ActionContentieuse;

  @Transform(({ value }: { value: unknown }) =>
    Array.isArray(value) ? (value as TypeDecision[]) : [],
  )
  public typeDecision: TypeDecision[] = [];

  @Transform(({ value }: { value: unknown }) =>
    Array.isArray(value) ? (value as PieceProcedure[]) : [],
  )
  public piecesProc: PieceProcedure[] = [];

  // Les anciennes réponses (texte) enregistrées dans le navigateur sont ignorées
  @Transform(({ value }: { value: unknown }) =>
    typeof value === "boolean" ? value : undefined,
  )
  public preuvesDiligences?: boolean;

  /** Étape à laquelle reprendre le test */
  public etape?: string;

  get estEligible(): boolean {
    return (
      new Date() < (calculerPrescription(this.dateDecision) as Date) &&
      this.actionContentieuse === ActionContentieuse.Non &&
      this.typeDecision.length > 0 &&
      !this.typeDecision.includes(TypeDecision.Aucune) &&
      this.piecesProc.length > 0 &&
      this.preuvesDiligences === true
    );
  }
}
