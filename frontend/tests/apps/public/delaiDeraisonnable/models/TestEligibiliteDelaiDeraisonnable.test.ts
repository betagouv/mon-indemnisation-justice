import "reflect-metadata";
import { TestEligibiliteDelaiDeraisonnable } from "@/apps/public/delaiDeraisonnable/models/TestEligibiliteDelaiDeraisonnable";
import {
  ActionContentieuse,
  PieceProcedure,
  TypeDecision,
} from "@/apps/public/delaiDeraisonnable/components/types";
import { plainToInstance } from "class-transformer";
import { describe, expect, it } from "vitest";

const plainEligible = {
  dateDecision: "2023-06-15",
  actionContentieuse: "non",
  typeDecision: ["jugement_premiere_instance"],
  piecesProc: ["acte_introductif", "ecritures"],
  preuvesDiligences: true,
};

describe("TestEligibiliteDelaiDeraisonnable", () => {
  describe("dénormalisation depuis un plain object", () => {
    it("dénormalise correctement tous les champs", () => {
      const test = plainToInstance(TestEligibiliteDelaiDeraisonnable, plainEligible);

      expect(test.dateDecision).toEqual(new Date("2023-06-15"));
      expect(test.actionContentieuse).toBe(ActionContentieuse.Non);
      expect(test.typeDecision).toEqual([
        TypeDecision.JugementPremiereInstance,
      ]);
      expect(test.piecesProc).toEqual([
        PieceProcedure.ActeIntroductif,
        PieceProcedure.Ecritures,
      ]);
      expect(test.preuvesDiligences).toBe(true);
    });

    it("dénormalise un tableau de pièces vide", () => {
      const test = plainToInstance(TestEligibiliteDelaiDeraisonnable, {
        ...plainEligible,
        piecesProc: [],
      });
      expect(test.piecesProc).toEqual([]);
    });

    it("tolère les champs absents", () => {
      const test = plainToInstance(TestEligibiliteDelaiDeraisonnable, {});
      expect(test.dateDecision).toBeUndefined();
      expect(test.actionContentieuse).toBeUndefined();
      expect(test.typeDecision).toEqual([]);
      expect(test.piecesProc).toEqual([]);
      expect(test.preuvesDiligences).toBeUndefined();
    });
  });

  describe("estEligible", () => {
    it("est éligible quand tous les critères sont remplis", () => {
      const test = plainToInstance(TestEligibiliteDelaiDeraisonnable, plainEligible);
      expect(test.estEligible).toBe(true);
    });

    it("est éligible avec plusieurs décisions de justice", () => {
      const test = plainToInstance(TestEligibiliteDelaiDeraisonnable, {
        ...plainEligible,
        typeDecision: ["jugement_premiere_instance", "arret_cour_appel"],
      });
      expect(test.estEligible).toBe(true);
    });

    it("est non éligible si la date est prescrite", () => {
      const test = plainToInstance(TestEligibiliteDelaiDeraisonnable, {
        ...plainEligible,
        dateDecision: "2015-01-01",
      });
      expect(test.estEligible).toBe(false);
    });

    it("est non éligible si action contentieuse en cours", () => {
      const test = plainToInstance(TestEligibiliteDelaiDeraisonnable, {
        ...plainEligible,
        actionContentieuse: "oui",
      });
      expect(test.estEligible).toBe(false);
    });

    it("est non éligible si aucune décision de justice", () => {
      const test = plainToInstance(TestEligibiliteDelaiDeraisonnable, {
        ...plainEligible,
        typeDecision: [],
      });
      expect(test.estEligible).toBe(false);
    });

    it("est non éligible si typeDecision contient 'aucune'", () => {
      const test = plainToInstance(TestEligibiliteDelaiDeraisonnable, {
        ...plainEligible,
        typeDecision: ["aucune"],
      });
      expect(test.estEligible).toBe(false);
    });

    it("est non éligible si aucune pièce de procédure", () => {
      const test = plainToInstance(TestEligibiliteDelaiDeraisonnable, {
        ...plainEligible,
        piecesProc: [],
      });
      expect(test.estEligible).toBe(false);
    });

    it("est non éligible sans preuve de diligences", () => {
      const test = plainToInstance(TestEligibiliteDelaiDeraisonnable, {
        ...plainEligible,
        preuvesDiligences: false,
      });
      expect(test.estEligible).toBe(false);
    });

    it("ignore une ancienne réponse enregistrée au format texte", () => {
      const test = plainToInstance(TestEligibiliteDelaiDeraisonnable, {
        ...plainEligible,
        preuvesDiligences: "avec_justificatifs",
      });
      expect(test.preuvesDiligences).toBeUndefined();
      expect(test.estEligible).toBe(false);
    });
  });
});
