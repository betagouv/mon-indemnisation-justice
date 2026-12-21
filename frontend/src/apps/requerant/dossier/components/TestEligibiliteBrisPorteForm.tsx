import { Alert } from "@codegouvfr/react-dsfr/Alert";
import ButtonsGroup from "@codegouvfr/react-dsfr/ButtonsGroup";
import CallOut from "@codegouvfr/react-dsfr/CallOut";
import { RadioButtons } from "@codegouvfr/react-dsfr/RadioButtons";
import { useWindowInnerSize } from "@codegouvfr/react-dsfr/tools/useWindowInnerSize";
import Tooltip from "@codegouvfr/react-dsfr/Tooltip";
import { useBreakpointsValuesPx } from "@codegouvfr/react-dsfr/useBreakpointsValuesPx";
import { useForm, useSelector } from "@tanstack/react-form";
import React, { useEffect, useMemo, useRef, useState } from "react";

type RapportAuLogementType =
  "proprietaire" | "locataire" | "bailleur" | "bailleur_social";

export type ReponsesTestEligibilite = {
  rapportAuLogement: RapportAuLogementType | null;
  estVise: boolean | null;
  estHebergeant: boolean | null;
  aContacteAssurance: boolean | null;
  aContacteBailleur: boolean | null;
};

type Question = keyof ReponsesTestEligibilite;

/** Ordre d'apparition des questions : modifier une réponse réinitialise toutes les suivantes. */
const questions: Question[] = [
  "rapportAuLogement",
  "estVise",
  "estHebergeant",
  "aContacteAssurance",
  "aContacteBailleur",
];

export type DecisionEligibilite = "eligible" | "incomplet" | "vise" | "heberge";

type Etape = Question | "decision";

/**
 * Chaque question s'affiche si sa précédente a une réponse.
 *
 * @param question
 * @param reponses
 */
export const estQuestionVisible = (
  question: Question,
  reponses: ReponsesTestEligibilite,
): boolean => {
  switch (question) {
    case "rapportAuLogement":
      return true;
    case "estVise":
      return reponses.rapportAuLogement !== null;
    case "estHebergeant":
      return reponses.estVise === false;
    case "aContacteAssurance":
      return reponses.estHebergeant === false;
    case "aContacteBailleur":
      return (
        reponses.aContacteAssurance !== null &&
        reponses.rapportAuLogement === "locataire"
      );
  }
};

export const calculerDecision = (
  reponses: ReponsesTestEligibilite,
): DecisionEligibilite | null => {
  if (reponses.estVise === true) {
    return "vise";
  }
  if (reponses.estHebergeant === true) {
    return "heberge";
  }
  if (reponses.aContacteAssurance === null) {
    return null;
  }
  if (reponses.rapportAuLogement === "locataire") {
    if (reponses.aContacteBailleur === null) {
      return null;
    }
    return reponses.aContacteAssurance && reponses.aContacteBailleur
      ? "eligible"
      : "incomplet";
  }
  return reponses.aContacteAssurance ? "eligible" : "incomplet";
};

const calculerDerniereEtape = (reponses: ReponsesTestEligibilite): Etape =>
  calculerDecision(reponses) !== null
    ? "decision"
    : (questions.filter((q) => estQuestionVisible(q, reponses)).at(-1) ??
      "rapportAuLogement");

type ChampOuiNon = {
  name: string;
  state: { value: boolean | null };
  handleChange: (valeur: boolean) => void;
};

const optionsOuiNon = (champ: ChampOuiNon) =>
  [
    { label: "Oui", valeur: true },
    { label: "Non", valeur: false },
  ].map(({ label, valeur }) => ({
    label,
    nativeInputProps: {
      name: champ.name,
      value: String(valeur),
      checked: champ.state.value === valeur,
      onChange: () => champ.handleChange(valeur),
    },
  }));

const LibellesRapportAuLogement: Record<RapportAuLogementType, string> = {
  proprietaire: "Propriétaire occupant",
  locataire: "Locataire",
  bailleur: "Propriétaire bailleur",
  bailleur_social: "Bailleur social",
};

const reponsesVides: ReponsesTestEligibilite = {
  rapportAuLogement: null,
  estVise: null,
  estHebergeant: null,
  aContacteAssurance: null,
  aContacteBailleur: null,
};

