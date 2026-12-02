<?php

namespace App\Form;

use App\Entity\News;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;

class AdminNewsType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Titre de l’actualité',
            ])
            ->add('content', TextareaType::class, [
                'label' => 'Contenu de l’article',
                'attr' => ['rows' => 7],
            ])
            ->add('imageFile', FileType::class, [
                'label' => 'Illustration (JPG, PNG ou WebP, max 2 Mo)',
                'mapped' => false,
                'required' => false,
                'constraints' => [
                    new File(
                        maxSize: '2M',
                        mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
                        mimeTypesMessage: 'Veuillez choisir une image valide (JPG, PNG ou WebP).'
                    ),
                ],
            ])
            ->add('isPublished', CheckboxType::class, [
                'label' => 'Afficher cette actualité sur le site public',
                'required' => false,
            ])
            ->addEventListener(FormEvents::PRE_SET_DATA, function (FormEvent $event): void {
                $news = $event->getData();
                $form = $event->getForm();

                if ($news instanceof News && $news->getImage()) {
                    $form->add('removeImage', CheckboxType::class, [
                        'label' => "Supprimer l'illustration actuelle",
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
            'data_class' => News::class,
        ]);
    }
}