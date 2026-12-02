<?php

namespace App\Controller;

use App\Entity\News;
use App\Form\AdminNewsType;
use App\Repository\NewsRepository;
use App\Service\FileUploader;
use Doctrine\ORM\EntityManagerInterface;
use Knp\Component\Pager\PaginatorInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\String\Slugger\SluggerInterface;

#[Route('/admin/news')]
#[IsGranted('ROLE_ADMIN')]
final class AdminNewsController extends AbstractController
{
    public function __construct(
        private LoggerInterface $adminActionsLogger,
        private FileUploader $fileUploader
    ) {
    }

    #[Route('', name: 'admin_news_index', methods: ['GET'])]
    public function index(
        Request $request,
        NewsRepository $newsRepository,
        PaginatorInterface $paginator
    ): Response {
        $query = $newsRepository->createQueryBuilder('n')
            ->orderBy('n.createdAt', 'DESC')
            ->getQuery();

        $pagination = $paginator->paginate(
            $query,
            $request->query->getInt('page', 1),
            8,
            [
                'sortFieldAllowList' => ['n.name', 'n.createdAt', 'n.isPublished'],
            ]
        );

        return $this->render('admin/news/index.html.twig', [
            'pagination' => $pagination,
        ]);
    }

    #[Route('/new', name: 'admin_news_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        SluggerInterface $slugger
    ): Response {
        $news = new News();
        $form = $this->createForm(AdminNewsType::class, $news);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $news->setSlug($slugger->slug((string) $news->getName())->lower()->toString());

            /** @var UploadedFile|null $imageFile */
            $imageFile = $form->get('imageFile')->getData();
            if ($imageFile) {
                try {
                    $news->setImage($this->fileUploader->upload($imageFile, 'news'));
                } catch (FileException) {
                    $this->addFlash('error', 'Impossible d’enregistrer l’image sur le serveur.');
                }
            }

            $entityManager->persist($news);
            $entityManager->flush();

            $this->addFlash(
                'success',
                $news->isPublished()
                    ? 'L’actualité a été publiée avec succès.'
                    : 'L’actualité a été enregistrée comme brouillon.'
            );

            return $this->redirectToRoute('admin_news_index');
        }

        return $this->render('admin/news/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_news_edit', methods: ['GET', 'POST'])]
    public function edit(
        News $news,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        $form = $this->createForm(AdminNewsType::class, $news);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $news->setUpdatedAt(new \DateTimeImmutable());
            $oldImageToDelete = null;

            if ($form->has('removeImage') && $form->get('removeImage')->getData()) {
                $oldImageToDelete = $news->getImage();
                $news->setImage(null);
            }

            /** @var UploadedFile|null $imageFile */
            $imageFile = $form->get('imageFile')->getData();
            if ($imageFile) {
                $previousImage = $news->getImage();
                try {
                    $news->setImage($this->fileUploader->upload($imageFile, 'news'));
                    if ($previousImage) {
                        $oldImageToDelete = $previousImage;
                    }
                } catch (FileException) {
                    $this->addFlash('error', 'Impossible d’enregistrer l’image sur le serveur.');
                }
            }

            $entityManager->flush();

            if ($oldImageToDelete) {
                $this->fileUploader->remove($oldImageToDelete, 'news');
            }

            $this->addFlash('success', 'L’actualité a été mise à jour.');

            return $this->redirectToRoute('admin_news_index');
        }

        return $this->render('admin/news/edit.html.twig', [
            'news' => $news,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/toggle-status', name: 'admin_news_toggle_status', methods: ['POST'])]
    public function toggleStatus(
        News $news,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        if (!$this->isCsrfTokenValid('toggle_news_' . $news->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Jeton de sécurité invalide.');
            return $this->redirectToRoute('admin_news_index');
        }

        $news->setIsPublished(!$news->isPublished());
        $news->setUpdatedAt(new \DateTimeImmutable());
        $entityManager->flush();

        $this->addFlash(
            'success',
            $news->isPublished()
                ? sprintf('L’actualité « %s » est désormais publiée.', $news->getName())
                : sprintf('L’actualité « %s » a été passée en brouillon.', $news->getName())
        );

        return $this->redirectToRoute('admin_news_index');
    }

    #[Route('/{id}/delete', name: 'admin_news_delete', methods: ['POST'])]
    public function delete(
        News $news,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        if (!$this->isCsrfTokenValid('delete_news_' . $news->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Jeton de sécurité invalide.');
            return $this->redirectToRoute('admin_news_index');
        }

        $newsId = $news->getId();
        $newsTitle = $news->getName();
        $imageFilename = $news->getImage();
        $reason = trim((string) $request->request->get('reason', ''));

        $entityManager->remove($news);
        $entityManager->flush();

        $this->fileUploader->remove($imageFilename, 'news');

        $this->adminActionsLogger->warning('Suppression définitive d’une actualité', [
            'admin' => $this->getUser()?->getUserIdentifier(),
            'news_id' => $newsId,
            'news_title' => $newsTitle,
            'reason' => $reason !== '' ? $reason : 'Aucune raison précisée',
        ]);

        $this->addFlash('success', 'L’actualité a été supprimée.');

        return $this->redirectToRoute('admin_news_index');
    }
}