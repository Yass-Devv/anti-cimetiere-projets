<?php

namespace App\Controller;

use App\Entity\Blocker;
use App\Entity\MiniProject;
use App\Form\BlockerType;
use App\Security\Voter\MiniProjectVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * A user can manage the blockers of a project only if the user can edit
 * the project, so every action asks MiniProjectVoter about the parent project.
 */
#[IsGranted('ROLE_USER')]
class BlockerController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    #[Route('/projets/{id}/blocages', name: 'app_blocker_new', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted(MiniProjectVoter::EDIT, 'project')]
    public function new(Request $request, MiniProject $project): Response
    {
        $blocker = new Blocker();
        $form = $this->createForm(BlockerType::class, $blocker);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $project->addBlocker($blocker)->touch();
            $this->entityManager->flush();

            $this->addFlash('success', 'Blocage noté. Tu le régleras plus tard, continue d\'avancer sur le reste.');
        } else {
            foreach ($form->getErrors(true) as $error) {
                \assert($error instanceof FormError);
                $this->addFlash('danger', $error->getMessage());
            }
        }

        return $this->redirectToProject($project);
    }

    #[Route('/blocages/{id}/modifier', name: 'app_blocker_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted(MiniProjectVoter::EDIT, new Expression('args["blocker"].getMiniProject()'))]
    public function edit(Request $request, Blocker $blocker): Response
    {
        $form = $this->createForm(BlockerType::class, $blocker, ['with_details' => true]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $blocker->getMiniProject()->touch();
            $this->entityManager->flush();

            $this->addFlash('success', 'Blocage mis à jour.');

            return $this->redirectToProject($blocker->getMiniProject());
        }

        return $this->render('blocker/edit.html.twig', [
            'blocker' => $blocker,
            'form' => $form,
        ]);
    }

    #[Route('/blocages/{id}/basculer', name: 'app_blocker_toggle', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted(MiniProjectVoter::EDIT, new Expression('args["blocker"].getMiniProject()'))]
    #[IsCsrfTokenValid(new Expression('"blocker-" ~ args["blocker"].getId()'))]
    public function toggle(Blocker $blocker): Response
    {
        $blocker->setResolved(!$blocker->isResolved());
        $blocker->getMiniProject()->touch();
        $this->entityManager->flush();

        $this->addFlash('success', $blocker->isResolved() ? 'Blocage résolu. Un obstacle de moins !' : 'Blocage rouvert.');

        return $this->redirectToProject($blocker->getMiniProject());
    }

    #[Route('/blocages/{id}/supprimer', name: 'app_blocker_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted(MiniProjectVoter::EDIT, new Expression('args["blocker"].getMiniProject()'))]
    #[IsCsrfTokenValid(new Expression('"blocker-" ~ args["blocker"].getId()'))]
    public function delete(Blocker $blocker): Response
    {
        $project = $blocker->getMiniProject();
        $project->removeBlocker($blocker)->touch();
        $this->entityManager->flush();

        $this->addFlash('success', 'Blocage supprimé.');

        return $this->redirectToProject($project);
    }

    private function redirectToProject(MiniProject $project): Response
    {
        return $this->redirectToRoute('app_project_show', ['id' => $project->getId(), '_fragment' => 'blocages']);
    }
}
