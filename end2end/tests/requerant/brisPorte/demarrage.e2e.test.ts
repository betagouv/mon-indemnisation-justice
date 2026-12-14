import {expect, test} from "@playwright/test";
import {Page} from "playwright-core";
import {choisirIdentiteFranceConnect} from "~helpers";

/**
 * Démarrage d'un requérant invité suite à une déclaration de bris de porte par les forces de l'ordre.
 *
 * Les références d'invitation sont celles de la fixture `FDOFixture` (environnement de test uniquement) : chaque
 * déclaration étant consommée par l'activation du compte, rejouer ces tests nécessite de recharger les fixtures.
 */
const REFERENCE_ACTIVATION_COURRIEL = "e2e00000000000000000000000000001";
const REFERENCE_ACTIVATION_FRANCE_CONNECT = "e2e00000000000000000000000000002";
const REFERENCE_FRANCE_CONNECT_MAUVAIS_COURRIEL = "e2e00000000000000000000000000003";
const REFERENCE_CONNEXION = "e2e00000000000000000000000000004";
// Jamais consommée : aiguillage vers la connexion uniquement, sans s'y connecter
const REFERENCE_AIGUILLAGE_CONNEXION = "e2e00000000000000000000000000005";

const urlInvitation = (reference: string, page: string = "") =>
    `/bris-de-porte/invitation/${reference}${page ? `/${page}` : ""}`;

/**
 * Ouvre le lien d'invitation, qui redirige vers la page d'inscription.
 */
const ouvrirInvitation = async (page: Page, reference: string): Promise<void> => {
    await page.goto(urlInvitation(reference));

    await expect(page).toHaveURL(urlInvitation(reference, "inscription"));
    await expect(page.getByRole("heading", {name: "Activer mon compte"})).toBeVisible();
};

const cliquerFranceConnect = async (page: Page): Promise<void> => {
    await page.locator("a.fr-connect", {hasText: "FranceConnect"}).click();
};

test.describe("démarrage depuis une déclaration FDO", () => {
    test("référence inconnue : 404", async ({page}) => {
        const reponse = await page.goto(urlInvitation("00000000000000000000000000000000"));

        expect(reponse?.status()).toBe(404);
    });

    test("aiguillage entre inscription et connexion selon l'existence d'un compte", async ({page}) => {
        // Sans compte avec le courriel de la déclaration : inscription, sans proposition de connexion...
        await ouvrirInvitation(page, REFERENCE_FRANCE_CONNECT_MAUVAIS_COURRIEL);
        await expect(page.getByRole("link", {name: "J'ai déjà un compte"})).toHaveCount(0);

        // ... y compris en demandant directement la page de connexion
        await page.goto(urlInvitation(REFERENCE_FRANCE_CONNECT_MAUVAIS_COURRIEL, "connexion"));
        await expect(page).toHaveURL(urlInvitation(REFERENCE_FRANCE_CONNECT_MAUVAIS_COURRIEL, "inscription"));

        // Avec un compte : connexion, sans proposition d'inscription
        await page.goto(urlInvitation(REFERENCE_AIGUILLAGE_CONNEXION));
        await expect(page).toHaveURL(urlInvitation(REFERENCE_AIGUILLAGE_CONNEXION, "connexion"));
        await expect(page.getByRole("heading", {name: "Me connecter à mon compte"})).toBeVisible();
        await expect(page.getByRole("link", {name: "Je n'ai pas de compte"})).toHaveCount(0);
    });

    test("activation par courriel et mot de passe", async ({page}) => {
        await ouvrirInvitation(page, REFERENCE_ACTIVATION_COURRIEL);

        // L'identifiant est le courriel saisi par l'agent dans la déclaration
        await expect(page.getByLabel("Identifiant")).toHaveValue("isabelle.nvitee@courriel.fr");

        await page.getByLabel("Mot de passe", {exact: true}).fill("P4ssword$");
        await page.getByLabel("Confirmation du mot de passe", {exact: true}).fill("P4ssword$");
        // Le libellé contient un lien vers les CGU : on coche la case elle-même plutôt que de cliquer sur le libellé
        await page.getByRole("checkbox", {name: /Conditions générales d'utilisation/}).check({force: true});
        await page.getByRole("button", {name: "Activer mon compte"}).click();

        await expect(page).toHaveURL(urlInvitation(REFERENCE_ACTIVATION_COURRIEL, "finalisation"));
        await expect(page.getByText("nous vous invitons à cliquer sur le lien qui vous a été envoyé")).toBeVisible();
        await expect(page.locator("b", {hasText: "isabelle.nvitee@courriel.fr"})).toBeVisible();

        // Le message survit au rafraîchissement tant que le compte n'est pas activé...
        await page.reload();
        await expect(page.getByText("nous vous invitons à cliquer sur le lien qui vous a été envoyé")).toBeVisible();

        // ... alors que le lien d'invitation, désormais utilisé, est introuvable
        const reponse = await page.goto(urlInvitation(REFERENCE_ACTIVATION_COURRIEL));
        expect(reponse?.status()).toBe(404);
    });

    test("connexion avec un compte existant", async ({page}) => {
        await page.goto(urlInvitation(REFERENCE_CONNEXION, "connexion"));

        // L'identifiant est imposé : c'est le courriel de la déclaration
        await expect(page.getByLabel("Identifiant")).not.toHaveValue("");

        // Mauvais mot de passe : retour sur la page de connexion avec une erreur
        await page.getByLabel("Mot de passe", {exact: true}).fill("motDePasseInv4lide");
        await page.getByRole("button", {name: "Me connecter"}).click();

        await expect(page).toHaveURL(urlInvitation(REFERENCE_CONNEXION, "connexion"));
        await expect(page.getByText("Identifiants invalides")).toBeVisible();

        await page.getByLabel("Mot de passe", {exact: true}).fill("P4ssword");
        await page.getByRole("button", {name: "Me connecter"}).click();

        // Le dossier est créé depuis la déclaration, et le requérant arrive dans son espace
        await expect(page).toHaveURL(/\/requerant\//);
    });

    test("activation via FranceConnect avec le courriel de la déclaration", async ({page}) => {
        await ouvrirInvitation(page, REFERENCE_ACTIVATION_FRANCE_CONNECT);

        await cliquerFranceConnect(page);
        await choisirIdentiteFranceConnect(page, "Ivan VITE");

        await expect(page).toHaveURL(/\/requerant\//);
    });

    test("activation via FranceConnect avec un autre courriel que celui de la déclaration", async ({page}) => {
        await ouvrirInvitation(page, REFERENCE_FRANCE_CONNECT_MAUVAIS_COURRIEL);

        await cliquerFranceConnect(page);
        // Identité FranceConnect sans compte, dont le courriel n'est pas celui de la déclaration
        await choisirIdentiteFranceConnect(page, "Jean MICHON");

        // Retour sur la page d'inscription de l'invitation, avec l'explication de l'échec
        await expect(page).toHaveURL(urlInvitation(REFERENCE_FRANCE_CONNECT_MAUVAIS_COURRIEL, "inscription"));
        await expect(page.getByText("L'identité FranceConnect ne correspond pas à celle de l'invitation")).toBeVisible();
        await expect(page.getByText("paul.hyte@courriel.fr").first()).toBeVisible();
    });
});
