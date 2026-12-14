import {expect, test} from "@playwright/test";

test("le choix du profil puis du motif bris de porte mène à la page bris de porte", async ({page}) => {
    await page.goto("/");

    await expect(
        page.getByRole("heading", {name: "Le Ministère de la Justice peut vous indemniser."}),
    ).toBeVisible();

    await page.getByRole("link", {name: "Particulier (personne physique)"}).click();

    await expect(page).toHaveURL("/motif/particulier");

    await page.getByRole("link", {name: "Un bris de porte"}).click();

    await expect(page).toHaveURL("/bris-de-porte/particulier");
    await expect(
        page.getByRole("heading", {name: "Votre porte a été endommagée par erreur par les forces de l’ordre au cours d’une opération de police judiciaire ?"}),
    ).toBeVisible();
});