// --- Persistance en sessionStorage ---

/**
 * Clé propre à ce formulaire : le `sessionStorage` est partagé avec d'autres composants, qui
 * utilisent chacun leur propre clé.
 */
const cleSessionStorage = "test_eligibilite_bris_porte";

const estReponseValide = (question: Question, valeur: unknown): boolean =>
  question === "rapportAuLogement"
    ? typeof valeur === "string" && Object.hasOwn(LibellesRapportAuLogement, valeur)
    : typeof valeur === "boolean";

/**
 * Charger les réponses aux questions en veillant à ce qu'une question ne puisse avoir une réponse que si elle est active,
 * i.e. si la question qui la précède a été répondue.
 */
const chargerReponses = (): ReponsesTestEligibilite => {
  let brut: Record<string, unknown>;
  try {
    brut = JSON.parse(sessionStorage.getItem(cleSessionStorage) ?? "{}") ?? {};
  } catch {
    return reponsesVides;
  }

  // N'affecter les réponses que si elles peuvent avoir été répondues
  return questions.reduce<ReponsesTestEligibilite>(
    (reponses, question) =>
      estQuestionVisible(question, reponses) &&
      estReponseValide(question, brut[question])
        ? { ...reponses, [question]: brut[question] }
        : reponses,
    reponsesVides,
  );
};

const sauvegarderReponses = (reponses: ReponsesTestEligibilite): void => {
  try {
    sessionStorage.setItem(cleSessionStorage, JSON.stringify(reponses));
  } catch {
    // `sessionStorage` indisponible ou plein : le formulaire reste utilisable sans persistance
  }
};

