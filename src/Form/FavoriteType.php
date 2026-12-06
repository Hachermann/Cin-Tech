<?php

namespace App\Form;

use App\Entity\Favorite;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Modification d'un favori : statut et note personnelle.
 * Le film et le propriétaire ne sont jamais des champs (impossible de les falsifier).
 */
class FavoriteType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('status', ChoiceType::class, [
                'label' => 'Statut',
                'choices' => Favorite::STATUSES,
            ])
            ->add('note', TextareaType::class, [
                'label' => 'Note personnelle',
                'required' => false,
                'help' => '255 caractères maximum (ex. « à voir avec Léa »).',
                'attr' => ['rows' => 3, 'maxlength' => 255],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Favorite::class,
        ]);
    }
}
