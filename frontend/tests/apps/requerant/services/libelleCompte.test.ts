import { describe, expect, it } from "vitest";
import { libelleCompte } from "@/apps/requerant/services/libelleCompte.ts";

const courriel = "nouvel.usager@courriel.fr";

describe("libelleCompte", () => {
  it("affiche le prénom et le nom en majuscules", () => {
    expect(libelleCompte({ courriel, personne: { prenom: "Raquel", nom: "Randt" } })).toBe("Raquel RANDT");
  });

  it("se rabat sur le courriel sans personne", () => {
    expect(libelleCompte({ courriel })).toBe(courriel);
  });

  it("se rabat sur le courriel quand le prénom et le nom sont absents", () => {
    expect(libelleCompte({ courriel, personne: { prenom: null, nom: null } })).toBe(courriel);
  });

  it("n'affiche que le nom si le prénom manque", () => {
    expect(libelleCompte({ courriel, personne: { prenom: null, nom: "Randt" } })).toBe("RANDT");
  });
});
