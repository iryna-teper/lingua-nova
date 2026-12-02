<?php

namespace App\Controller;

use App\Entity\Course;
use App\Form\AdminCourseType;
use App\Repository\CourseRepository;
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

#[Route('/admin/courses')]
#[IsGranted('ROLE_ADMIN')]
final class AdminCourseController extends AbstractController
{
    public function __construct(
        private LoggerInterface $adminActionsLogger,
        private FileUploader $fileUploader
    ) {
    }

    #[Route('', name: 'admin_courses_index', methods: ['GET'])]
    public function index(
        Request $request,
        CourseRepository $courseRepository,
        PaginatorInterface $paginator
    ): Response {
        $query = $courseRepository->createQueryBuilder('c')
            ->leftJoin('c.category', 'cat')
            ->leftJoin('c.level', 'lvl')
            ->addSelect('cat', 'lvl')
            ->orderBy('c.createdAt', 'DESC')
            ->getQuery();

        $pagination = $paginator->paginate(
            $query,
            $request->query->getInt('page', 1),
            8,
            [
                'sortFieldAllowList' => ['c.name', 'cat.name', 'lvl.name', 'c.price', 'c.isPublished', 'c.createdAt'],
            ]
        );

        return $this->render('admin/course/index.html.twig', [
            'pagination' => $pagination,
        ]);
    }

    #[Route('/new', name: 'admin_courses_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        CourseRepository $courseRepository,
        SluggerInterface $slugger
    ): Response {
        $course = new Course();
        $form = $this->createForm(AdminCourseType::class, $course);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $course->setSlug($this->createUniqueSlug((string) $course->getName(), $slugger, $courseRepository));

            /** @var UploadedFile|null $imageFile */
            $imageFile = $form->get('imageFile')->getData();
            if ($imageFile) {
                try {
                    $course->setImage($this->fileUploader->upload($imageFile, 'courses'));
                } catch (FileException) {
                    $this->addFlash('error', 'Erreur lors de l’envoi de l’image.');
                }
            }

            /** @var UploadedFile|null $programFile */
            $programFile = $form->get('programFile')->getData();
            if ($programFile) {
                try {
                    $course->setProgram($this->fileUploader->upload($programFile, 'programs'));
                } catch (FileException) {
                    $this->addFlash('error', 'Erreur lors de l’envoi du programme PDF.');
                }
            }

            $entityManager->persist($course);
            $entityManager->flush();

            $this->addFlash('success', 'La nouvelle formation a été créée avec succès.');

            return $this->redirectToRoute('admin_courses_index');
        }

        return $this->render('admin/course/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_courses_edit', methods: ['GET', 'POST'])]
    public function edit(
        Course $course,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        $form = $this->createForm(AdminCourseType::class, $course);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $course->setUpdatedAt(new \DateTimeImmutable());
            $filesToDelete = [];

            if ($form->has('removeImage') && $form->get('removeImage')->getData()) {
                if ($course->getImage()) {
                    $filesToDelete[] = ['file' => $course->getImage(), 'target' => 'courses'];
                }
                $course->setImage(null);
            }

            /** @var UploadedFile|null $imageFile */
            $imageFile = $form->get('imageFile')->getData();
            if ($imageFile) {
                $oldImage = $course->getImage();
                try {
                    $course->setImage($this->fileUploader->upload($imageFile, 'courses'));
                    if ($oldImage) {
                        $filesToDelete[] = ['file' => $oldImage, 'target' => 'courses'];
                    }
                } catch (FileException) {
                    $this->addFlash('error', 'Erreur lors de l’envoi de l’image.');
                }
            }

            if ($form->has('removeProgram') && $form->get('removeProgram')->getData()) {
                if ($course->getProgram()) {
                    $filesToDelete[] = ['file' => $course->getProgram(), 'target' => 'programs'];
                }
                $course->setProgram(null);
            }

            /** @var UploadedFile|null $programFile */
            $programFile = $form->get('programFile')->getData();
            if ($programFile) {
                $oldProgram = $course->getProgram();
                try {
                    $course->setProgram($this->fileUploader->upload($programFile, 'programs'));
                    if ($oldProgram) {
                        $filesToDelete[] = ['file' => $oldProgram, 'target' => 'programs'];
                    }
                } catch (FileException) {
                    $this->addFlash('error', 'Erreur lors de l’envoi du programme PDF.');
                }
            }

            $entityManager->flush();

            foreach ($filesToDelete as $item) {
                $this->fileUploader->remove($item['file'], $item['target']);
            }

            $this->addFlash('success', 'La formation a été mise à jour.');

            return $this->redirectToRoute('admin_courses_index');
        }

        return $this->render('admin/course/edit.html.twig', [
            'course' => $course,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/toggle-status', name: 'admin_courses_toggle_status', methods: ['POST'])]
    public function toggleStatus(
        Course $course,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        if (!$this->isCsrfTokenValid('toggle_course_' . $course->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Jeton de sécurité invalide.');
            return $this->redirectToRoute('admin_courses_index');
        }

        $course->setIsPublished(!$course->isPublished());
        $course->setUpdatedAt(new \DateTimeImmutable());
        $entityManager->flush();

        $this->addFlash(
            'success',
            $course->isPublished()
                ? sprintf('La formation « %s » est désormais visible.', $course->getName())
                : sprintf('La formation « %s » a été masquée.', $course->getName())
        );

        return $this->redirectToRoute('admin_courses_index');
    }

    #[Route('/{id}/delete', name: 'admin_courses_delete', methods: ['POST'])]
    public function delete(
        Course $course,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        if (!$this->isCsrfTokenValid('delete_course_' . $course->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Jeton de sécurité invalide.');
            return $this->redirectToRoute('admin_courses_index');
        }

        if ($course->getEnrollments()->count() > 0) {
            $this->addFlash('warning', 'Impossible de supprimer cette formation car des apprenants y sont déjà inscrits. Vous pouvez la masquer.');
            return $this->redirectToRoute('admin_courses_index');
        }

        if ($course->getCourseComments()->count() > 0) {
            $this->addFlash('warning', 'Impossible de supprimer cette formation car elle contient des avis. Vous pouvez la masquer.');
            return $this->redirectToRoute('admin_courses_index');
        }

        $courseId = $course->getId();
        $courseName = $course->getName();
        $imageFilename = $course->getImage();
        $programFilename = $course->getProgram();
        $reason = trim((string) $request->request->get('reason', ''));

        $entityManager->remove($course);
        $entityManager->flush();

        $this->fileUploader->remove($imageFilename, 'courses');
        $this->fileUploader->remove($programFilename, 'programs');

        $this->adminActionsLogger->warning('Suppression définitive d’une formation', [
            'admin' => $this->getUser()?->getUserIdentifier(),
            'course_id' => $courseId,
            'course_name' => $courseName,
            'reason' => $reason !== '' ? $reason : 'Aucune raison précisée',
        ]);

        $this->addFlash('success', 'La formation a été supprimée.');

        return $this->redirectToRoute('admin_courses_index');
    }

    private function createUniqueSlug(
        string $name,
        SluggerInterface $slugger,
        CourseRepository $courseRepository
    ): string {
        $base = $slugger->slug($name)->lower()->toString();
        $slug = $base;
        $suffix = 2;

        while ($courseRepository->findOneBy(['slug' => $slug]) !== null) {
            $slug = $base . '-' . $suffix;
            ++$suffix;
        }

        return $slug;
    }
}