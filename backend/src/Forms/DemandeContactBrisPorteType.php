<?php

namespace MonIndemnisationJustice\Forms;

use MonIndemnisationJustice\Dto\DemandeContactBrisPorte;
use MonIndemnisationJustice\Forms\Type\AltchaType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Formulaire « Nous contacter » des victimes de bris de porte. Les attributs HTML (`required`, `maxlength`, `pattern`,
 * `max`…) reprennent les contraintes du DTO pour permettre la validation native du navigateur.
 */
class DemandeContactBrisPorteType extends AbstractType
{
    public function getBlockPrefix(): string
    {
        return '';
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => DemandeContactBrisPorte::class,
            'csrf_protection' => true,
            'csrf_field_name' => '_token',
            'csrf_token_id' => self::class,
        ]);
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('dateIntervention', DateType::class, [
                'label' => "Date de l'intervention",
                'help' => 'Jour où les forces de l’ordre sont intervenue',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'attr' => ['max' => new \DateTimeImmutable()->format('Y-m-d')],
            ])
            ->add('adresseIntervention', TextType::class, [
                'label' => "Adresse de l'intervention",
                'help' => 'Indiquer l’adresse où les forces de l’ordre sont intervenues',
                'empty_data' => '',
                'attr' => ['maxlength' => 255, 'autocomplete' => 'street-address'],
            ])
            ->add('nom', TextType::class, [
                'label' => 'Nom',
                'empty_data' => '',
                'attr' => ['maxlength' => 100, 'autocomplete' => 'family-name'],
            ])
            ->add('prenom', TextType::class, [
                'label' => 'Prénom',
                'empty_data' => '',
                'attr' => ['maxlength' => 100, 'autocomplete' => 'given-name'],
            ])
            ->add('courriel', EmailType::class, [
                'label' => 'Adresse électronique',
                'empty_data' => '',
                'attr' => ['autocomplete' => 'email'],
            ])
            ->add('telephone', TelType::class, [
                'label' => 'Numéro de téléphone',
                'empty_data' => '',
                'attr' => [
                    'pattern' => DemandeContactBrisPorte::MOTIF_TELEPHONE,
                    'data-message-format' => DemandeContactBrisPorte::MESSAGE_FORMAT_TELEPHONE,
                    'autocomplete' => 'tel',
                ],
            ])
            ->add('message', TextareaType::class, [
                'label' => 'Expliquez-nous les faits',
                'empty_data' => '',
                'attr' => ['minlength' => 20, 'maxlength' => 5000, 'rows' => 8],
            ])
            ->add('altcha', AltchaType::class);
    }
}
