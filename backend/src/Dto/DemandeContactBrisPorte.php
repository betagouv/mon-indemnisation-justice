<?php

namespace MonIndemnisationJustice\Dto;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Demande de contact d'un usager victime d'un bris de porte, envoyée depuis le formulaire public « Nous contacter ».
 */
class DemandeContactBrisPorte
{
    /**
     * Format d'un numéro de téléphone français, partagé entre la validation serveur et l'attribut HTML `pattern`.
     */
    public const string MOTIF_TELEPHONE = '(\+33|0)\s?[1-9]([\s.\-]?\d{2}){4}';
    public const string MESSAGE_FORMAT_TELEPHONE = 'Le numéro de téléphone doit être au format 01 22 33 44 55 ou +33 1 22 33 44 55';

    #[Assert\NotBlank(message: "Veuillez saisir la date de l'intervention")]
    #[Assert\LessThanOrEqual('today', message: "La date de l'intervention ne peut pas être dans le futur")]
    public ?\DateTimeImmutable $dateIntervention = null;

    #[Assert\NotBlank(message: "Veuillez saisir l'adresse de l'intervention")]
    #[Assert\Length(max: 255, maxMessage: "L'adresse ne doit pas dépasser {{ limit }} caractères")]
    public string $adresseIntervention = '';

    #[Assert\NotBlank(message: 'Veuillez saisir votre nom')]
    #[Assert\Length(max: 100, maxMessage: 'Votre nom ne doit pas dépasser {{ limit }} caractères')]
    public string $nom = '';

    #[Assert\NotBlank(message: 'Veuillez saisir votre prénom')]
    #[Assert\Length(max: 100, maxMessage: 'Votre prénom ne doit pas dépasser {{ limit }} caractères')]
    public string $prenom = '';

    #[Assert\NotBlank(message: 'Veuillez saisir votre adresse électronique')]
    #[Assert\Email(message: "L'adresse électronique n'est pas valide")]
    public string $courriel = '';

    #[Assert\NotBlank(message: 'Veuillez saisir votre numéro de téléphone')]
    #[Assert\Regex('/^'.self::MOTIF_TELEPHONE.'$/', message: self::MESSAGE_FORMAT_TELEPHONE)]
    public string $telephone = '';

    #[Assert\NotBlank(message: 'Veuillez expliquer ce qui s\'est passé')]
    #[Assert\Length(
        min: 20,
        max: 5000,
        minMessage: 'Votre message doit contenir au moins {{ limit }} caractères',
        maxMessage: 'Votre message ne doit pas dépasser {{ limit }} caractères',
    )]
    public string $message = '';
}
