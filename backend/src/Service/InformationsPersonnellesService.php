<?php

namespace MonIndemnisationJustice\Service;

use MonIndemnisationJustice\Api\Requerant\Moi\Input\InformationsPersonnellesInput;
use MonIndemnisationJustice\Entity\PersonnePhysique;
use MonIndemnisationJustice\Entity\Usager;

/**
 * Présente et enregistre les informations personnelles saisies par un usager à sa première connexion.
 */
class InformationsPersonnellesService
{
    /**
     * Informations de l'usager, pour préremplir son formulaire.
     *
     * @return array<string, mixed>
     */
    public function vue(Usager $usager): array
    {
        $personne = $usager->getPersonne();
        $personnePhysique = $personne->getPersonnePhysique();

        return [
            'civilite' => $personne->getCivilite()?->value,
            'nomNaissance' => $personne->getNomNaissance(),
            'nomUsage' => $personne->getNom() !== $personne->getNomNaissance() ? $personne->getNom() : null,
            'prenoms' => implode(' ', array_filter([
                $personne->getPrenom(),
                $personnePhysique?->getPrenom2(),
                $personnePhysique?->getPrenom3(),
            ])),
            'courriel' => $usager->getEmail(),
            'telephone' => $personne->getTelephone(),
            'indicatifTelephone' => $personne->getIndicatifTelephone(),
            'telephoneFixe' => $personne->getTelephoneFixe(),
            'estFranceConnect' => $usager->estFranceConnect(),
        ];
    }

    /**
     * Met à jour (sans flush) la personne de l'usager. Pour un compte FranceConnect, l'identité fournie par
     * FranceConnect n'est pas modifiable : seules les coordonnées le sont.
     */
    public function enregistrer(Usager $usager, InformationsPersonnellesInput $input): void
    {
        $personne = $usager->getPersonne();

        if (!$usager->estFranceConnect()) {
            $nomNaissance = trim($input->nomNaissance);
            $prenoms = preg_split('/\s+/', trim($input->prenoms), 3);

            $personne
                ->setCivilite($input->civilite)
                ->setNomNaissance($nomNaissance)
                ->setNom($this->nettoyer($input->nomUsage) ?? $nomNaissance)
                ->setPrenom($prenoms[0]);

            $personnePhysique = $personne->getPersonnePhysique();
            if (null === $personnePhysique) {
                $personnePhysique = new PersonnePhysique();
                $personne->ajouterPersonnePhysique($personnePhysique);
            }

            $personnePhysique
                ->setPrenom2($prenoms[1] ?? null)
                ->setPrenom3($prenoms[2] ?? null);
        }

        $personne
            ->setTelephone($this->nettoyer($input->telephone))
            ->setIndicatifTelephone($this->nettoyer($input->indicatifTelephone))
            ->setTelephoneFixe($this->nettoyer($input->telephoneFixe));
    }

    private function nettoyer(?string $valeur): ?string
    {
        $valeur = null === $valeur ? '' : trim($valeur);

        return '' === $valeur ? null : $valeur;
    }
}
