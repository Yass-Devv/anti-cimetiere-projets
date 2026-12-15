<?php

namespace App\EventListener;

use App\Entity\User;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

/**
 * Greets the user after a login with the form. Registration logs the user
 * in too, but RegistrationController already adds its own message.
 */
#[AsEventListener]
final class LoginFlashListener
{
    public function __invoke(LoginSuccessEvent $event): void
    {
        $user = $event->getUser();
        $session = $event->getRequest()->getSession();

        if (!$user instanceof User || !$session instanceof FlashBagAwareSessionInterface || 'app_login' !== $event->getRequest()->attributes->get('_route')) {
            return;
        }

        $session->getFlashBag()->add('success', \sprintf('Bon retour, %s !', $user->getPseudo()));
    }
}
