export const INDICATIF_PAR_DEFAUT = "+33";

/** Indicatifs téléphoniques proposés : la France d'abord, puis l'outre-mer et les pays proches */
export const INDICATIFS: { valeur: string; libelle: string }[] = [
  { valeur: "+33", libelle: "+33 (FRANCE)" },
  { valeur: "+262", libelle: "+262 (LA RÉUNION, MAYOTTE)" },
  { valeur: "+590", libelle: "+590 (GUADELOUPE)" },
  { valeur: "+594", libelle: "+594 (GUYANE)" },
  { valeur: "+596", libelle: "+596 (MARTINIQUE)" },
  { valeur: "+687", libelle: "+687 (NOUVELLE-CALÉDONIE)" },
  { valeur: "+689", libelle: "+689 (POLYNÉSIE FRANÇAISE)" },
  { valeur: "+32", libelle: "+32 (BELGIQUE)" },
  { valeur: "+352", libelle: "+352 (LUXEMBOURG)" },
  { valeur: "+41", libelle: "+41 (SUISSE)" },
  { valeur: "+49", libelle: "+49 (ALLEMAGNE)" },
  { valeur: "+34", libelle: "+34 (ESPAGNE)" },
  { valeur: "+39", libelle: "+39 (ITALIE)" },
  { valeur: "+44", libelle: "+44 (ROYAUME-UNI)" },
  { valeur: "+212", libelle: "+212 (MAROC)" },
  { valeur: "+213", libelle: "+213 (ALGÉRIE)" },
  { valeur: "+216", libelle: "+216 (TUNISIE)" },
];
