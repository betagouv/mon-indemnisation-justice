import { PrevisualiserFichier } from "@/apps/requerant/composants/piecesJointes/PrevisualiserFichier.tsx";
import { Dossier, getCiviliteLibelle } from "@/apps/requerant/models";
import {
  type EtablissementBancaire,
  type ReferenceBancaire,
  type TypeReferenceBancaire,
} from "@/apps/requerant/models/ReferenceBancaire.ts";
import { EtablissementBancaireManagerInterface } from "@/apps/requerant/services/EtablissementBancaireManager.ts";
import { Alert } from "@codegouvfr/react-dsfr/Alert";
import Button from "@codegouvfr/react-dsfr/Button";
import ButtonsGroup from "@codegouvfr/react-dsfr/ButtonsGroup";
import { ChampsSegmentes } from "@common/composants/dsfr/champs/ChampsSegmentes.tsx";
import { FormInput } from "@common/composants/dsfr/champs/form/FormInput.tsx";
import { FormRadioButtons } from "@common/composants/dsfr/champs/form/FormRadioButtons.tsx";
import { FormUpload } from "@common/composants/dsfr/champs/form/FormUpload.tsx";
import {
  estCleRibValide,
  estIbanValide,
  extraireCodeBanqueIban,
  LONGUEURS_RIB,
  normaliserIban,
  retirerAccents,
} from "@common/services/banque.ts";
import {
  EXTENSIONS_FICHIER_ACCEPTEES,
  verifierFichier,
} from "@common/services/fichier.ts";
import { useForm, useSelector } from "@tanstack/react-form";
import { useQuery } from "@tanstack/react-query";
import { useInjection } from "inversify-react";
import React, { useEffect, useMemo, useRef, useState } from "react";
import { z } from "zod";

type ChampsRib = Pick<
  ReferenceBancaire,
  "codeBanque" | "codeGuichet" | "numeroCompte" | "cleRib"
>;

const CHAMPS_RIB = [
  "codeBanque",
  "codeGuichet",
  "numeroCompte",
  "cleRib",
] as const satisfies (keyof ChampsRib)[];

const estRibComplet = (rib: ChampsRib): boolean =>
  CHAMPS_RIB.every((champ) => rib[champ].length === LONGUEURS_RIB[champ]);

/**
 * Seule la complétude des champs bloque la saisie : la validité des clés (RIB, IBAN) donne lieu à un simple
 * avertissement, les coordonnées étant ensuite vérifiées par un agent.
 */
const schemaReferenceBancaire = z
  .object({
    type: z.enum(["RIB", "IBAN", ""]),
    rib: z.object({
      codeBanque: z.string(),
      codeGuichet: z.string(),
      numeroCompte: z.string(),
      cleRib: z.string(),
    }),
    iban: z.string(),
    nomBanque: z
      .string()
      .trim()
      .min(1, { error: "Le nom de l'établissement bancaire est requis" }),
    titulaireDuCompte: z
      .string()
      .trim()
      .min(1, { error: "Le titulaire du compte est requis" }),
    estCompteCarpa: z.enum(["oui", "non", ""]),
    nomAvocat: z.string(),
  })
  .superRefine(({ type, rib, iban, estCompteCarpa, nomAvocat }, contexte) => {
    if (estCompteCarpa === "") {
      contexte.addIssue({
        code: "custom",
        path: ["estCompteCarpa"],
        message: "Indiquez s'il s'agit du compte CARPA de votre avocat",
      });
    } else if (estCompteCarpa === "oui" && nomAvocat.trim() === "") {
      contexte.addIssue({
        code: "custom",
        path: ["nomAvocat"],
        message: "Le nom de votre avocat est requis",
      });
    }

    if (type === "") {
      contexte.addIssue({
        code: "custom",
        path: ["type"],
        message: "Indiquez si vous saisissez un RIB ou un IBAN",
      });
    } else if (type === "RIB" && !estRibComplet(rib)) {
      contexte.addIssue({
        code: "custom",
        path: ["rib"],
        message:
          "Le RIB doit être complet : code banque (5 chiffres), code guichet (5 chiffres), numéro de compte (11 caractères) et clé (2 chiffres)",
      });
    } else if (type === "IBAN" && normaliserIban(iban).length === 0) {
      contexte.addIssue({
        code: "custom",
        path: ["iban"],
        message: "L'IBAN est requis",
      });
    }
  });

