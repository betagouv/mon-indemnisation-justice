<?php

namespace MonIndemnisationJustice\Forms;

use MonIndemnisationJustice\Dto\ActivationCompteBrisPorte;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ActivationCompteBrisPorteType extends AbstractType
{
    public function getBlockPrefix(): string
    {
        return '';
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ActivationCompteBrisPorte::class,
            'csrf_protection' => true,
            'csrf_field_name' => '_token',
            'csrf_token_id' => self::class,
            // La case des CGU est envoyée par le formulaire mais n'est vérifiée que côté navigateur
            'allow_extra_fields' => true,
        ]);
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('motDePasse', PasswordType::class, ['empty_data' => ''])
            ->add('confirmation', PasswordType::class, ['empty_data' => '']);
    }
}
