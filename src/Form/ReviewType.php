<?php

namespace App\Form;

use App\Entity\Review;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Formulaire d'avis : uniquement la note et le commentaire.
 * Le film, l'auteur et la date sont rattachés côté serveur (jamais via un champ caché).
 */
class ReviewType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('rating', ChoiceType::class, [
                'label' => 'Note',
                'placeholder' => 'Choisir une note',
                'choices' => [
                    '★★★★★ (5/5)' => 5,
                    '★★★★☆ (4/5)' => 4,
                    '★★★☆☆ (3/5)' => 3,
                    '★★☆☆☆ (2/5)' => 2,
                    '★☆☆☆☆ (1/5)' => 1,
                ],
            ])
            ->add('comment', TextareaType::class, [
                'label' => 'Commentaire',
                'attr' => ['rows' => 4, 'placeholder' => 'Votre avis sur le film…'],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Review::class,
        ]);
    }
}
