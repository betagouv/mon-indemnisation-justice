import { describe, expect, it } from "vitest";
import { messagesMotDePasse } from "@common/composants/dsfr/champs/MotDePasseDsfr.tsx";
import type { RegleMotDePasse } from "@common/composants/dsfr/champs/MotDePasseInput.tsx";

const regles: RegleMotDePasse[] = [
  { label: "8 caractères minimum", test: (m) => m.length >= 8 },
  { label: "1 chiffre minimum", test: (m) => /\d/.test(m) },
];

describe("messagesMotDePasse", () => {
  it("affiche les règles en information tant que le champ est vide", () => {
    expect(messagesMotDePasse("", regles)).toEqual([
      { severity: "info", message: "8 caractères minimum" },
      { severity: "info", message: "1 chiffre minimum" },
    ]);
  });

  it("distingue les règles respectées de celles violées", () => {
    expect(messagesMotDePasse("abcdefgh", regles)).toEqual([
      { severity: "valid", message: "8 caractères minimum" },
      { severity: "error", message: "1 chiffre minimum" },
    ]);
  });

  it("ajoute l'erreur propre au champ en dernier", () => {
    expect(messagesMotDePasse("abc", [], "Les deux mots de passe doivent être identiques")).toEqual([
      { severity: "error", message: "Les deux mots de passe doivent être identiques" },
    ]);
  });

  it("ne renvoie aucun message sans règle ni erreur", () => {
    expect(messagesMotDePasse("abc")).toEqual([]);
  });
});
