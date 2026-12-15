<?php

namespace App\Controller;

use App\Entity\MiniProject;
use App\Entity\Step;
use App\Enum\StepStatus;
use App\Form\StepType;
use App\Repository\StepRepository;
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
 * A user can manage the steps of a project only if the user can edit the
 * project, so every action asks MiniProjectVoter about the parent project.
 */
#[IsGranted('ROLE_USER')]
class StepController extends AbstractController
{
    public function __construct(
        private readonly StepRepository $stepRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    #[Route('/projets/{id}/etapes', name: 'app_step_new', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted(MiniProjectVoter::EDIT, 'project')]
    public function new(Request $request, MiniProject $project): Response
    {
        $step = new Step();
        $form = $this->createForm(StepType::class, $step);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $step->setPosition($this->stepRepository->nextPosition($project));
            $project->addStep($step)->touch();
            $this->entityManager->flush();

            $this->addFlash('success', \sprintf('Étape « %s » ajoutée.', $step->getTitle()));
        } else {
            foreach ($form->getErrors(true) as $error) {
                \assert($error instanceof FormError);
                $this->addFlash('danger', $error->getMessage());
            }
        }

        return $this->redirectToProject($project);
    }

    #[Route('/etapes/{id}/modifier', name: 'app_step_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted(MiniProjectVoter::EDIT, new Expression('args["step"].getMiniProject()'))]
    public function edit(Request $request, Step $step): Response
    {
        $form = $this->createForm(StepType::class, $step, ['with_details' => true]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $step->getMiniProject()->touch();
            $this->entityManager->flush();

            $this->addFlash('success', 'Étape mise à jour.');

            return $this->redirectToProject($step->getMiniProject());
        }

        return $this->render('step/edit.html.twig', [
            'step' => $step,
            'form' => $form,
        ]);
    }

    #[Route('/etapes/{id}/basculer', name: 'app_step_toggle', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted(MiniProjectVoter::EDIT, new Expression('args["step"].getMiniProject()'))]
    #[IsCsrfTokenValid(new Expression('"step-" ~ args["step"].getId()'))]
    public function toggle(Step $step): Response
    {
        $step->setStatus($step->isDone() ? StepStatus::Todo : StepStatus::Done);
        $step->getMiniProject()->touch();
        $this->entityManager->flush();

        return $this->redirectToProject($step->getMiniProject());
    }

    #[Route('/etapes/{id}/deplacer/{direction}', name: 'app_step_move', requirements: ['id' => '\d+', 'direction' => 'haut|bas'], methods: ['POST'])]
    #[IsGranted(MiniProjectVoter::EDIT, new Expression('args["step"].getMiniProject()'))]
    #[IsCsrfTokenValid(new Expression('"step-" ~ args["step"].getId()'))]
    public function move(Step $step, string $direction): Response
    {
        $neighbor = $this->stepRepository->findNeighbor($step, 'haut' === $direction);

        if (null !== $neighbor) {
            $position = $step->getPosition();
            $step->setPosition($neighbor->getPosition());
            $neighbor->setPosition($position);
            $step->getMiniProject()->touch();
            $this->entityManager->flush();
        }

        return $this->redirectToProject($step->getMiniProject());
    }

    #[Route('/etapes/{id}/supprimer', name: 'app_step_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted(MiniProjectVoter::EDIT, new Expression('args["step"].getMiniProject()'))]
    #[IsCsrfTokenValid(new Expression('"step-" ~ args["step"].getId()'))]
    public function delete(Step $step): Response
    {
        $project = $step->getMiniProject();
        $project->removeStep($step)->touch();
        $this->entityManager->flush();

        $this->addFlash('success', \sprintf('Étape « %s » supprimée.', $step->getTitle()));

        return $this->redirectToProject($project);
    }

    private function redirectToProject(MiniProject $project): Response
    {
        return $this->redirectToRoute('app_project_show', ['id' => $project->getId(), '_fragment' => 'etapes']);
    }
}