/**
 * Titulaire proposé par défaut : civilité, prénom et nom du requérant, ou raison sociale d'une personne morale, sans
 * accent (comme sur la plupart des relevés bancaires).
 */
export const titulaireParDefaut = (dossier: Dossier): string => {
  if (dossier.estPersonneMorale) {
    return retirerAccents(dossier.personneMorale?.raisonSociale ?? "").trim();
  }

  const personne = dossier.personnePhysique?.personne;

  return retirerAccents(
    [
      personne?.civilite ? getCiviliteLibelle(personne.civilite) : "",
      personne?.prenom ?? "",
      personne?.nom ?? "",
    ]
      .filter((partie) => partie.trim().length > 0)
      .join(" "),
  );
};

const LogoEtablissement = ({
  etablissement,
}: {
  etablissement?: EtablissementBancaire;
}) =>
  etablissement?.logo ? (
    <img
      src={etablissement.logo}
      // Décoratif : le nom de l'établissement figure dans le champ voisin
      alt=""
      style={{ height: "2.5rem", maxWidth: "6rem", objectFit: "contain" }}
    />
  ) : (
    <span
      className="fr-icon-bank-line fr-icon--lg"
      aria-hidden="true"
      style={{ color: "var(--text-mention-grey)" }}
    />
  );

/**
 * Valeurs initiales du formulaire, reprises des coordonnées déjà saisies le cas échéant (retour depuis l'étape
 * suivante)
 */
const valeursInitiales = (
  dossier: Dossier,
  referenceBancaire?: ReferenceBancaire,
) => ({
  type: (referenceBancaire?.type ?? "") as TypeReferenceBancaire | "",
  rib: {
    codeBanque: referenceBancaire?.codeBanque ?? "",
    codeGuichet: referenceBancaire?.codeGuichet ?? "",
    numeroCompte: referenceBancaire?.numeroCompte ?? "",
    cleRib: referenceBancaire?.cleRib ?? "",
  },
  iban: referenceBancaire?.iban ?? "",
  nomBanque: referenceBancaire?.nomBanque ?? "",
  titulaireDuCompte:
    referenceBancaire?.titulaireDuCompte ?? titulaireParDefaut(dossier),
  estCompteCarpa: (referenceBancaire
    ? referenceBancaire.nomAvocat
      ? "oui"
      : "non"
    : "") as "oui" | "non" | "",
  nomAvocat: referenceBancaire?.nomAvocat ?? "",
});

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
 * Sélection du fichier du relevé d'identité bancaire, transmis tel quel au service en charge du paiement. Le fichier
 * n'est retenu qu'une fois validé (taille et format).
 */
const SelecteurFichierRib = ({
  selectionner,
  annuler,
}: {
  selectionner: (fichier: File) => void;
  /** Renonce à changer de fichier, uniquement si un fichier a déjà été retenu */
  annuler?: () => void;
}) => {
  const formulaire = useForm({
    defaultValues: { fichier: undefined as File | undefined },
    // Validation asynchrone, car la détection du type de fichier nécessite de lire son contenu
    validators: {
      onChangeAsync: schemaFichierRib,
    },
  });

  return (
    <div className="fr-mb-3w">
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
              onChange: async (e) => {
                const fichier = e.target.files?.item(0) ?? undefined;
                champ.handleChange(fichier);

                if (fichier && (await verifierFichier(fichier)).length === 0) {
                  selectionner(fichier);
                }
              },
            }}
            estRequis={true}
            champ={champ}
          />
        )}
      />

      {annuler && (
        <ButtonsGroup
          buttonsSize="small"
          inlineLayoutWhen="always"
          alignment="right"
          buttons={[
            {
              children: "Annuler",
              priority: "tertiary",
              iconId: "fr-icon-arrow-go-back-line",
              nativeButtonProps: { type: "button" },
              onClick: annuler,
            },
          ]}
        />
      )}
    </div>
  );
};

