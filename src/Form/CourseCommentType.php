<?php

namespace App\Form;

use App\Entity\CourseComment;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class CourseCommentType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('rating', ChoiceType::class, [
                'label' => 'Votre note',
                'choices' => [
                    '5 / 5 — Excellent' => 5,
                    '4 / 5 — Très bien' => 4,
                    '3 / 5 — Satisfaisant' => 3,
                    '2 / 5 — Moyen' => 2,
                    '1 / 5 — Décevant' => 1,
                ],
            ])
            ->add('content', TextareaType::class, [
                'label' => 'Votre commentaire',
                'attr' => [
                    'rows' => 4,
                    'placeholder' => 'Partagez votre expérience sur le contenu, le rythme et les exercices de cette formation...',
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => CourseComment::class,
        ]);
    }
}