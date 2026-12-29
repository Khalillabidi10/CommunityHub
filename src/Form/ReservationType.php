<?php

namespace App\Form;

use App\Entity\Reservation;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ReservationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $maxSeats = $options['max_seats'];

        $builder
            ->add('seats', IntegerType::class, [
                'label' => 'Nombre de places',
                'attr' => [
                    'min' => 1,
                    'max' => max(1, min(10, $maxSeats)),
                    'value' => 1,
                ],
            ])
            ->add('notes', TextareaType::class, [
                'label' => 'Remarques ou besoins spécifiques (optionnel)',
                'required' => false,
                'attr' => ['rows' => 3, 'placeholder' => 'Ex : niveau débutant, besoin d\'un accès particulier...'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Reservation::class,
            'max_seats' => 10,
        ]);
    }
}
