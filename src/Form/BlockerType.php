<?php

namespace App\Form;

use App\Entity\Blocker;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * The quick form on the project page asks only for the description. The
 * edit page sets "with_details" to also show the "resolved" checkbox.
 */
class BlockerType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('description', TextareaType::class, [
            'label' => 'Blocage ou question',
            'attr' => ['rows' => 2, 'placeholder' => 'Ex. : Quel hébergeur choisir ?'],
        ]);

        if ($options['with_details']) {
            $builder->add('resolved', CheckboxType::class, [
                'label' => 'Résolu',
                'required' => false,
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Blocker::class,
            'with_details' => false,
        ]);
        $resolver->setAllowedTypes('with_details', 'bool');
    }
}
