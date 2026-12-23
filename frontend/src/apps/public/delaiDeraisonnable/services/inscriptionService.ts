export type ProfilInscription = "particulier" | "personne_morale" | "avocat";

export type DonneesInscription = {
  profil: ProfilInscription;
  courriel: string;
  motDePasse: string;
  confirmation: string;
  cguOk: boolean;
};

export class ErreurInscription extends Error {
  constructor(
    message: string,
    readonly erreursChamps: Partial<Record<keyof DonneesInscription, string>> = {},
  ) {
    super(message);
  }
}

const MESSAGE_ERREUR_GENERALE = "Une erreur est survenue, veuillez réessayer.";

export async function inscrireUsager(
  url: string,
  jetonCsrf: string,
  donnees: DonneesInscription,
): Promise<void> {
  const reponse = await fetch(url, {
    method: "POST",
    headers: { "Content-Type": "application/json", "X-Csrf-Token": jetonCsrf },
    body: JSON.stringify(donnees),
  });

  if (reponse.ok) {
    return;
  }

  const corps = await reponse.json().catch(() => ({}));

  throw new ErreurInscription(
    corps.erreur ?? MESSAGE_ERREUR_GENERALE,
    corps.erreurs ?? {},
  );
}
