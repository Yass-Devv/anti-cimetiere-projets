<?php

namespace App\Form\Account;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Security\Core\Validator\Constraints\UserPassword;

/**
 * Asks for the password, so that a session left open on another computer
 * is not enough to delete the account.
 */
class DeleteAccountType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('password', PasswordType::class, [
            'label' => 'Confirme avec ton mot de passe',
            'attr' => ['autocomplete' => 'current-password'],
            'constraints' => [
                new UserPassword(message: 'Le mot de passe est incorrect.'),
            ],
        ]);
    }

    public function getBlockPrefix(): string
    {
        return 'delete_account';
    }
}
