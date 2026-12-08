import { describe, expect, it } from "vitest";
import {
  detecterTypeFichier,
  TAILLE_MAXIMALE_FICHIER,
  verifierFichier,
} from "@common/services/fichier.ts";

const PDF = new TextEncoder().encode("%PDF-1.7\n");
const PNG = new Uint8Array([0x89, 0x50, 0x4e, 0x47, 0x0d, 0x0a, 0x1a, 0x0a]);

const fichier = (nom: string, ...contenu: BlobPart[]) => new File(contenu, nom);

describe("Vérification des fichiers à téléverser", () => {
  it("détecte le type réel d'après le contenu, et non l'extension", async () => {
    expect(await detecterTypeFichier(fichier("rib.png", PDF))).toBe(
      "application/pdf",
    );
    expect(await detecterTypeFichier(fichier("rib.pdf", PNG))).toBe(
      "image/png",
    );
    expect(await detecterTypeFichier(fichier("rib.pdf", "texte"))).toBeNull();
  });

  it("accepte un fichier valide", async () => {
    expect(await verifierFichier(fichier("rib.pdf", PDF))).toEqual([]);
  });

  it("refuse un fichier vide", async () => {
    expect(await verifierFichier(fichier("rib.pdf"))).toEqual([
      'Le fichier "rib.pdf" est vide',
    ]);
  });

  it("refuse un fichier trop volumineux ou au format invalide", async () => {
    const volumineux = fichier(
      "rib.txt",
      new Uint8Array(TAILLE_MAXIMALE_FICHIER + 1),
    );

    expect(await verifierFichier(volumineux)).toEqual([
      'La taille du fichier "rib.txt" excède 5 Mo',
      'Le format du fichier "rib.txt" n\'est pas valide (jpg, png, webp, pdf)',
    ]);
  });
});
