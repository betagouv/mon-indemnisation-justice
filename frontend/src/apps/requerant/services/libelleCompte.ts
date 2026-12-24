type CompteAffichable = {
  courriel: string;
  personne?: { prenom?: string | null; nom?: string | null } | null;
};

/**
 * Libellé du compte dans l'en-tête : « Prénom NOM », ou le courriel tant que l'identité n'est pas renseignée.
 */
export const libelleCompte = ({ courriel, personne }: CompteAffichable): string => {
  const identite = [personne?.prenom, personne?.nom?.toUpperCase()].filter(Boolean).join(" ");

  return identite || courriel;
};