export const EtapeReferenceBancaire = ({
  dossier,
  fichier,
  referenceBancaire,
  annuler,
  etapeSuivante,
}: {
  dossier: Dossier;
  /** Le fichier du RIB déjà choisi, le cas échéant (retour depuis l'étape suivante) */
  fichier?: File;
  referenceBancaire?: ReferenceBancaire;
  annuler: () => void;
  etapeSuivante: (referenceBancaire: ReferenceBancaire, fichier: File) => void;
}) => {
  // Le fichier du RIB est demandé en premier : les coordonnées bancaires sont saisies en regard de celui-ci
  const [fichierRib, setFichierRib] = useState<File | undefined>(fichier);
  const [changementFichier, setChangementFichier] = useState<boolean>(false);

  const etablissementBancaireManager =
    useInjection<EtablissementBancaireManagerInterface>(
      EtablissementBancaireManagerInterface.$,
    );

  const { data: etablissements } = useQuery({
    queryKey: ["etablissements-bancaires"],
    queryFn: () => etablissementBancaireManager.lister(),
    // Référentiel quasi statique : chargé une fois par session
    staleTime: Infinity,
  });

  const etablissementsParCode = useMemo(
    () =>
      new Map(
        (etablissements ?? []).map((etablissement) => [
          etablissement.codeBanque,
          etablissement,
        ]),
      ),
    [etablissements],
  );

  const formulaire = useForm({
    defaultValues: valeursInitiales(dossier, referenceBancaire),
    validators: {
      onSubmit: schemaReferenceBancaire,
    },
    onSubmit: ({ value }) => {
      if (!fichierRib) {
        return;
      }

      const estRib = value.type === "RIB";

      etapeSuivante(
        {
          type: value.type as TypeReferenceBancaire,
          codeBanque: estRib ? value.rib.codeBanque : "",
          codeGuichet: estRib ? value.rib.codeGuichet : "",
          numeroCompte: estRib ? value.rib.numeroCompte : "",
          cleRib: estRib ? value.rib.cleRib : "",
          iban: estRib ? "" : normaliserIban(value.iban),
          nomBanque: value.nomBanque.trim(),
          titulaireDuCompte: value.titulaireDuCompte.trim(),
          nomAvocat:
            value.estCompteCarpa === "oui" ? value.nomAvocat.trim() : "",
        },
        fichierRib,
      );
    },
  });

  const type = useSelector(formulaire.store, (etat) => etat.values.type);
  const estCompteCarpa = useSelector(
    formulaire.store,
    (etat) => etat.values.estCompteCarpa,
  );

  // Le titulaire d'un compte CARPA n'est pas le requérant : le titulaire proposé par défaut est retiré, et rétabli
  // si le requérant revient sur sa réponse, sans jamais écraser une saisie
  const choisirCompteCarpa = (choix: "oui" | "non") => {
    const titulaire = formulaire.getFieldValue("titulaireDuCompte").trim();

    if (choix === "oui" && titulaire === titulaireParDefaut(dossier)) {
      formulaire.setFieldValue("titulaireDuCompte", "");
    } else if (choix === "non" && titulaire === "") {
      formulaire.setFieldValue(
        "titulaireDuCompte",
        titulaireParDefaut(dossier),
      );
    }
  };
  const rib = useSelector(formulaire.store, (etat) => etat.values.rib);
  const iban = useSelector(formulaire.store, (etat) => etat.values.iban);
  const ibanQuitte = useSelector(
    formulaire.store,
    (etat) => etat.fieldMeta.iban?.isBlurred ?? false,
  );

  const codeBanque =
    type === "RIB"
      ? /^\d{5}$/.test(rib.codeBanque)
        ? rib.codeBanque
        : undefined
      : type === "IBAN"
        ? extraireCodeBanqueIban(iban)
        : undefined;
  const etablissement = codeBanque
    ? etablissementsParCode.get(codeBanque)
    : undefined;

  // Le nom de l'établissement reconnu est pré-rempli, sans écraser un nom saisi par l'usager
  const nomPreRempli = useRef<string | null>(null);

  // Les coordonnées saisies se rapportent au fichier précédent : le formulaire est réinitialisé à chaque changement
  const changerFichier = (nouveauFichier: File) => {
    if (fichierRib) {
      formulaire.reset(valeursInitiales(dossier));
      nomPreRempli.current = null;
    }
    setFichierRib(nouveauFichier);
    setChangementFichier(false);
  };
  useEffect(() => {
    if (!etablissement) {
      return;
    }

    const nomActuel = formulaire.getFieldValue("nomBanque").trim();
    if (nomActuel === "" || nomActuel === nomPreRempli.current) {
      formulaire.setFieldValue("nomBanque", etablissement.nom);
      nomPreRempli.current = etablissement.nom;
    }
  }, [etablissement, formulaire]);

  const avertissement =
    type === "RIB" && estRibComplet(rib) && !estCleRibValide(rib)
      ? "La clé RIB ne correspond pas au code banque, au code guichet et au numéro de compte saisis."
      : type === "IBAN" &&
          ibanQuitte &&
          iban.trim() !== "" &&
          !estIbanValide(iban)
        ? "Cet IBAN ne semble pas valide (format ou clé de contrôle)."
        : null;

  return (
    <form
      onSubmit={(e) => {
        e.preventDefault();
        e.stopPropagation();
        void formulaire.handleSubmit();
      }}
    >
      {!fichierRib ? (
        <>
          <p>
            Téléversez votre relevé d'identité bancaire (RIB) : il sera transmis
            au service en charge du versement de l'indemnité. Vous saisirez
            ensuite les coordonnées qui y figurent.
          </p>
          <SelecteurFichierRib selectionner={changerFichier} />
        </>
      ) : (
        <>
          <p>
            Saisissez les coordonnées figurant sur votre RIB : celles du compte
            bancaire sur lequel l'indemnité vous sera versée.
          </p>

          <div className="fr-grid-row fr-grid-row--gutters">
            <div className="fr-col-12 fr-col-lg-6">
              {changementFichier && (
                <SelecteurFichierRib
                  selectionner={changerFichier}
                  annuler={() => setChangementFichier(false)}
                />
              )}
              <p className="fr-text--sm fr-mb-1w">
                Votre RIB : <b>{fichierRib.name}</b>
              </p>
              <div style={{ position: "relative" }}>
                <div style={{ maxHeight: "60vh", overflow: "auto" }}>
                  <PrevisualiserFichier fichier={fichierRib} />
                </div>
                {!changementFichier && (
                  <Button
                    size="small"
                    priority="secondary"
                    iconId="fr-icon-upload-line"
                    nativeButtonProps={{ type: "button" }}
                    onClick={() => setChangementFichier(true)}
                    style={{
                      position: "absolute",
                      top: "0.5rem",
                      right: "0.5rem",
                      backgroundColor: "var(--background-default-grey)",
                    }}
                  >
                    Changer de fichier
                  </Button>
                )}
              </div>
            </div>

            <div className="fr-col-12 fr-col-lg-6">
              <formulaire.Field
                name="type"
                children={(champ) => (
                  <FormRadioButtons
                    legend="Vous disposez :"
                    orientation="horizontal"
                    estRequis={true}
                    champ={champ}
                    options={[
                      {
                        label: "d'un RIB",
                        hintText:
                          "Code banque, code guichet, numéro de compte et clé",
                        nativeInputProps: {
                          value: "RIB",
                          checked: champ.state.value === "RIB",
                          onChange: () => champ.handleChange("RIB"),
                        },
                      },
                      {
                        label: "d'un IBAN",
                        hintText: "Commençant par 2 lettres, ex : FR76…",
                        nativeInputProps: {
                          value: "IBAN",
                          checked: champ.state.value === "IBAN",
                          onChange: () => champ.handleChange("IBAN"),
                        },
                      },
                    ]}
                  />
                )}
              />

              {type === "RIB" && (
                <formulaire.Field
                  name="rib"
                  children={(champ) => (
                    <ChampsSegmentes
                      className="fr-col-12"
                      legende="Relevé d'identité bancaire"
                      description="Vous pouvez coller votre RIB complet dans le premier champ"
                      estRequis={true}
                      segments={[
                        {
                          label: "Code banque",
                          longueur: LONGUEURS_RIB.codeBanque,
                          inputMode: "numeric",
                          className: "fr-col-md-3 fr-col-6",
                        },
                        {
                          label: "Code guichet",
                          longueur: LONGUEURS_RIB.codeGuichet,
                          inputMode: "numeric",
                          className: "fr-col-md-3 fr-col-6",
                        },
                        {
                          label: "Numéro de compte",
                          longueur: LONGUEURS_RIB.numeroCompte,
                          className: "fr-col-md-4 fr-col-10",
                        },
                        {
                          label: "Clé RIB",
                          longueur: LONGUEURS_RIB.cleRib,
                          inputMode: "numeric",
                          className: "fr-col-md-2 fr-col-2",
                        },
                      ]}
                      valeurs={CHAMPS_RIB.map((nom) => champ.state.value[nom])}
                      onChange={(valeurs) =>
                        champ.handleChange(
                          Object.fromEntries(
                            CHAMPS_RIB.map((nom, index) => [
                              nom,
                              valeurs[index],
                            ]),
                          ) as ChampsRib,
                        )
                      }
                      onBlur={champ.handleBlur}
                      filtrer={(saisie) =>
                        saisie.replace(/[^0-9A-Za-z]/g, "").toUpperCase()
                      }
                      erreur={
                        champ.state.meta.isValid
                          ? undefined
                          : champ.state.meta.errors.at(0)?.message
                      }
                    />
                  )}
                />
              )}

              {type === "IBAN" && (
                <formulaire.Field
                  name="iban"
                  children={(champ) => (
                    <FormInput
                      label="IBAN"
                      hintText="Exemple : FR76 1234 5678 9012 3456 7890 189"
                      estRequis={true}
                      champ={champ}
                      nativeInputProps={{
                        maxLength: 42,
                        autoComplete: "off",
                        spellCheck: false,
                        value: champ.state.value,
                        onChange: (e) =>
                          champ.handleChange(e.target.value.toUpperCase()),
                        onBlur: champ.handleBlur,
                      }}
                    />
                  )}
                />
              )}

              {avertissement && (
                <Alert
                  className="fr-mb-3w"
                  severity="warning"
                  small
                  description={`${avertissement} Vérifiez votre saisie : vous pouvez néanmoins continuer, vos coordonnées seront contrôlées par nos équipes.`}
                />
              )}

              {type !== "" && (
                <>
                  <div className="fr-grid-row fr-grid-row--gutters fr-grid-row--bottom">
                    <div className="fr-col-12">
                      <div
                        style={{
                          display: "flex",
                          gap: "1rem",
                          alignItems: "flex-end",
                        }}
                      >
                        <div className="fr-mb-3w" style={{ flexShrink: 0 }}>
                          <LogoEtablissement etablissement={etablissement} />
                        </div>
                        <div style={{ flexGrow: 1 }}>
                          <formulaire.Field
                            name="nomBanque"
                            children={(champ) => (
                              <FormInput
                                label="Établissement bancaire"
                                hintText={
                                  etablissement
                                    ? "Reconnu d'après le code banque"
                                    : "Nom de votre banque"
                                }
                                estRequis={true}
                                champ={champ}
                                nativeInputProps={{
                                  maxLength: 255,
                                  value: champ.state.value,
                                  onChange: (e) =>
                                    champ.handleChange(e.target.value),
                                  onBlur: champ.handleBlur,
                                }}
                              />
                            )}
                          />
                        </div>
                      </div>
                    </div>
                    <div className="fr-col-12">
                      <formulaire.Field
                        name="estCompteCarpa"
                        children={(champ) => (
                          <FormRadioButtons
                            legend="S'agit-il d'un compte avocat (CARPA) ?"
                            hintText="Le compte de la caisse des règlements pécuniaires des avocats (CARPA), si l'indemnité doit être versée à votre avocat"
                            orientation="horizontal"
                            estRequis={true}
                            champ={champ}
                            options={(["non", "oui"] as const).map((choix) => ({
                              label: choix === "oui" ? "Oui" : "Non",
                              nativeInputProps: {
                                value: choix,
                                checked: champ.state.value === choix,
                                onChange: () => {
                                  choisirCompteCarpa(choix);
                                  champ.handleChange(choix);
                                },
                              },
                            }))}
                          />
                        )}
                      />
                    </div>
                    {estCompteCarpa === "oui" && (
                      <div className="fr-col-12">
                        <formulaire.Field
                          name="nomAvocat"
                          children={(champ) => (
                            <FormInput
                              label="Nom de votre avocat"
                              hintText="Prénom et nom, exemple : Me Marie DURAND"
                              estRequis={true}
                              champ={champ}
                              nativeInputProps={{
                                maxLength: 255,
                                value: champ.state.value,
                                onChange: (e) =>
                                  champ.handleChange(e.target.value),
                                onBlur: champ.handleBlur,
                              }}
                            />
                          )}
                        />
                      </div>
                    )}
                    <div className="fr-col-12">
                      <formulaire.Field
                        name="titulaireDuCompte"
                        children={(champ) => (
                          <FormInput
                            label="Titulaire du compte"
                            hintText={
                              estCompteCarpa === "oui"
                                ? "Tel qu'il figure sur le RIB, exemple : CARPA de Paris"
                                : "Tel qu'il figure sur votre relevé bancaire"
                            }
                            estRequis={true}
                            champ={champ}
                            nativeInputProps={{
                              maxLength: 255,
                              value: champ.state.value,
                              onChange: (e) =>
                                champ.handleChange(e.target.value),
                              onBlur: champ.handleBlur,
                            }}
                          />
                        )}
                      />
                    </div>
                  </div>
                </>
              )}
            </div>
          </div>
        </>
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
            disabled: !fichierRib,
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
