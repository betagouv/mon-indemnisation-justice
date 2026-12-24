<?php

namespace MonIndemnisationJustice\Api\Public\Dysfonctionnement\Input;

use MonIndemnisationJustice\Enum\ProfilInscription;
use MonIndemnisationJustice\Validation\Constraint\UniqueRequerantCourriel;
use Symfony\Component\Validator\Constraints as Assert;

class InscriptionUsagerInput
{
    #[Assert\NotNull(message: 'Le profil est requis')]
    public ?ProfilInscription $profil = null;

    #[Assert\NotBlank(message: "L'adresse email est requise")]
    #[Assert\Email(message: "L'adresse email n'est pas valide")]
    #[UniqueRequerantCourriel]
    public string $courriel = '';

    #[Assert\Length(min: 12, minMessage: 'Le mot de passe doit contenir au moins 12 caractères')]
    #[Assert\Regex('/[^a-zA-Z0-9]/', message: 'Le mot de passe doit contenir au moins 1 caractère spécial')]
    #[Assert\Regex('/\d/', message: 'Le mot de passe doit contenir au moins 1 chiffre')]
    public string $motDePasse = '';

    #[Assert\EqualTo(propertyPath: 'motDePasse', message: 'Les deux mots de passe doivent être identiques')]
    public string $confirmation = '';

    #[Assert\IsTrue(message: "Vous devez accepter les conditions générales d'utilisation")]
    public bool $cguOk = false;
}
