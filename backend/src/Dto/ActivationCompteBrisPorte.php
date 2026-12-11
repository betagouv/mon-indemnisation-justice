<?php

namespace MonIndemnisationJustice\Dto;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Activation du compte d'un requérant invité suite à une déclaration de bris de porte par les FDO : ses informations
 * sont déjà connues (saisies par l'agent), seul un mot de passe est à définir.
 */
class ActivationCompteBrisPorte
{
    #[Assert\NotBlank(message: 'Veuillez saisir un mot de passe')]
    #[Assert\Length(min: 8, minMessage: 'Votre mot de passe doit contenir au moins 8 caractères')]
    #[Assert\Regex('/\d/', message: 'Votre mot de passe doit contenir au moins 1 chiffre')]
    #[Assert\Regex('/[^a-zA-Z0-9]/', message: 'Votre mot de passe doit contenir au moins 1 caractère spécial')]
    public string $motDePasse = '';

    #[Assert\Expression(expression: 'this.motDePasse == this.confirmation', message: 'Les deux mots de passe doivent être identiques')]
    public string $confirmation = '';
}
