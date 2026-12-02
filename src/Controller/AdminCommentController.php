<?php

namespace App\Controller;

use App\Entity\CourseComment;
use App\Repository\CourseCommentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Knp\Component\Pager\PaginatorInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/comments')]
#[IsGranted('ROLE_ADMIN')]
final class AdminCommentController extends AbstractController
{
    public function __construct(private LoggerInterface $adminActionsLogger)
    {
    }

        #[Route('', name: 'admin_comments_index', methods: ['GET'])]
    public function index(
        Request $request,
        CourseCommentRepository $commentRepository,
        PaginatorInterface $paginator
    ): Response {
        $query = $commentRepository->createQueryBuilder('cc')
            ->leftJoin('cc.user', 'u')
            ->leftJoin('cc.course', 'c')
            ->addSelect('u', 'c')
            ->orderBy('cc.createdAt', 'DESC')
            ->getQuery();

        $pagination = $paginator->paginate(
            $query,
            $request->query->getInt('page', 1),
            10,
            [
                'sortFieldAllowList' => ['u.firstName', 'c.name', 'cc.rating', 'cc.createdAt', 'cc.isDisabled'],
            ]
        );

        return $this->render('admin/comment/index.html.twig', [
            'pagination' => $pagination,
        ]);
    }

    #[Route('/{id}/reply', name: 'admin_comments_reply', methods: ['POST'])]
    public function reply(
        CourseComment $comment,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        if (!$this->isCsrfTokenValid('reply_comment_' . $comment->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Jeton de sécurité invalide.');
            return $this->redirectToRoute('admin_comments_index');
        }

        $replyText = trim((string) $request->request->get('admin_reply', ''));

        if ($replyText === '') {
            $comment->setAdminReply(null);
            $comment->setAdminRepliedAt(null);
            $entityManager->flush();
            $this->addFlash('success', 'La réponse de l’administration a été supprimée.');
            return $this->redirectToRoute('admin_comments_index');
        }

        $comment->setAdminReply($replyText);
        $comment->setAdminRepliedAt(new \DateTimeImmutable());
        $entityManager->flush();

        $this->adminActionsLogger->info('Réponse publique ajoutée à un commentaire', [
            'admin' => $this->getUser()?->getUserIdentifier(),
            'comment_id' => $comment->getId(),
            'course' => $comment->getCourse()->getName(),
        ]);

        $this->addFlash('success', 'Votre réponse publique a été enregistrée.');

        return $this->redirectToRoute('admin_comments_index');
    }

    #[Route('/{id}/disable', name: 'admin_comments_disable', methods: ['POST'])]
    public function disable(
        CourseComment $comment,
        Request $request,
        EntityManagerInterface $entityManager,
        MailerInterface $mailer
    ): Response {
        if (!$this->isCsrfTokenValid('moderate_comment_' . $comment->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Jeton de sécurité invalide.');
            return $this->redirectToRoute('admin_comments_index');
        }

        $moderationMessage = trim((string) $request->request->get('moderation_message'));
        if ($moderationMessage === '') {
            $this->addFlash('error', 'Veuillez saisir un message d’avertissement à l’attention de l’utilisateur.');
            return $this->redirectToRoute('admin_comments_index');
        }

        $comment->setIsDisabled(true);
        $comment->setModerationMessage($moderationMessage);
        $entityManager->flush();

        $this->adminActionsLogger->warning('Désactivation d’un commentaire utilisateur', [
            'admin' => $this->getUser()?->getUserIdentifier(),
            'comment_id' => $comment->getId(),
            'author' => $comment->getUser()?->getEmail(),
            'reason' => $moderationMessage,
        ]);

        $author = $comment->getUser();
        if ($author && $author->getEmail()) {
            try {
                $email = (new Email())
                    ->from('moderation@linguanova.test')
                    ->to($author->getEmail())
                    ->subject('Modération de votre avis sur LinguaNova')
                    ->text(sprintf(
                        "Bonjour %s,\n\nVotre commentaire concernant la formation « %s » a été temporairement désactivé par un administrateur :\n\n« %s »\n\nMerci de reformuler votre contenu afin qu’il puisse être publié.\n\nL’équipe LinguaNova",
                        $author->getFirstName(),
                        $comment->getCourse()->getName(),
                        $moderationMessage
                    ));

                $mailer->send($email);
            } catch (TransportExceptionInterface) {
            }
        }

        $this->addFlash('success', 'Le commentaire a été désactivé et l’utilisateur a été averti.');

        return $this->redirectToRoute('admin_comments_index');
    }

    #[Route('/{id}/enable', name: 'admin_comments_enable', methods: ['POST'])]
    public function enable(
        CourseComment $comment,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        if (!$this->isCsrfTokenValid('enable_comment_' . $comment->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Jeton de sécurité invalide.');
            return $this->redirectToRoute('admin_comments_index');
        }

        $comment->setIsDisabled(false);
        $comment->setModerationMessage(null);
        $entityManager->flush();

        $this->addFlash('success', 'Le commentaire a été réactivé.');

        return $this->redirectToRoute('admin_comments_index');
    }
}