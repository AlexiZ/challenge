<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * "Un problème ?" widget. url, referrer and viewport are filled by assets/js/support-widget.js
 * so the report says where the user was without asking them.
 */
class SupportReportType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('email', EmailType::class, [
                'label' => 'Votre adresse email',
                'constraints' => [new Assert\NotBlank(), new Assert\Email()],
            ])
            ->add('message', TextareaType::class, [
                'label' => 'Que se passe-t-il ?',
                'attr' => ['rows' => 5, 'placeholder' => 'Décrivez ce que vous essayiez de faire et ce qui s\'est passé.'],
                'constraints' => [new Assert\NotBlank(), new Assert\Length(max: 5000)],
            ])
            ->add('screenshot', FileType::class, [
                'label' => 'Capture d\'écran (facultatif)',
                'required' => false,
                'attr' => ['accept' => 'image/*'],
                'help' => 'Vous pouvez joindre une capture d\'écran faite avec votre téléphone ou votre ordinateur (5 Mo maximum).',
                'constraints' => [new Assert\Image(maxSize: '5M')],
            ])
            // Honeypot: hidden from humans in CSS, bots fill it in.
            ->add('website', TextType::class, [
                'required' => false,
                'label' => 'Site web',
                'attr' => ['tabindex' => '-1', 'autocomplete' => 'off'],
            ]);

        foreach (['url', 'referrer', 'viewport'] as $field) {
            $builder->add($field, HiddenType::class, ['constraints' => [new Assert\Length(max: 2000)]]);
        }
    }
}
