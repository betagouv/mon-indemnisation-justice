import {expect, test} from "@playwright/test";
import {Page} from "playwright-core";
import {choisirIdentiteFranceConnect} from "./helpers";

/**
 * Démarrage d'un requérant invité suite à une déclaration de bris de porte par les forces de l'ordre.
 *
 * Les références d'invitation sont celles de la fixture `FDOFixture` (environnement de test uniquement) : chaque déclaration étant consommée par
 * l'activation du compte, rejouer ces tests nécessite de recharger les fixtures.
 */
const REFERENCE_ACTIVATION_COURRIEL = "e2e00000000000000000000000000001";
const REFERENCE_ACTIVATION_FRANCE_CONNECT = "e2e00000000000000000000000000002";
const REFERENCE_FRANCE_CONNECT_MAUVAIS_COURRIEL = "e2e00000000000000000000000000003";

const ouvrirInvitation = async (page: Page, reference: string): Promise<void> => {
    await page.goto(`/bris-de-porte/invitation/${reference}`);

    await expect(page).toHaveURL(`/bris-de-porte/invitation/${reference}`);
    await expect(page.getByRole("heading", {name: "Activer mon compte"})).toBeVisible();
};

const cliquerFranceConnect = async (page: Page): Promise<void> => {
    await page.locator("a.fr-connect", {hasText: "FranceConnect"}).click();
};

test.describe("démarrage depuis une déclaration FDO", () => {
    test("référence inconnue : retour à l'accueil bris de porte", async ({page}) => {
        await page.goto("/bris-de-porte/invitation/00000000000000000000000000000000");

        await expect(page).toHaveURL("/bris-de-porte");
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

        await expect(page.getByText("nous vous invitons à cliquer sur le lien qui vous a été envoyé")).toBeVisible();
        await expect(page.locator("b", {hasText: "isabelle.nvitee@courriel.fr"})).toBeVisible();

        // La déclaration est désormais rattachée : l'invitation n'est plus utilisable
        await page.goto(`/bris-de-porte/invitation/${REFERENCE_ACTIVATION_COURRIEL}`);
        await expect(page).toHaveURL("/bris-de-porte");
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

        // Retour sur la page d'invitation, avec l'explication de l'échec
        await expect(page).toHaveURL(`/bris-de-porte/invitation/${REFERENCE_FRANCE_CONNECT_MAUVAIS_COURRIEL}`);
        await expect(page.getByText("L'identité FranceConnect ne correspond pas à celle de l'invitation")).toBeVisible();
        await expect(page.getByText("paul.hyte@courriel.fr").first()).toBeVisible();
    });
});
