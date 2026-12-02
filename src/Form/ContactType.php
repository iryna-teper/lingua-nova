<?php

namespace App\Form;

use App\Entity\User;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

class ContactType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('recipient', EntityType::class, [
                'class' => User::class,
                'choices' => $options['admins'],
                'choice_label' => static fn (User $admin): string => sprintf(
                    '%s %s — %s',
                    $admin->getFirstName(),
                    $admin->getLastName(),
                    $admin->getEmail()
                ),
                'label' => 'Destinataire (administrateur)',
                'placeholder' => 'Choisissez un administrateur',
                'constraints' => [
                    new NotBlank(message: 'Veuillez sélectionner un administrateur destinataire.'),
                ],
            ])
            ->add('fullName', TextType::class, [
                'label' => 'Votre nom complet',
                'constraints' => [
                    new NotBlank(message: 'Veuillez indiquer votre nom.'),
                    new Length(
                        min: 2,
                        max: 100,
                        minMessage: 'Votre nom doit contenir au moins {{ limit }} caractères.'
                    ),
                ],
            ])
            ->add('email', EmailType::class, [
                'label' => 'Votre adresse e-mail',
                'constraints' => [
                    new NotBlank(message: 'Veuillez saisir votre adresse e-mail.'),
                    new Email(message: 'Veuillez saisir une adresse e-mail valide.'),
                ],
            ])
            ->add('subject', TextType::class, [
                'label' => 'Sujet du message',
                'constraints' => [
                    new NotBlank(message: 'Veuillez renseigner le sujet de votre demande.'),
                    new Length(
                        min: 3,
                        max: 150,
                        minMessage: 'Le sujet doit contenir au moins {{ limit }} caractères.'
                    ),
                ],
            ])
            ->add('message', TextareaType::class, [
                'label' => 'Votre message',
                'attr' => ['rows' => 6],
                'constraints' => [
                    new NotBlank(message: 'Veuillez rédiger votre message.'),
                    new Length(
                        min: 10,
                        max: 2000,
                        minMessage: 'Votre message doit contenir au moins {{ limit }} caractères.'
                    ),
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'admins' => [],
        ]);

        $resolver->setAllowedTypes('admins', 'array');
    }
}