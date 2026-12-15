<?php

namespace App\Controller;

use App\Entity\Blocker;
use App\Entity\MiniProject;
use App\Entity\Step;
use App\Entity\User;
use App\Enum\MiniProjectStatus;
use App\Form\BlockerType;
use App\Form\MiniProjectType;
use App\Form\ProjectFilterType;
use App\Form\StepType;
use App\Repository\MiniProjectRepository;
use App\Security\Voter\MiniProjectVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\EnumRequirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/projets')]
#[IsGranted('ROLE_USER')]
class MiniProjectController extends AbstractController
{
    /**
     * Above this number of active projects, the list shows a reminder to
     * pause some of them and focus on the others.
     */
    public const ACTIVE_LIMIT = 3;

    public function __construct(
        private readonly MiniProjectRepository $projectRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    #[Route('', name: 'app_project_index', methods: ['GET'])]
    public function index(Request $request, #[CurrentUser] User $user): Response
    {
        $filterForm = $this->createForm(ProjectFilterType::class);
        $filterForm->handleRequest($request);

        $filters = $filterForm->isSubmitted() && $filterForm->isValid() ? $filterForm->getData() : [];

        return $this->render('mini_project/index.html.twig', [
            'projects' => $this->projectRepository->findForOwner($user, $filters['status'] ?? null, $filters['theme'] ?? null),
            'filterForm' => $filterForm,
            'isFiltered' => array_filter($filters) !== [],
            'activeCount' => $this->projectRepository->countActiveForOwner($user),
            'activeLimit' => self::ACTIVE_LIMIT,
        ]);
    }

    #[Route('/nouveau', name: 'app_project_new', methods: ['GET', 'POST'])]
    public function new(Request $request, #[CurrentUser] User $user): Response
    {
        $project = (new MiniProject())->setOwner($user);
        $form = $this->createForm(MiniProjectType::class, $project);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->persist($project);
            $this->entityManager->flush();

            $this->addFlash('success', \sprintf('Le projet « %s » est créé. Ajoute maintenant ses étapes.', $project->getTitle()));
            $this->warnIfTooManyActiveProjects($user);

            return $this->redirectToRoute('app_project_show', ['id' => $project->getId()]);
        }

        return $this->render('mini_project/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_project_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[IsGranted(MiniProjectVoter::VIEW, 'project')]
    public function show(MiniProject $project): Response
    {
        return $this->render('mini_project/show.html.twig', [
            'project' => $project,
            'statuses' => MiniProjectStatus::cases(),
            'stepForm' => $this->createForm(StepType::class, new Step(), [
                'action' => $this->generateUrl('app_step_new', ['id' => $project->getId()]),
            ]),
            'blockerForm' => $this->createForm(BlockerType::class, new Blocker(), [
                'action' => $this->generateUrl('app_blocker_new', ['id' => $project->getId()]),
            ]),
        ]);
    }

    #[Route('/{id}/modifier', name: 'app_project_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted(MiniProjectVoter::EDIT, 'project')]
    public function edit(Request $request, MiniProject $project, #[CurrentUser] User $user): Response
    {
        $form = $this->createForm(MiniProjectType::class, $project);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->flush();

            $this->addFlash('success', 'Le projet est mis à jour.');
            $this->warnIfTooManyActiveProjects($user);

            return $this->redirectToRoute('app_project_show', ['id' => $project->getId()]);
        }

        return $this->render('mini_project/edit.html.twig', [
            'project' => $project,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/statut/{status}', name: 'app_project_status', requirements: ['id' => '\d+', 'status' => new EnumRequirement(MiniProjectStatus::class)], methods: ['POST'])]
    #[IsGranted(MiniProjectVoter::EDIT, 'project')]
    #[IsCsrfTokenValid(new Expression('"project-status-" ~ args["project"].getId()'))]
    public function changeStatus(MiniProject $project, MiniProjectStatus $status, #[CurrentUser] User $user): Response
    {
        $project->setStatus($status);
        $this->entityManager->flush();

        $this->addFlash('success', \sprintf('Le projet « %s » est maintenant : %s.', $project->getTitle(), $status->label()));
        $this->warnIfTooManyActiveProjects($user);

        return $this->redirectToRoute('app_project_show', ['id' => $project->getId()]);
    }

    #[Route('/{id}/supprimer', name: 'app_project_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted(MiniProjectVoter::DELETE, 'project')]
    #[IsCsrfTokenValid(new Expression('"delete-project-" ~ args["project"].getId()'))]
    public function delete(MiniProject $project): Response
    {
        $title = $project->getTitle();
        $this->entityManager->remove($project);
        $this->entityManager->flush();

        $this->addFlash('success', \sprintf('Le projet « %s » est supprimé.', $title));

        return $this->redirectToRoute('app_project_index');
    }

    private function warnIfTooManyActiveProjects(User $user): void
    {
        $activeCount = $this->projectRepository->countActiveForOwner($user);

        if ($activeCount > self::ACTIVE_LIMIT) {
            $this->addFlash('warning', \sprintf(
                'Tu as %d projets actifs. Pour garder le focus, essaie d\'en mettre quelques-uns en pause : %d au maximum, c\'est l\'idéal.',
                $activeCount,
                self::ACTIVE_LIMIT,
            ));
        }
    }
}
