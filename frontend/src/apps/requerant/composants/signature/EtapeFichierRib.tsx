import { PrevisualiserFichier } from "@/apps/requerant/composants/piecesJointes/PrevisualiserFichier.tsx";
import ButtonsGroup from "@codegouvfr/react-dsfr/ButtonsGroup";
import { FormUpload } from "@common/composants/dsfr/champs/form/FormUpload.tsx";
import {
  EXTENSIONS_FICHIER_ACCEPTEES,
  verifierFichier,
} from "@common/services/fichier.ts";
import { useForm, useStore } from "@tanstack/react-form";
import React from "react";
import { z } from "zod";

const schemaFichierRib = z.object({
  fichier: z
    .instanceof(File, {
      error: "Veuillez sélectionner le fichier de votre RIB",
    })
    .superRefine(async (fichier: File, contexte) => {
      for (const message of await verifierFichier(fichier)) {
        contexte.addIssue({ code: "custom", message });
      }
    }),
});

/**
 * Sélection du fichier du relevé d'identité bancaire, transmis tel quel au service en charge du paiement, et dont les
 * coordonnées sont saisies à l'étape suivante.
 */
export const EtapeFichierRib = ({
  fichier,
  annuler,
  etapeSuivante,
}: {
  fichier?: File;
  annuler: () => void;
  etapeSuivante: (fichier: File) => void;
}) => {
  const formulaire = useForm({
    defaultValues: { fichier: fichier as File | undefined },
    // Validation asynchrone, car la détection du type de fichier nécessite de lire son contenu
    validators: {
      onSubmitAsync: schemaFichierRib,
      onChangeAsync: schemaFichierRib,
    },
    onSubmit: ({ value }) => {
      if (value.fichier) {
        etapeSuivante(value.fichier);
      }
    },
  });

  const fichierSelectionne = useStore(
    formulaire.store,
    (etat) => etat.values.fichier,
  );
  const estValide = useStore(formulaire.store, (etat) => etat.isValid);

  return (
    <form
      onSubmit={(e) => {
        e.preventDefault();
        e.stopPropagation();
        void formulaire.handleSubmit();
      }}
    >
      <p>
        Téléversez votre relevé d'identité bancaire (RIB) : il sera transmis au
        service en charge du versement de l'indemnité. Vous saisirez ensuite les
        coordonnées qui y figurent.
      </p>

      <formulaire.Field
        name="fichier"
        children={(champ) => (
          <FormUpload
            label="Relevé d'identité bancaire"
            hint={
              <span>
                Taille maximale : 5 Mo. Formats supportés : jpg, png, webp, pdf.
              </span>
            }
            multiple={false}
            nativeInputProps={{
              accept: EXTENSIONS_FICHIER_ACCEPTEES,
              onChange: (e) =>
                champ.handleChange(e.target.files?.item(0) ?? undefined),
            }}
            estRequis={true}
            champ={champ}
          />
        )}
      />

      {fichierSelectionne && estValide && (
        <div className="fr-mt-3w">
          <p className="fr-text--sm fr-mb-1w">
            Fichier sélectionné : <b>{fichierSelectionne.name}</b>
          </p>
          <div style={{ maxHeight: "50vh", overflow: "auto" }}>
            <PrevisualiserFichier fichier={fichierSelectionne} />
          </div>
        </div>
      )}

      <ButtonsGroup
        className="fr-mt-3w"
        buttonsSize="small"
        inlineLayoutWhen="always"
        alignment="right"
        buttons={[
          {
            children: "Annuler",
            priority: "tertiary no outline",
            nativeButtonProps: { type: "button" },
            onClick: annuler,
          },
          {
            children: "Avancer vers l'étape suivante",
            priority: "secondary",
            nativeButtonProps: {
              role: "submit",
              type: "submit",
            },
          },
        ]}
      />
    </form>
  );
};
