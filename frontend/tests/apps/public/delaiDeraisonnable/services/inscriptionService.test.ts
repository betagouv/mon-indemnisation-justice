import {
  type DonneesInscription,
  ErreurInscription,
  inscrireUsager,
} from "@/apps/public/delaiDeraisonnable/services/inscriptionService";
import { afterEach, describe, expect, it, vi } from "vitest";

const DONNEES: DonneesInscription = {
  profil: "particulier",
  courriel: "usager@courriel.fr",
  motDePasse: "Un-mot-de-passe-1",
  confirmation: "Un-mot-de-passe-1",
  cguOk: true,
};

function reponse(statut: number, corps: unknown = {}): Response {
  return new Response(JSON.stringify(corps), { status: statut });
}

describe("inscrireUsager", () => {
  afterEach(() => {
    vi.unstubAllGlobals();
  });

  it("envoie les données en JSON avec le jeton CSRF", async () => {
    const fetchMock = vi.fn().mockResolvedValue(reponse(201));
    vi.stubGlobal("fetch", fetchMock);

    await inscrireUsager("/api/inscription", "jeton", DONNEES);

    expect(fetchMock).toHaveBeenCalledWith("/api/inscription", {
      method: "POST",
      headers: { "Content-Type": "application/json", "X-Csrf-Token": "jeton" },
      body: JSON.stringify(DONNEES),
    });
  });

  it("expose les erreurs par champ d'une réponse 400", async () => {
    vi.stubGlobal(
      "fetch",
      vi.fn().mockResolvedValue(
        reponse(400, { erreurs: { courriel: "Cette adresse est déjà utilisée" } }),
      ),
    );

    const erreur = await inscrireUsager("/api/inscription", "jeton", DONNEES).catch(
      (e) => e,
    );

    expect(erreur).toBeInstanceOf(ErreurInscription);
    expect(erreur.erreursChamps).toEqual({
      courriel: "Cette adresse est déjà utilisée",
    });
  });

  it("expose le message d'une erreur générale (ex : jeton CSRF invalide)", async () => {
    vi.stubGlobal(
      "fetch",
      vi.fn().mockResolvedValue(reponse(406, { erreur: "Le jeton CSRF est invalide" })),
    );

    const erreur = await inscrireUsager("/api/inscription", "jeton", DONNEES).catch(
      (e) => e,
    );

    expect(erreur).toBeInstanceOf(ErreurInscription);
    expect(erreur.message).toBe("Le jeton CSRF est invalide");
    expect(erreur.erreursChamps).toEqual({});
  });

  it("retourne un message par défaut si la réponse n'est pas du JSON", async () => {
    vi.stubGlobal(
      "fetch",
      vi.fn().mockResolvedValue(new Response("<html>erreur</html>", { status: 500 })),
    );

    const erreur = await inscrireUsager("/api/inscription", "jeton", DONNEES).catch(
      (e) => e,
    );

    expect(erreur).toBeInstanceOf(ErreurInscription);
    expect(erreur.message).toBe("Une erreur est survenue, veuillez réessayer.");
  });
});
