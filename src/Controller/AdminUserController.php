<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\AdminUserType;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Knp\Component\Pager\PaginatorInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/users')]
#[IsGranted('ROLE_ADMIN')]
final class AdminUserController extends AbstractController
{
    public function __construct(private LoggerInterface $adminActionsLogger)
    {
    }

        #[Route('', name: 'admin_users_index', methods: ['GET'])]
    public function index(
        Request $request,
        UserRepository $userRepository,
        PaginatorInterface $paginator
    ): Response {
        $query = $userRepository->createQueryBuilder('u')
            ->orderBy('u.createdAt', 'DESC')
            ->getQuery();

        $pagination = $paginator->paginate(
            $query,
            $request->query->getInt('page', 1),
            10,
            [
                'sortFieldAllowList' => ['u.firstName', 'u.createdAt', 'u.isDisabled'],
            ]
        );

        return $this->render('admin/user/adminuser.html.twig', [
            'pagination' => $pagination,
        ]);
    }

    #[Route('/new', name: 'admin_users_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $entityManager
    ): Response {
        $user = new User();
        $form = $this->createForm(AdminUserType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $plainPassword = (string) $form->get('plainPassword')->getData();
            $user->setPassword($passwordHasher->hashPassword($user, $plainPassword));

            if ($form->get('isAdmin')->getData()) {
                $user->setRoles(['ROLE_ADMIN']);
            } else {
                $user->setRoles(['ROLE_USER']);
            }

            $entityManager->persist($user);
            $entityManager->flush();

            $this->adminActionsLogger->info('Création d’un utilisateur par un administrateur', [
                'admin' => $this->getUser()?->getUserIdentifier(),
                'target_user' => $user->getEmail(),
                'roles' => $user->getRoles(),
            ]);

            $this->addFlash('success', 'Le nouvel utilisateur a été créé avec succès.');

            return $this->redirectToRoute('admin_users_index');
        }

        return $this->render('admin/user/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'admin_users_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(User $user): Response
    {
        return $this->render('admin/user/show.html.twig', [
            'user' => $user,
        ]);
    }

    #[Route('/{id}/toggle-role', name: 'admin_users_toggle_role', methods: ['POST'])]
    public function toggleRole(
        User $user,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        if (!$this->isCsrfTokenValid('toggle_role_' . $user->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Jeton de sécurité invalide.');
            return $this->redirectToRoute('admin_users_index');
        }

        if ($user === $this->getUser()) {
            $this->addFlash('warning', 'Vous ne pouvez pas modifier votre propre rôle.');
            return $this->redirectToRoute('admin_users_index');
        }

        if (in_array('ROLE_ADMIN', $user->getRoles(), true)) {
            $user->setRoles(['ROLE_USER']);
            $newRole = 'ROLE_USER';
            $this->addFlash('success', sprintf('%s %s est désormais apprenant (ROLE_USER).', $user->getFirstName(), $user->getLastName()));
        } else {
            $user->setRoles(['ROLE_ADMIN']);
            $newRole = 'ROLE_ADMIN';
            $this->addFlash('success', sprintf('%s %s a été promu administrateur.', $user->getFirstName(), $user->getLastName()));
        }

        $user->setUpdatedAt(new \DateTimeImmutable());
        $entityManager->flush();

        $this->adminActionsLogger->info('Modification du rôle utilisateur', [
            'admin' => $this->getUser()?->getUserIdentifier(),
            'target_user' => $user->getEmail(),
            'new_role' => $newRole,
        ]);

        return $this->redirectToRoute('admin_users_index');
    }

    #[Route('/{id}/toggle-status', name: 'admin_users_toggle_status', methods: ['POST'])]
    public function toggleStatus(
        User $user,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        if (!$this->isCsrfTokenValid('toggle_status_' . $user->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Jeton de sécurité invalide.');
            return $this->redirectToRoute('admin_users_index');
        }

        if ($user === $this->getUser()) {
            $this->addFlash('warning', 'Vous ne pouvez pas masquer votre propre compte.');
            return $this->redirectToRoute('admin_users_index');
        }

        $reason = trim((string) $request->request->get('reason', ''));
        $user->setIsDisabled(!$user->isDisabled());
        $user->setUpdatedAt(new \DateTimeImmutable());
        $entityManager->flush();

        $this->adminActionsLogger->warning(
            $user->isDisabled() ? 'Masquage (désactivation) d’un compte utilisateur' : 'Réactivation d’un compte utilisateur',
            [
                'admin' => $this->getUser()?->getUserIdentifier(),
                'target_user' => $user->getEmail(),
                'reason' => $reason !== '' ? $reason : 'Aucune raison précisée',
            ]
        );

        $this->addFlash(
            'success',
            $user->isDisabled()
                ? sprintf('Le compte de %s %s a été masqué.', $user->getFirstName(), $user->getLastName())
                : sprintf('Le compte de %s %s est de nouveau actif.', $user->getFirstName(), $user->getLastName())
        );

        return $this->redirectToRoute('admin_users_index');
    }
}