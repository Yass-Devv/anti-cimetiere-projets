<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\Account\ChangePasswordType;
use App\Form\Account\DeleteAccountType;
use App\Form\Account\ProfileType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * The account page holds three forms. Each form posts to its own route,
 * and an invalid form renders the page again with its errors.
 */
#[Route('/mon-compte')]
#[IsGranted('ROLE_USER')]
class AccountController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    #[Route('', name: 'app_account', methods: ['GET'])]
    public function index(#[CurrentUser] User $user): Response
    {
        return $this->renderPage($user);
    }

    #[Route('/profil', name: 'app_account_profile', methods: ['POST'])]
    public function profile(Request $request, #[CurrentUser] User $user): Response
    {
        $form = $this->profileForm($user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->flush();
            $this->addFlash('success', 'Ton profil est mis à jour.');

            return $this->redirectToRoute('app_account');
        }

        // The form wrote the rejected values into the logged-in user. Without
        // a refresh, the session would store a user whose email differs from
        // the database, and Symfony would log the user out on the next request.
        $this->entityManager->refresh($user);

        return $this->renderPage($user, profileForm: $form);
    }

    #[Route('/mot-de-passe', name: 'app_account_password', methods: ['POST'])]
    public function password(Request $request, #[CurrentUser] User $user, UserPasswordHasherInterface $passwordHasher): Response
    {
        $form = $this->passwordForm();
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var string $newPassword */
            $newPassword = $form->get('newPassword')->getData();
            $user->setPassword($passwordHasher->hashPassword($user, $newPassword));
            $this->entityManager->flush();

            $this->addFlash('success', 'Ton mot de passe est changé.');

            return $this->redirectToRoute('app_account');
        }

        return $this->renderPage($user, passwordForm: $form);
    }

    #[Route('/supprimer', name: 'app_account_delete', methods: ['POST'])]
    public function delete(Request $request, #[CurrentUser] User $user, Security $security): Response
    {
        $form = $this->deleteForm();
        $form->handleRequest($request);

        if (!$form->isSubmitted() || !$form->isValid()) {
            return $this->renderPage($user, deleteForm: $form);
        }

        // User::$miniProjects uses orphanRemoval, so the projects, their steps
        // and their blockers are deleted with the user.
        $this->entityManager->remove($user);
        $this->entityManager->flush();

        // The form already checked its CSRF token.
        $security->logout(false);
        $this->addFlash('success', 'Ton compte est supprimé. Merci d\'avoir utilisé l\'Anti-Cimetière.');

        return $this->redirectToRoute('app_home');
    }

    private function renderPage(User $user, ?FormInterface $profileForm = null, ?FormInterface $passwordForm = null, ?FormInterface $deleteForm = null): Response
    {
        $invalid = null !== $profileForm || null !== $passwordForm || null !== $deleteForm;

        return $this->render('account/index.html.twig', [
            'profileForm' => $profileForm ?? $this->profileForm($user),
            'passwordForm' => $passwordForm ?? $this->passwordForm(),
            'deleteForm' => $deleteForm ?? $this->deleteForm(),
            'projectCount' => $user->getMiniProjects()->count(),
        ], new Response(status: $invalid ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }

    private function profileForm(User $user): FormInterface
    {
        return $this->createForm(ProfileType::class, $user, ['action' => $this->generateUrl('app_account_profile')]);
    }

    private function passwordForm(): FormInterface
    {
        return $this->createForm(ChangePasswordType::class, null, ['action' => $this->generateUrl('app_account_password')]);
    }

    private function deleteForm(): FormInterface
    {
        return $this->createForm(DeleteAccountType::class, null, ['action' => $this->generateUrl('app_account_delete')]);
    }
}
