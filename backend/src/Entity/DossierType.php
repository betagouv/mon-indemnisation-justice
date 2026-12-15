<?php

namespace MonIndemnisationJustice\Entity;

enum DossierType: string
{
    case BRIS_PORTE = 'BRIS_PORTE';
    case DELAI_DERAISONNABLE = 'DELAI';
    case LOGEMENT_SOUS_SCELLE = 'SCELLE';

    /**
     * Retourne le type de dossier correspondant à la valeur donnée (insensible à la casse et aux espaces), ou `null`
     * si elle ne correspond à aucun type.
     */
    public static function depuis(string|self $valeur): ?self
    {
        return $valeur instanceof self ? $valeur : self::tryFrom(strtoupper(trim($valeur)));
    }

    /**
     * Retourne le code à 3 caractères utilisé dans le préfixe de référence d'un dossier.
     *
     * @return void
     */
    public function getCodeReference(): string
    {
        return match ($this) {
            self::BRIS_PORTE => 'BRI',
            self::DELAI_DERAISONNABLE => 'DEL',
            self::LOGEMENT_SOUS_SCELLE => 'SCE',
        };
    }
}
