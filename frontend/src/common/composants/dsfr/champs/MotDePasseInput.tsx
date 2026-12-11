import { fr } from "@codegouvfr/react-dsfr";
import { Button } from "@codegouvfr/react-dsfr/Button";
import { cx } from "@codegouvfr/react-dsfr/tools/cx";
import React, {
  type DetailedHTMLProps,
  type InputHTMLAttributes,
  type ReactNode,
  useId,
  useState,
} from "react";

export type RegleMotDePasse = {
  label: string;
  test: (motDePasse: string) => boolean;
};

/** Sévérité d'un message du champ, au sens des classes DSFR `fr-message--*` */
type SeveriteMessage = "info" | "valid" | "error";

/**
 * Sévérité d'une règle pour le mot de passe saisi : en information tant que rien n'est saisi, puis respectée ou violée.
 */
export const severiteRegle = (
  regle: RegleMotDePasse,
  motDePasse: string,
): SeveriteMessage =>
  motDePasse === "" ? "info" : regle.test(motDePasse) ? "valid" : "error";

export type MotDePasseInputProps = {
  label: ReactNode;
  hintText?: ReactNode;
  id?: string;
  className?: string;
  /** Règles affichées sous le champ, dont l'état est réévalué à chaque saisie */
  regles?: RegleMotDePasse[];
  /** Introduction de la liste des règles */
  messagesHint?: ReactNode;
  /** Erreur propre au champ (ex : confirmation différente du mot de passe) */
  erreur?: ReactNode;
  /** Props transmises à l'`<input />` : le champ est contrôlé via `value` et `onChange` */
  nativeInputProps?: Omit<
    DetailedHTMLProps<InputHTMLAttributes<HTMLInputElement>, HTMLInputElement>,
    "type"
  >;
};

/**
 * Champ de saisie de mot de passe du DSFR, dont la valeur peut être révélée via un bouton « œil ».
 *
 * Contrairement au `PasswordInput` de react-dsfr (case à cocher « Afficher »), la bascule se fait par une icône
 * accolée au champ. Les éventuelles règles sont affichées en information tant que le champ est vide, puis en succès ou
 * en erreur selon qu'elles sont respectées ou non.
 */
export const MotDePasseInput = ({
  label,
  hintText,
  id,
  className,
  regles = [],
  messagesHint = "Votre mot de passe doit contenir :",
  erreur,
  nativeInputProps = {},
}: MotDePasseInputProps) => {
  const idParDefaut = useId();
  const idChamp = id ?? nativeInputProps.id ?? `mot-de-passe-${idParDefaut}`;
  const idMessages = `${idChamp}-messages`;

  const [revele, setRevele] = useState(false);

  const valeur = String(nativeInputProps.value ?? "");
  const severites = regles.map((regle) => severiteRegle(regle, valeur));
  const enErreur = !!erreur || severites.includes("error");

  return (
    <div
      className={cx(
        fr.cx("fr-input-group", enErreur && "fr-input-group--error"),
        className,
      )}
    >
      <div className={fr.cx("fr-password")}>
        <label className={fr.cx("fr-label")} htmlFor={idChamp}>
          {label}
          {hintText && (
            <span className={fr.cx("fr-hint-text")}>{hintText}</span>
          )}
        </label>
        <div className={fr.cx("fr-input-wrap", "fr-input-wrap--addon")}>
          <input
            {...nativeInputProps}
            id={idChamp}
            className={fr.cx(
              "fr-password__input",
              "fr-input",
              enErreur && "fr-input--error",
            )}
            type={revele ? "text" : "password"}
            aria-describedby={idMessages}
            aria-invalid={enErreur || undefined}
          />
          <Button
            type="button"
            priority="tertiary"
            iconId={revele ? "fr-icon-eye-off-line" : "fr-icon-eye-line"}
            title={
              revele ? "Masquer le mot de passe" : "Afficher le mot de passe"
            }
            nativeButtonProps={{
              "aria-pressed": revele,
              "aria-controls": idChamp,
            }}
            onClick={() => setRevele(!revele)}
          />
        </div>
        <div
          id={idMessages}
          className={fr.cx("fr-messages-group")}
          aria-live="polite"
        >
          {regles.length > 0 && messagesHint && (
            <p className={fr.cx("fr-message")}>{messagesHint}</p>
          )}
          {regles.map((regle, i) => (
            <p
              key={regle.label}
              className={cx(fr.cx("fr-message"), `fr-message--${severites[i]}`)}
            >
              {regle.label}
            </p>
          ))}
          {erreur && (
            <p className={fr.cx("fr-message", "fr-message--error")}>{erreur}</p>
          )}
        </div>
      </div>
    </div>
  );
};
