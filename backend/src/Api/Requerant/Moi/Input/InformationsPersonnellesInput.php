<?php

namespace MonIndemnisationJustice\Api\Requerant\Moi\Input;

use MonIndemnisationJustice\Entity\Civilite;
use Symfony\Component\Validator\Constraints as Assert;

class InformationsPersonnellesInput
{
    private const string REGEX_TELEPHONE = '/^[0-9][0-9 .\-]{4,18}[0-9]$/';

    public function __construct(
        #[Assert\NotNull(message: 'La civilité est requise')]
        public ?Civilite $civilite = null,
        #[Assert\NotBlank(message: 'Le nom de naissance est requis', normalizer: 'trim')]
        #[Assert\Length(max: 255)]
        public ?string $nomNaissance = null,
        #[Assert\Length(max: 255)]
        public ?string $nomUsage = null,
        #[Assert\NotBlank(message: 'Le prénom est requis', normalizer: 'trim')]
        #[Assert\Length(max: 255)]
        public ?string $prenoms = null,
        #[Assert\Regex(pattern: self::REGEX_TELEPHONE, message: 'Le numéro de mobile est invalide')]
        public ?string $telephone = null,
        #[Assert\Regex(pattern: '/^\+[0-9]{1,4}$/', message: "L'indicatif est invalide (exemple : +33)")]
        public ?string $indicatifTelephone = null,
        #[Assert\Regex(pattern: self::REGEX_TELEPHONE, message: 'Le numéro de téléphone fixe est invalide')]
        public ?string $telephoneFixe = null,
    ) {
    }
}
