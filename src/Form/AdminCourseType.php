<?php

namespace App\Form;

use App\Entity\Course;
use App\Entity\CourseCategory;
use App\Entity\CourseLevel;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;

class AdminCourseType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nom de la formation',
            ])
            ->add('category', EntityType::class, [
                'class' => CourseCategory::class,
                'choice_label' => 'name',
                'label' => 'Catégorie',
                'placeholder' => 'Choisissez une catégorie',
            ])
            ->add('level', EntityType::class, [
                'class' => CourseLevel::class,
                'choice_label' => 'name',
                'label' => 'Niveau',
                'placeholder' => 'Choisissez un niveau',
            ])
            ->add('duration', TextType::class, [
                'label' => 'Durée (ex. 40 heures)',
            ])
            ->add('price', NumberType::class, [
                'label' => 'Tarif (€)',
                'input' => 'string',
                'scale' => 2,
                'html5' => true,
                'attr' => ['step' => '0.01', 'min' => '0'],
            ])
            ->add('smallDescription', TextareaType::class, [
                'label' => 'Présentation courte',
                'attr' => ['rows' => 3],
            ])
            ->add('fullDescription', TextareaType::class, [
                'label' => 'Description détaillée',
                'attr' => ['rows' => 6],
            ])
            ->add('imageFile', FileType::class, [
                'label' => 'Image de couverture (JPG, PNG ou WebP, max 2 Mo)',
                'mapped' => false,
                'required' => false,
                'constraints' => [
                    new File(
                        maxSize: '2M',
                        mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
                        mimeTypesMessage: 'Format d’image invalide (JPG, PNG ou WebP uniquement).'
                    ),
                ],
            ])
            ->add('programFile', FileType::class, [
                'label' => 'Programme PDF (optionnel, max 5 Mo)',
                'mapped' => false,
                'required' => false,
                'constraints' => [
                    new File(
                        maxSize: '5M',
                        mimeTypes: ['application/pdf'],
                        mimeTypesMessage: 'Veuillez téléverser un fichier PDF valide.'
                    ),
                ],
            ])
            ->add('isPublished', CheckboxType::class, [
                'label' => 'Afficher cette formation sur le site public',
                'required' => false,
            ])
            ->addEventListener(FormEvents::PRE_SET_DATA, function (FormEvent $event): void {
                $course = $event->getData();
                $form = $event->getForm();

                if ($course instanceof Course && $course->getImage()) {
                    $form->add('removeImage', CheckboxType::class, [
                        'label' => "Supprimer l'image actuelle",
                        'mapped' => false,
                        'required' => false,
                    ]);
                }

                if ($course instanceof Course && $course->getProgram()) {
                    $form->add('removeProgram', CheckboxType::class, [
                        'label' => 'Supprimer le PDF actuel',
                        'mapped' => false,
                        'required' => false,
                    ]);
                }
            })
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Course::class,
        ]);
    }
}