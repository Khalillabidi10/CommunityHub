<?php

namespace App\Form\Admin;

use App\Entity\Article;
use App\Entity\Category;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Image;

class ArticleType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, ['label' => 'Titre de l\'article'])
            ->add('category', EntityType::class, [
                'class' => Category::class,
                'choice_label' => 'name',
                'label' => 'Catégorie',
            ])
            ->add('status', ChoiceType::class, [
                'label' => 'Statut de publication',
                'choices' => [
                    'Brouillon' => Article::STATUS_DRAFT,
                    'Publié' => Article::STATUS_PUBLISHED,
                ],
            ])
            ->add('summary', TextareaType::class, [
                'label' => 'Résumé',
                'attr' => ['rows' => 3],
            ])
            ->add('content', TextareaType::class, [
                'label' => 'Contenu complet',
                'attr' => ['rows' => 8],
            ])
            ->add('coverImageFile', FileType::class, [
                'label' => 'Image de couverture (JPEG, PNG, WebP — max 2 Mo)',
                'mapped' => false,
                'required' => false,
                'attr' => [
                    'accept' => 'image/jpeg,image/png,image/webp',
                    'data-preview-target' => 'article-image-preview',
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
            'data_class' => Article::class,
            'has_image' => false,
        ]);
    }
}
