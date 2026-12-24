export type CiviliteInformations = "M" | "MME";

export type InformationsPersonnelles = {
  civilite: CiviliteInformations | null;
  nomNaissance: string | null;
  nomUsage: string | null;
  prenoms: string;
  courriel: string;
  telephone: string | null;
  indicatifTelephone: string | null;
  telephoneFixe: string | null;
  estFranceConnect: boolean;
};

export type DonneesInformationsPersonnelles = {
  civilite: CiviliteInformations | null;
  nomNaissance: string;
  nomUsage: string;
  prenoms: string;
  telephone: string;
  indicatifTelephone: string;
  telephoneFixe: string;
};

export class ErreurInformationsPersonnelles extends Error {
  constructor(
    message: string,
    readonly erreursChamps: Partial<
      Record<keyof DonneesInformationsPersonnelles, string>
    > = {},
  ) {
    super(message);
  }
}

const MESSAGE_ERREUR_GENERALE = "Une erreur est survenue, veuillez réessayer.";

export async function enregistrerInformationsPersonnelles(
  url: string,
  donnees: DonneesInformationsPersonnelles,
): Promise<void> {
  const reponse = await fetch(url, {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(donnees),
  });

  if (reponse.ok) {
    return;
  }

  const corps = await reponse.json().catch(() => ({}));

  throw new ErreurInformationsPersonnelles(
    corps.erreur ?? MESSAGE_ERREUR_GENERALE,
    corps.erreurs ?? {},
  );
}
