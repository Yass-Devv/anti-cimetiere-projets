<?php

namespace App\Form;

use App\Entity\MiniProject;
use App\Entity\Theme;
use App\Enum\MiniProjectStatus;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class MiniProjectType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'label' => 'Titre',
                'attr' => ['placeholder' => 'Ex. : Bot Discord de rappels'],
            ])
            ->add('goal', TextareaType::class, [
                'label' => 'Objectif final',
                'help' => 'À quoi ressemble le projet quand il est terminé ? Sois précis et mesurable.',
                'attr' => ['rows' => 3],
            ])
            ->add('nextAction', TextType::class, [
                'label' => 'Prochaine action concrète',
                'help' => 'Une action de moins de 30 minutes, que tu peux faire aujourd\'hui.',
                'attr' => ['placeholder' => 'Ex. : Écrire la commande /rappel'],
            ])
            ->add('theme', EntityType::class, [
                'label' => 'Thème',
                'class' => Theme::class,
                'choice_label' => 'name',
                'placeholder' => 'Choisis un thème',
            ])
            ->add('status', EnumType::class, [
                'label' => 'Statut',
                'class' => MiniProjectStatus::class,
                'choice_label' => static fn (MiniProjectStatus $status): string => $status->label(),
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => MiniProject::class,
        ]);
    }
}
