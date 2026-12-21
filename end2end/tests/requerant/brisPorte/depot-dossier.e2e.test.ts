import {expect, test} from "@playwright/test";
import {
    formatYmd,
    getRessource,
    hier,
    lienActivationCompte,
    remplirChamp,
    selectionnerBoutonRadio,
    selectionnerMenu,
} from "~helpers";

/**
 * Parcours complet d'un requérant invité suite à une déclaration de bris de porte par les forces de l'ordre : activation
 * du compte par courriel et mot de passe, validation via le lien reçu par courriel, connexion puis dépôt du dossier.
 *
 * La référence d'invitation est celle de la fixture `FDOFixture::REFERENCE_INVITATION_ACTIVATION_COURRIEL`
 * (environnement de test uniquement) : la déclaration étant consommée par l'activation, rejouer ce test nécessite de
 * recharger les fixtures.
 */
const REFERENCE_ACTIVATION_COURRIEL = "e2e00000000000000000000000000001";
const COURRIEL = "isabelle.nvitee@courriel.fr";
const MOT_DE_PASSE = "P4ssword$";

const urlInvitation = (page: string = "") =>
    `/bris-de-porte/invitation/${REFERENCE_ACTIVATION_COURRIEL}${page ? `/${page}` : ""}`;

test("dépôt de dossier", async ({page, request}) => {
    // Activation du compte depuis le lien d'invitation, qui redirige vers la page d'inscription

    const debut = new Date();
    const invitation = await page.goto(urlInvitation());
    expect(invitation?.status(), "Invitation introuvable ou déjà consommée : recharger les fixtures en environnement de test").toBe(200);
    await expect(page).toHaveURL(urlInvitation("inscription"));
    await expect(page.getByRole("heading", {name: "Activer mon compte"})).toBeVisible();

    // L'identifiant est le courriel saisi par l'agent dans la déclaration
    await expect(page.getByLabel("Identifiant")).toHaveValue(COURRIEL);

    await page.getByLabel("Mot de passe", {exact: true}).fill(MOT_DE_PASSE);
    await page.getByLabel("Confirmation du mot de passe", {exact: true}).fill(MOT_DE_PASSE);
    // Le libellé contient un lien vers les CGU : on coche la case elle-même plutôt que de cliquer sur le libellé
    await page.getByRole("checkbox", {name: /Conditions générales d'utilisation/}).check({force: true});
    await page.getByRole("button", {name: "Activer mon compte"}).click();

    await expect(page).toHaveURL(urlInvitation("finalisation"));
    await expect(page.getByText("nous vous invitons à cliquer sur le lien qui vous a été envoyé")).toBeVisible();
    await expect(page.locator("b", {hasText: COURRIEL})).toBeVisible();

    // Le message survit au rafraîchissement tant que le compte n'est pas activé...
    await page.reload();
    await expect(page.getByText("nous vous invitons à cliquer sur le lien qui vous a été envoyé")).toBeVisible();

    // ... alors que le lien d'invitation, désormais utilisé, est introuvable
    const reponse = await page.goto(urlInvitation());
    expect(reponse?.status()).toBe(404);

    // Validation du compte via le lien reçu par courriel, qui renvoie vers la page de connexion

    await page.goto(await lienActivationCompte(request, COURRIEL, debut));
    await expect(page).toHaveURL("/connexion");

    // Le compte venant d'être validé, le formulaire de connexion par courriel est affiché et pré-rempli
    await expect(page.getByLabel("Adresse courriel").filter({visible: true})).toHaveValue(COURRIEL);
    await page.getByLabel("Mot de passe").first().fill(MOT_DE_PASSE);
    await page.getByText("Je me connecte à mon espace").click();

    // Le dossier créé depuis la déclaration est le seul à compléter : le requérant y est directement envoyé
    await page.waitForURL(/\/requerant\/dossier\/bris-de-porte\/\d+\/1-bris-porte$/, {timeout: 30000});

    await expect(page.getByText("Déclarer un bris de porte", {exact: true})).toBeVisible();

    // Étape 1 - infos relatives au bris de porte

    await expect(
        page.locator("h2", {hasText: "Informations relatives au bris de porte"}),
    ).toBeVisible();

    await selectionnerBoutonRadio(page, "Je suis", "Une personne physique");
    await selectionnerMenu(
        page,
        "Vous effectuez votre demande en qualité de ",
        "Propriétaire occupant",
    );

    await remplirChamp(page, "Date du bris de porte", formatYmd(hier()));
    await remplirChamp(
        page,
        "Décrivez-nous l’intervention",
        "Les forces de l'ordre sont intervenues à 6h du matin et ont cassé ma porte.\nIls sont repartis aussitôt.",
    );

    // L'adresse est reprise de la déclaration des forces de l'ordre
    await expect(page.getByLabel("Adresse du logement concerné par le bris de porte")).toHaveValue("8 rue des Invitations");
    await expect(page.getByLabel(/^Code postal/)).toHaveValue("75011");
    await remplirChamp(page, "Complément d'adresse", "Escalier B, 3è étage");

    await selectionnerBoutonRadio(page, "S'agit-il d'une porte blindée ?", "Oui");

    await expect(
        page.getByText("Valider et passer à l'étape suivante"),
    ).toBeEnabled();
    await page.getByText("Valider et passer à l'étape suivante").click();

    // Étape 2 - infos sur le requérant

    await expect(
        page.getByText("Déclarer un bris de porte", {exact: true}),
    ).toBeVisible();

    await expect(
        page.locator("h2", {hasText: "Données personnelles"}),
    ).toBeVisible();

    // Identité reprise de la déclaration des forces de l'ordre
    await expect(page.getByLabel(/^Nom de naissance/)).toHaveValue("NVITÉE");

    await remplirChamp(page, "Date de naissance", "1979-05-17");
    await selectionnerMenu(page, "Pays de naissance", "France");
    // Le premier « Code postal » est celui de la naissance, le second celui de l'adresse de résidence
    await page.getByLabel(/^Code postal/).nth(0).fill("38300");
    await expect(page.getByLabel(/^Ville de naissance/)).toBeEnabled();
    await selectionnerMenu(page, "Ville de naissance", {label: "Bourgoin-Jallieu"});

    await page.getByLabel(/^Adresse(?! courriel)/).fill("8 rue des Invitations");
    await page.getByLabel(/^Code postal/).nth(1).fill("75011");
    await page.getByLabel(/^Ville(?! de naissance)/).fill("Paris");

    await expect(
        page.getByText("Valider et passer à l'étape suivante"),
    ).toBeEnabled();
    await page.getByText("Valider et passer à l'étape suivante").click();

    // Étape 3 - pièces jointes

    await expect(
        page.getByText("Déclarer un bris de porte", {exact: true}),
    ).toBeVisible();

    await expect(
        page.locator("h2", {
            hasText: "Documents à joindre à votre demande",
        }),
    ).toBeVisible();

    // Cliquer élément menu "Attestation complétée par les forces de l'ordres" puis bouton "Ajouter attestations complétées par les forces de l'ordres"
    await page
        .getByRole("link", {name: /Photo de la porte endommagée/})
        .click();

    await page
        .locator("button", {hasText: "Ajouter des photos de la porte endommagée"})
        .click();

    // Sélectionner 1 fichier puis s'assurer que le type est déjà sélectionné puis valider
    await page
        .getByLabel("Documents à téléverser")
        .setInputFiles(getRessource("photo-porte-2.jpeg"));

    await page.locator("button", {hasText: "Prévisualiser"}).click();
    await expect(
        page.locator("h5", {hasText: "Fichier : photo-porte-2.jpeg"}),
    ).toBeVisible();
    await expect(page.getByLabel("Type de pièce jointe")).toHaveValue(
        "photo_prejudice",
    );

    await page.locator("button", {hasText: "Téléverser ce document"}).click();

    // Essayer de soumettre et s'assurer que l'alerte apparaît
    const urlCourante = page.url();

    await page
        .locator("button", {hasText: "Valider et passer à l'étape suivante"})
        .click();

    expect(page.url()).toBe(urlCourante);

    await expect(
        page.locator("h3.fr-alert__title", {
            hasText: "Des documents sont manquants",
        }),
    ).toBeVisible();

    // Cliquer sur le bouton "Ajouter des documents" et sélectionner tous les fichiers requis restants
    await page.locator("button", {hasText: "Ajouter des documents"}).click();

    await page
        .getByLabel("Documents à téléverser")
        .setInputFiles([
            getRessource("cni.jpg"),
            getRessource("facture-1.png"),
            getRessource("rib.jpg"),
            getRessource("acte_de_propriete.pdf"),
            getRessource("sample-4.pdf"),
            getRessource("releve_bancaire_2.png"),
        ]);

    await page.locator("button", {hasText: "Prévisualiser"}).click();

    // L'attestation des forces de l'ordre n'est pas demandée : le dossier est lié à leur déclaration
    const documents: [string, string][] = [
        ["cni.jpg", "Pièce d'identité"],
        ["facture-1.png", "Facture"],
        ["rib.jpg", "RIB"],
        ["acte_de_propriete.pdf", "Titre de propriété"],
        ["sample-4.pdf", "Attestation de non prise en charge par l'assurance"],
        ["releve_bancaire_2.png", "Reçu de paiement"],
    ];
    const titreDocument = (indice: number) =>
        page.locator("h2.fr-stepper__title", {hasText: `Fichier n°${indice + 1} : ${documents[indice][0]}`});

    for (const [indice, [, type]] of documents.entries()) {
        await expect(titreDocument(indice)).toBeVisible();
        await selectionnerMenu(page, "Type de pièce jointe", {label: type});

        if (indice < documents.length - 1) {
            // Le clic est parfois sans effet pendant le rendu de l'aperçu (PDF notamment) : on le réitère au besoin
            await expect(async () => {
                if (await titreDocument(indice).isVisible()) {
                    await page.locator("button", {hasText: "Document suivant"}).click();
                }
                await expect(titreDocument(indice + 1)).toBeVisible({timeout: 1000});
            }).toPass({timeout: 5000});
        }
    }

    await page.locator("button", {hasText: "Téléverser ces documents"}).click();

    // Attendre que le téléversement se termine

    await page.waitForSelector("dialog#ajouter-pieces-jointes-modale", {
        state: "hidden",
    });

    await page
        .locator("button", {hasText: "Valider et passer à l'étape suivante"})
        .click();

    // Étape 4 - récapitulatif

    await expect(
        page.getByText("Déclarer un bris de porte", {exact: true}),
    ).toBeVisible();

    await expect(
        page.locator("h2", {hasText: "Récapitulatif de la demande"}),
    ).toBeVisible();

    // Soumettre la demande et arriver sur la page des demandes

    await page.locator("button", {hasText: "Soumettre ma demande"}).click();
    await expect(page).toHaveURL("/requerant/mes-demandes");

    // La modale de confirmation doit s'afficher
    await expect(
        page.locator("h3.fr-alert__title", {
            hasText: "Votre dossier a bien été déposé",
        }),
    ).toBeVisible({timeout: 2000});

    await page
        .locator("ul.fr-btns-group li button", {hasText: "Fermer"})
        .click();
    // Laissons le temps à la modale de disparaitre
    await expect(page.locator("dialog#dossier-depose-modale")).toBeHidden();

    /*
          L'étape 4, de vérification, est supprimée
          await expect(
              page.getByText("Déclarer un bris de porte", {exact: true}),
          ).toBeVisible();

          await expect(
              page.locator("h2", {
                  hasText: "Vérification et soumission de votre demande",
              }),
          ).toBeVisible();

          await expect(page.getByText("Je déclare mon bris de porte")).toBeEnabled();
          await page.getByText("Je déclare mon bris de porte").click();

           */

    // TODO vérifier que la modale de confirmation est bien affichée
    // TODO vérifier qu'un email est bien reçu (cf. PHP) :
    // Section désactivée puisque la modale apparait de façon aléatoire et fait crasher les tests fonctionnels
    /*
            // Je dois avoir reçu un courrier de confirmation
            // S'assurer que le requérant a bien reçu un email
            $response = $this->mailerClient->get('/api/v1/search', [
                'query' => [
                    'query' => 'to:Raquel.randt@courriel.fr subject:"Votre déclaration de bris de porte a bien été prise en compte"',
                ],
            ]);
            $result = json_decode($response->getBody()->getContents(), true);
             */

    /*
          // Fermer la modale si jamais elle s'affiche (pas systématique)
          if (
            await page
              .locator("#fr-modal-flash-dossier button.fr-btn--close")
              .isVisible()
          ) {
            await page.locator("#fr-modal-flash-dossier button.fr-btn--close").click();
          }

          await expect(page.getByText("Modifier")).toBeVisible();
          await page.getByText("Modifier").click();

          await expect(page).toHaveURL(
            /\/requerant\/bris-de-porte\/declarer-un-bris-de-porte\/\d+/,
          );
          await expect(
            page.getByText("Vérification et soumission de votre demande"),
          ).toBeVisible();

          // Vérifier que les changements ont bien été persistés

          await expect(
            page.locator(`dt:has-text("Nom et prénom :") + dd`),
          ).toBeVisible();

          await expect(getItemDescription(page, "Nom et prénom :")).toHaveText(
            "MME Raquel RANDT",
          );
          await expect(getItemDescription(page, "Née :")).toHaveText("le 17 mai 1979");
          await expect(
            getItemDescription(page, "Description de l'intervention :"),
          ).toHaveText(
            /Les forces de l'ordre sont intervenues à 6h du matin et ont cassé ma porte\.*Ils sont repartis aussitôt./,
          );

           */
});
