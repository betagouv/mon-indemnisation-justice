<?php

declare(strict_types=1);

namespace MonIndemnisationJustice\Forms\Type;

use MonIndemnisationJustice\Validator\Altcha;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Champ anti-robots ALTCHA, non mappé : rendu sous forme de widget `<altcha-widget>` (bloc `altcha_widget` du thème
 * `form/dsfr.html.twig`), qui soumet lui-même la solution du challenge sous le nom du champ.
 *
 * Le script du widget doit être chargé par la page : `{{ include('form/_altcha.html.twig') }}`.
 */
class AltchaType extends AbstractType
{
    public function __construct(
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'mapped' => false,
            'label' => 'Vérification anti-robot',
            'constraints' => [new Altcha()],
            'compound' => false,
            'error_bubbling' => false,
        ]);
    }

    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        $view->vars['url_challenge'] = $this->urlGenerator->generate('api_public_altcha_challenge');
        $view->vars['message_validation'] = Altcha::MESSAGE;
    }

    public function getBlockPrefix(): string
    {
        return 'altcha';
    }
}
