<?php

namespace App\Form;

use App\Entity\Step;
use App\Enum\StepStatus;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * The quick form on the project page asks only for the title. The edit
 * page sets "with_details" to also show the position and the status.
 */
class StepType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('title', TextType::class, [
            'label' => 'Étape',
            'attr' => ['placeholder' => 'Ex. : Écrire la commande /rappel'],
        ]);

        if ($options['with_details']) {
            $builder
                ->add('position', IntegerType::class, [
                    'label' => 'Ordre',
                    'help' => 'Les étapes sont triées de la plus petite valeur à la plus grande.',
                    'attr' => ['min' => 0],
                ])
                ->add('status', EnumType::class, [
                    'label' => 'Statut',
                    'class' => StepStatus::class,
                    'choice_label' => static fn (StepStatus $status): string => $status->label(),
                    'expanded' => true,
                ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Step::class,
            'with_details' => false,
        ]);
        $resolver->setAllowedTypes('with_details', 'bool');
    }
}
