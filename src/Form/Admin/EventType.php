<?php

namespace App\Form\Admin;

use App\Entity\Category;
use App\Entity\Event;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Image;

class EventType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, ['label' => 'Titre de l\'atelier'])
            ->add('category', EntityType::class, [
                'class' => Category::class,
                'choice_label' => 'name',
                'label' => 'Catégorie',
            ])
            ->add('location', TextType::class, ['label' => 'Lieu ou lien de visioconférence'])
            ->add('isOnline', CheckboxType::class, [
                'label' => 'Atelier en ligne',
                'required' => false,
            ])
            ->add('startAt', DateTimeType::class, [
                'label' => 'Date et heure de début',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
            ])
            ->add('endAt', DateTimeType::class, [
                'label' => 'Date et heure de fin',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
            ])
            ->add('capacity', IntegerType::class, ['label' => 'Capacité maximale (places)'])
            ->add('price', MoneyType::class, [
                'label' => 'Tarif (0 pour gratuit)',
                'currency' => 'EUR',
            ])
            ->add('isAvailable', CheckboxType::class, [
                'label' => 'Disponible à la réservation',
                'required' => false,
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description / Programme',
                'attr' => ['rows' => 6],
            ])
            ->add('imageFile', FileType::class, [
                'label' => 'Image d\'illustration (JPEG, PNG, WebP — max 2 Mo)',
                'mapped' => false,
                'required' => false,
                'attr' => [
                    'accept' => 'image/jpeg,image/png,image/webp',
                    'data-preview-target' => 'event-image-preview',
                ],
                'constraints' => [
                    new Image(
                        maxSize: '2M',
                        mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
                        mimeTypesMessage: 'Format non valide. Utilisez JPEG, PNG ou WebP.'
                    ),
                ],
            ]);

        if ($options['has_image']) {
            $builder->add('removeImage', CheckboxType::class, [
                'label' => 'Supprimer l\'image actuelle',
                'mapped' => false,
                'required' => false,
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Event::class,
            'has_image' => false,
        ]);
    }
}