export const TestEligibiliteBrisPorteForm = () => {
  const [reponsesSauvegardees] = useState(chargerReponses);

  const formulaire = useForm({
    defaultValues: reponsesSauvegardees,
  });

  const reponses = useSelector(formulaire.store, (state) => state.values);

  // Sauvegarde à chaque changement, réinitialisations comprises
  useEffect(() => sauvegarderReponses(reponses), [reponses]);
  const decision = calculerDecision(reponses);
  const derniereEtape = calculerDerniereEtape(reponses);

  // Le défilement n'est déclenché que par une action de l'usager (pas au premier affichage)
  const refsEtapes = useRef<Partial<Record<Etape, HTMLDivElement | null>>>({});
  const defilementEnAttente = useRef(false);

  useEffect(() => {
    if (!defilementEnAttente.current) {
      return;
    }
    defilementEnAttente.current = false;
    refsEtapes.current[derniereEtape]?.scrollIntoView({
      behavior: "smooth",
      block: "start",
    });
  }, [reponses, derniereEtape]);

  const refEtape = (etape: Etape) => (element: HTMLDivElement | null) => {
    refsEtapes.current[etape] = element;
  };

  /** Réinitialise les réponses aux questions qui suivent `question`. */
  const reinitialiserQuestionsSuivantes = (question: Question) => {
    questions
      .slice(questions.indexOf(question) + 1)
      .forEach((suivante) => formulaire.setFieldValue(suivante, null));
    defilementEnAttente.current = true;
  };

  const recommencer = () => {
    // Les valeurs par défaut étant celles restaurées, on réinitialise explicitement à vide
    formulaire.reset(reponsesVides);
    defilementEnAttente.current = true;
  };

  const { breakpointsValues } = useBreakpointsValuesPx();
  const { windowInnerWidth } = useWindowInnerSize();
  const isMobile = useMemo(
    () => windowInnerWidth < breakpointsValues.sm,
    [windowInnerWidth, breakpointsValues],
  );

  const estBailleur = reponses.rapportAuLogement === "bailleur";

  return (
    <form
      name="eligibilite-test-form"
      noValidate
      onSubmit={(e) => e.preventDefault()}
    >
      <CallOut title="Avant de remplir le questionnaire">
        Il est important de noter que la victime d’un dommage ne peut obtenir
        des indemnisations distinctes en réparation du même préjudice. Afin de
        garantir{" "}
        <Tooltip
          title="En vertu du principe de réparation intégrale du préjudice sans
              perte ni profit, la victime d'un dommage ne peut obtenir deux
              indemnisations distinctes en réparation du même préjudice (Cour de
              cassation, civile, Chambre civile 2, 16 décembre 2021, 19-11.294,
              Inédit ; Cour de cassation, civile, Chambre civile 2, 9 février
              2023, 21-21.217, Publié au bulletin)"
          kind="hover"
        >
          <a className="fr-link" href="#">
            le respect de ce principe
          </a>
        </Tooltip>{" "}
        et vérifier votre éligibilité à l'indemnisation, vous devez répondre aux
        questions suivantes.
      </CallOut>

      <div className="fr-col-12" ref={refEtape("rapportAuLogement")}>
        <formulaire.Field
          name="rapportAuLogement"
          listeners={{
            onChange: () =>
              reinitialiserQuestionsSuivantes("rapportAuLogement"),
          }}
        >
          {(champ) => (
            <RadioButtons
              legend="Quel est votre statut par rapport au logement ayant subi le bris de porte ?"
              orientation={isMobile ? "vertical" : "horizontal"}
              options={(
                Object.entries(LibellesRapportAuLogement) as [
                  RapportAuLogementType,
                  string,
                ][]
              ).map(([valeur, label]) => ({
                label,
                nativeInputProps: {
                  name: champ.name,
                  value: valeur,
                  checked: champ.state.value === valeur,
                  onChange: () => champ.handleChange(valeur),
                },
              }))}
            />
          )}
        </formulaire.Field>
      </div>

      {estQuestionVisible("estVise", reponses) && (
        <div className="fr-col-12" ref={refEtape("estVise")}>
          <formulaire.Field
            name="estVise"
            listeners={{
              onChange: () => reinitialiserQuestionsSuivantes("estVise"),
            }}
          >
            {(champ) => (
              <RadioButtons
                legend={
                  <>
                    {estBailleur
                      ? "Est-ce que votre locataire était la personne recherchée par"
                      : "Étiez-vous la personne recherchée par"}{" "}
                    <Tooltip
                      title="La police judiciaire est chargée de constater les infractions
                  pénales, d'en rassembler les preuves, d'en rechercher les auteurs
                  et complices afin de les interpeller et de les déférer à
                  l'autorité judiciaire"
                      kind="hover"
                    >
                      <a
                        className="fr-link"
                        aria-describedby="tooltip-force-de-l-ordre"
                        id="link-force-de-l-ordre"
                        href="#"
                      >
                        les forces de l'ordre
                      </a>
                    </Tooltip>{" "}
                    lors de leur intervention ?
                  </>
                }
                orientation="horizontal"
                options={optionsOuiNon(champ)}
              />
            )}
          </formulaire.Field>
        </div>
      )}

      {estQuestionVisible("estHebergeant", reponses) && (
        <div className="fr-col-12" ref={refEtape("estHebergeant")}>
          <formulaire.Field
            name="estHebergeant"
            listeners={{
              onChange: () => reinitialiserQuestionsSuivantes("estHebergeant"),
            }}
          >
            {(champ) => (
              <RadioButtons
                legend={
                  estBailleur
                    ? "Est-ce que la personne recherchée par les forces de l'ordre est hébergée par votre locataire ou est son sous-locataire ?"
                    : "Est-ce que la personne recherchée par les forces de l'ordre réside ou est hébergée à votre domicile ?"
                }
                orientation="horizontal"
                options={optionsOuiNon(champ)}
              />
            )}
          </formulaire.Field>
        </div>
      )}

      {estQuestionVisible("aContacteAssurance", reponses) && (
        <div className="fr-col-12" ref={refEtape("aContacteAssurance")}>
          <formulaire.Field
            name="aContacteAssurance"
            listeners={{
              onChange: () =>
                reinitialiserQuestionsSuivantes("aContacteAssurance"),
            }}
          >
            {(champ) => (
              <RadioButtons
                legend="Avez-vous pris contact avec votre assurance et obtenu une attestation de non prise en charge du sinistre ?"
                orientation="horizontal"
                options={optionsOuiNon(champ)}
              />
            )}
          </formulaire.Field>
        </div>
      )}

      {estQuestionVisible("aContacteBailleur", reponses) && (
        <div className="fr-col-12" ref={refEtape("aContacteBailleur")}>
          <formulaire.Field
            name="aContacteBailleur"
            listeners={{
              onChange: () =>
                reinitialiserQuestionsSuivantes("aContacteBailleur"),
            }}
          >
            {(champ) => (
              <RadioButtons
                legend="Avez-vous pris contact avec votre bailleur et obtenu une attestation de non prise en charge des réparations ?"
                orientation="horizontal"
                options={optionsOuiNon(champ)}
              />
            )}
          </formulaire.Field>
        </div>
      )}

      {/* Décision (informative, simulée côté client) */}
      {decision !== null && (
        <div ref={refEtape("decision")}>
          {decision === "eligible" && (
            <Alert
              severity="success"
              title="Vous êtes éligible à l’indemnisation"
              description={
                <p>Vous pouvez déposer votre demande d’indemnisation.</p>
              }
            />
          )}

          {decision === "incomplet" && (
            <Alert
              severity="warning"
              title={<>Votre dossier est incomplet</>}
              description={
                <>
                  {reponses.aContacteAssurance === false ? (
                    <>
                      <p>
                        Avant de déposer votre demande d'indemnisation,{" "}
                        <b>
                          merci de vous rapprocher de votre assurance habitation
                          dès que possible
                        </b>
                        .
                      </p>
                      <p>
                        En cas de refus de prise en charge du sinistre, il est
                        important de demander une attestation de non prise en
                        charge.
                      </p>
                      {reponses.aContacteBailleur === false && (
                        <p>
                          De plus, nous vous recommandons de{" "}
                          <b>
                            prendre contact avec votre bailleur dès que possible
                          </b>
                          , pour obtenir une attestation de non prise en charge
                          des réparations
                        </p>
                      )}
                    </>
                  ) : (
                    <p>
                      Avant de déposer votre demande d'indemnisation, merci de{" "}
                      <b>
                        prendre contact avec votre bailleur dès que possible
                      </b>
                      , pour obtenir une attestation de non prise en charge des
                      réparations.
                    </p>
                  )}
                  <p>
                    Une fois tous les éléments rassemblés, vous pourrez déposer
                    votre demande.
                  </p>
                </>
              }
            />
          )}

          {decision === "vise" && (
            <Alert
              severity="error"
              title={
                <>
                  Vous n’êtes pas éligible à l’indemnisation, car vous étiez
                  concerné par l'opération de police judiciaire exécutée à votre
                  domicile
                  <sup>1</sup>.
                </>
              }
              description={
                <p>
                  Vous ne pouvez prétendre à une indemnisation que si les forces
                  de l'ordre ont commis une&nbsp;
                  <Tooltip
                    title={
                      <>
                        Constitue une faute lourde toute déficience caractérisée
                        par un fait ou une série de faits traduisant
                        l'inaptitude du service public de la justice à remplir
                        la mission dont il est investi (Cour de Cassation,
                        Assemblée plénière, du 23 février 2001, 99-16.165,
                        Publié au bulletin)
                      </>
                    }
                    kind="hover"
                  >
                    <a className="fr-link" href="#">
                      faute lourde
                    </a>
                  </Tooltip>
                  &nbsp;au cours de leur intervention. Il vous appartiendra de
                  prouver cette faute.
                </p>
              }
            />
          )}

          {decision === "heberge" && (
            <Alert
              className="fr-my-3w"
              severity="error"
              title={
                <>
                  Vous n’êtes pas éligible à l’indemnisation, car l’intervention
                  des forces de l’ordre visait une personne de votre domicile
                  <sup>1</sup>
                </>
              }
              description={
                <>
                  (1) Article 1735 du code civil :{" "}
                  <q>
                    Le preneur est tenu des dégradations et des pertes qui
                    arrivent par le fait des personnes de sa maison ou de ses
                    sous-locataires
                  </q>
                </>
              }
            />
          )}
        </div>
      )}

      <ButtonsGroup
        inlineLayoutWhen="always"
        alignment="right"
        buttons={[
          {
            priority: "tertiary no outline",
            linkProps: { href: "/" },
            children: "Revenir à la page d'accueil",
          },
          {
            priority: "secondary",
            type: "button",
            disabled: !decision,
            onClick: recommencer,
            children: "Recommencer",
          },
        ]}
      />
    </form>
  );
};
