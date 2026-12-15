<?php

namespace App\Form;

use App\Entity\Theme;
use App\Enum\MiniProjectStatus;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * The filters of the project list. The form uses GET, so a filtered list
 * has its own URL, such as /projets?status=ACTIF&theme=2.
 */
class ProjectFilterType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('status', EnumType::class, [
                'label' => 'Statut',
                'class' => MiniProjectStatus::class,
                'choice_label' => static fn (MiniProjectStatus $status): string => $status->label(),
                'placeholder' => 'Tous les statuts',
                'required' => false,
            ])
            ->add('theme', EntityType::class, [
                'label' => 'Thème',
                'class' => Theme::class,
                'choice_label' => 'name',
                'placeholder' => 'Tous les thèmes',
                'required' => false,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'method' => 'GET',
            // a filter changes nothing on the server, so it needs no CSRF token
            'csrf_protection' => false,
        ]);
    }

    public function getBlockPrefix(): string
    {
        return '';
    }
}
