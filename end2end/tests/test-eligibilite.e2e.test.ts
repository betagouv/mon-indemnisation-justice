import {expect, test} from "@playwright/test";

test("test éligibilité", async ({page}) => {
    await page.goto("/bris-de-porte/");

    await page.getByText("Cas n°3 : vous avez reçu une attestation papier des forces de l'ordre").click();
    await page.getByText("Tester mon éligibilité à l'indemnisation").click();

    await expect(page).toHaveURL("/bris-de-porte/tester-mon-eligibilite");

    await expect(
        page.getByText(
            "Quel est votre statut par rapport au logement ayant subi le bris de porte ?",
        ),
    ).toBeVisible();

    await page
        .locator("fieldset", {
            has: page.getByText(
                "Quel est votre statut par rapport au logement ayant subi le bris de porte ?",
            ),
        })
        .getByLabel("Propriétaire occupant")
        .check();

    const locatorQuestionEstVise = page.getByLabel("Étiez-vous la personne recherchée par");

    await expect(locatorQuestionEstVise).toBeVisible();

    await locatorQuestionEstVise
        .getByLabel("Non")
        .check();

    await expect(
        page.getByText(
            "Est-ce que la personne recherchée par les forces de l'ordre réside ou est hébergée à votre domicile ?",
        ),
    ).toBeVisible();

    await page
        .locator("fieldset", {
            has: page.getByText(
                "Est-ce que la personne recherchée par les forces de l'ordre réside ou est hébergée à votre domicile ?",
            ),
        })
        .getByLabel("Non")
        .check();

    await expect(
        page.getByText(
            "Avez-vous pris contact avec votre assurance et obtenu une attestation de non prise en charge du sinistre ?",
        ),
    ).toBeVisible();

    await page
        .locator("fieldset", {
            has: page.getByText(
                "Avez-vous pris contact avec votre assurance et obtenu une attestation de non prise en charge du sinistre ?",
            ),
        })
        .getByLabel("Oui")
        .check();

    // Le test d'éligibilité est purement informatif : il n'aboutit plus à la création d'un compte
    await expect(
        page.getByText("Vous êtes éligible à l’indemnisation"),
    ).toBeVisible();
});
