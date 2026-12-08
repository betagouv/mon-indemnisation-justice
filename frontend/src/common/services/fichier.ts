export const contenuFichier = (file: File): string => {
  const blob = new Blob([file], { type: file.type }); // e.g., 'image/png'
  return URL.createObjectURL(blob);
};

// Taille maximale d'un fichier, alignée sur `upload_max_filesize` (5 Mo) de `backend/php.ini`
export const TAILLE_MAXIMALE_FICHIER = 5_000_000;

// Extensions acceptées par le sélecteur de fichier, alignées sur `DocumentManager::TYPES_AUTORISES` côté serveur
export const EXTENSIONS_FICHIER_ACCEPTEES = ".pdf,.jpg,.jpeg,.png,.webp";

/**
 * Détecte le type réel d'un fichier d'après ses premiers octets (« magic bytes »), à l'image de la vérification faite
 * côté serveur : `File.type` n'est déduit que de l'extension du nom de fichier, et n'est donc pas fiable.
 */
export const detecterTypeFichier = async (
  fichier: Blob,
): Promise<string | null> => {
  const octets = new Uint8Array(await fichier.slice(0, 12).arrayBuffer());
  const commencePar = (signature: number[], decalage: number = 0) =>
    signature.every((octet, i) => octets[decalage + i] === octet);
  const ascii = (texte: string) =>
    Array.from(texte).map((c) => c.charCodeAt(0));

  if (commencePar(ascii("%PDF-"))) {
    return "application/pdf";
  }
  if (commencePar([0xff, 0xd8, 0xff])) {
    return "image/jpeg";
  }
  if (commencePar([0x89, 0x50, 0x4e, 0x47, 0x0d, 0x0a, 0x1a, 0x0a])) {
    return "image/png";
  }
  if (commencePar(ascii("RIFF")) && commencePar(ascii("WEBP"), 8)) {
    return "image/webp";
  }

  return null;
};

/**
 * Vérifie qu'un fichier peut être téléversé (non vide, 5 Mo au plus, au format jpg, png, webp ou pdf).
 *
 * @return la liste des erreurs, vide si le fichier est valide
 */
export const verifierFichier = async (fichier: File): Promise<string[]> => {
  if (fichier.size === 0) {
    return [`Le fichier "${fichier.name}" est vide`];
  }

  const erreurs: string[] = [];

  if (fichier.size > TAILLE_MAXIMALE_FICHIER) {
    erreurs.push(`La taille du fichier "${fichier.name}" excède 5 Mo`);
  }

  if (null === (await detecterTypeFichier(fichier))) {
    erreurs.push(
      `Le format du fichier "${fichier.name}" n'est pas valide (jpg, png, webp, pdf)`,
    );
  }

  return erreurs;
};
