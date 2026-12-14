import {expect} from "@playwright/test";
import {APIRequestContext} from "playwright-core";

const MAILPIT_URL = process.env.MAILPIT_URL ?? "http://localhost:8025";

/**
 * Attend la réception, dans Mailpit, d'un courriel adressé à `destinataire` et dont le sujet contient `sujet`, puis
 * renvoie son contenu HTML. Seuls les courriels reçus après `depuis` sont pris en compte, pour ignorer ceux laissés
 * par les exécutions précédentes.
 */
export const attendreCourriel = async (
    request: APIRequestContext,
    destinataire: string,
    sujet: string,
    depuis: Date,
): Promise<string> => {
    let id: string | undefined;

    await expect
        .poll(
            async () => {
                const reponse = await request.get(`${MAILPIT_URL}/api/v1/search`, {
                    params: {query: `to:"${destinataire}" subject:"${sujet}"`},
                });
                // Mailpit renvoie les messages du plus récent au plus ancien
                id = ((await reponse.json()).messages ?? [])
                    .find((message: { Created: string }) => new Date(message.Created) >= depuis)?.ID;

                return id;
            },
            {message: `Courriel « ${sujet} » à ${destinataire} non reçu`, timeout: 10000},
        )
        .toBeTruthy();

    return (await (await request.get(`${MAILPIT_URL}/api/v1/message/${id}`)).json()).HTML;
};

/**
 * Renvoie le chemin du lien d'activation de compte reçu par `destinataire` (relatif, pour ne pas dépendre de l'hôte
 * utilisé par le serveur pour générer l'URL absolue).
 */
export const lienActivationCompte = async (
    request: APIRequestContext,
    destinataire: string,
    depuis: Date,
): Promise<string> => {
    const html = await attendreCourriel(request, destinataire, "Activation de votre compte", depuis);
    const lien = html.match(/\/inscription\/validation-du-compte\/[^"'\s<]+/)?.at(0);

    expect(lien, "Lien d'activation absent du courriel").toBeTruthy();

    return lien as string;
};
