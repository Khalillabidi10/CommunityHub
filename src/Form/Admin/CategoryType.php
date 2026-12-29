<?php

namespace App\Form\Admin;

use App\Entity\Category;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class CategoryType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, ['label' => 'Nom de la catégorie'])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'required' => false,
                'attr' => ['rows' => 3],
            ])
            ->add('color', ChoiceType::class, [
                'label' => 'Couleur du badge',
                'choices' => [
                    'Indigo / Bleu (primary)' => 'primary',
                    'Vert (success)' => 'success',
                    'Rouge (danger)' => 'danger',
                    'Cyan (info)' => 'info',
                    'Jaune (warning)' => 'warning',
                    'Gris (secondary)' => 'secondary',
                    'Sombre (dark)' => 'dark',
                ],
            ])
            ->add('icon', ChoiceType::class, [
                'label' => 'Icône Bootstrap',
                'choices' => [
                    'Code (bi-code-slash)' => 'bi-code-slash',
                    'Sécurité (bi-shield-lock)' => 'bi-shield-lock',
                    'Réseau / Cloud (bi-hdd-network)' => 'bi-hdd-network',
                    'Design (bi-palette)' => 'bi-palette',
                    'CPU / Data (bi-cpu)' => 'bi-cpu',
                    'Tag (bi-tag)' => 'bi-tag',
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Category::class]);
    }
}
