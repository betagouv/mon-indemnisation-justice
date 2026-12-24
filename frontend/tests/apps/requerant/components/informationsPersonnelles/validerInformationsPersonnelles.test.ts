import { validerInformationsPersonnelles } from "@/apps/requerant/components/informationsPersonnelles/FormulaireInformationsPersonnelles.tsx";
import type { DonneesInformationsPersonnelles } from "@/apps/requerant/services/informationsPersonnellesService.ts";
import { describe, expect, it } from "vitest";

const DONNEES: DonneesInformationsPersonnelles = {
  civilite: "MME",
  nomNaissance: "Quella",
  nomUsage: "",
  prenoms: "Raquel",
  telephone: "",
  indicatifTelephone: "",
  telephoneFixe: "",
};

describe("validerInformationsPersonnelles", () => {
  it("accepte les seuls champs obligatoires", () => {
    expect(validerInformationsPersonnelles(DONNEES, true)).toEqual({});
  });

  it("exige la civilité, le nom de naissance et le prénom", () => {
    const erreurs = validerInformationsPersonnelles(
      { ...DONNEES, civilite: null, nomNaissance: " ", prenoms: "" },
      true,
    );

    expect(Object.keys(erreurs).sort()).toEqual([
      "civilite",
      "nomNaissance",
      "prenoms",
    ]);
  });

  it("n'exige pas l'identité fournie par FranceConnect", () => {
    expect(
      validerInformationsPersonnelles(
        { ...DONNEES, civilite: null, nomNaissance: "", prenoms: "" },
        false,
      ),
    ).toEqual({});
  });
});
