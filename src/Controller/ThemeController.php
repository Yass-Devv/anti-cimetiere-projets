<?php

namespace App\Controller;

use App\Entity\Theme;
use App\Form\ThemeType;
use App\Repository\ThemeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Themes are shared by all users, so only an admin can manage them.
 */
#[Route('/themes')]
#[IsGranted('ROLE_ADMIN')]
class ThemeController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    #[Route('', name: 'app_theme_index', methods: ['GET'])]
    public function index(ThemeRepository $themeRepository): Response
    {
        return $this->render('theme/index.html.twig', [
            'rows' => $themeRepository->findAllWithProjectCount(),
        ]);
    }

    #[Route('/nouveau', name: 'app_theme_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $theme = new Theme();
        $form = $this->createForm(ThemeType::class, $theme);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->persist($theme);
            $this->entityManager->flush();

            $this->addFlash('success', \sprintf('Le thème « %s » est créé.', $theme->getName()));

            return $this->redirectToRoute('app_theme_index');
        }

        return $this->render('theme/form.html.twig', [
            'form' => $form,
            'title' => 'Nouveau thème',
        ]);
    }

    #[Route('/{id}/modifier', name: 'app_theme_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Request $request, Theme $theme): Response
    {
        $form = $this->createForm(ThemeType::class, $theme);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->flush();

            $this->addFlash('success', 'Le thème est mis à jour.');

            return $this->redirectToRoute('app_theme_index');
        }

        return $this->render('theme/form.html.twig', [
            'form' => $form,
            'title' => 'Modifier le thème',
        ]);
    }

    #[Route('/{id}/supprimer', name: 'app_theme_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsCsrfTokenValid(new Expression('"delete-theme-" ~ args["theme"].getId()'))]
    public function delete(Theme $theme): Response
    {
        // the mini_project.theme_id column is NOT NULL, so a used theme cannot go away
        if (!$theme->getMiniProjects()->isEmpty()) {
            $this->addFlash('danger', \sprintf(
                'Le thème « %s » est utilisé par %d projet(s). Change leur thème avant de le supprimer.',
                $theme->getName(),
                $theme->getMiniProjects()->count(),
            ));

            return $this->redirectToRoute('app_theme_index');
        }

        $this->entityManager->remove($theme);
        $this->entityManager->flush();

        $this->addFlash('success', \sprintf('Le thème « %s » est supprimé.', $theme->getName()));

        return $this->redirectToRoute('app_theme_index');
    }
}
