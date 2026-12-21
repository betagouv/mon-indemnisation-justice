import path from "node:path";

/** Dossier des fichiers servant aux tests (pièces jointes à téléverser, etc.) */
const DOSSIER_RESSOURCES = path.resolve(import.meta.dirname, "../tests/ressources");

/**
 * Retourne le chemin absolu d'une ressource.
 */
export const getRessource = (nom: string): string => path.join(DOSSIER_RESSOURCES, nom);
