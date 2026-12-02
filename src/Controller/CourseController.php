<?php

namespace App\Controller;

use App\Entity\CourseComment;
use App\Entity\User;
use App\Form\CourseCommentType;
use App\Repository\CourseCategoryRepository;
use App\Repository\CourseCommentRepository;
use App\Repository\CourseRepository;
use App\Repository\EnrollmentRepository;
use App\Service\PdfGenerator;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class CourseController extends AbstractController
{
    #[Route('/courses', name: 'app_courses', methods: ['GET'])]
    public function index(
        Request $request,
        CourseRepository $courseRepository,
        CourseCategoryRepository $categoryRepository
    ): Response {
        $categories = $categoryRepository->findBy([], ['name' => 'ASC']);
        $selectedSlug = $request->query->getString('category');
        $selectedCategory = null;

        if ($selectedSlug !== '') {
            $selectedCategory = $categoryRepository->findOneBy(['slug' => $selectedSlug]);
            $courses = $selectedCategory ? $courseRepository->findPublished($selectedCategory) : [];
        } else {
            $courses = $courseRepository->findPublished();
        }

        return $this->render('course/index.html.twig', [
            'courses' => $courses,
            'categories' => $categories,
            'selectedCategory' => $selectedCategory,
            'selectedSlug' => $selectedSlug,
        ]);
    }

    #[Route('/courses/{slug}', name: 'app_course_show', methods: ['GET', 'POST'])]
    public function show(
        string $slug,
        Request $request,
        CourseRepository $courseRepository,
        CourseCommentRepository $commentRepository,
        EnrollmentRepository $enrollmentRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $course = $courseRepository->findOneBy(['slug' => $slug]);

        if (!$course || !$course->isPublished()) {
            throw $this->createNotFoundException('Cette formation est introuvable ou non publiée.');
        }

        $comments = $commentRepository->findBy(
            [
                'course' => $course,
                'isDisabled' => false,
            ],
            ['createdAt' => 'DESC']
        );

        $averageRating = null;
        if (count($comments) > 0) {
            $sum = array_sum(array_map(static fn (CourseComment $c) => (int) $c->getRating(), $comments));
            $averageRating = round($sum / count($comments), 1);
        }

        /** @var User|null $user */
        $user = $this->getUser();
        $existingComment = null;
        $alreadyCommented = false;
        $userEnrollment = null;
        $commentFormView = null;

        if ($user instanceof User) {
            $existingComment = $commentRepository->findOneBy([
                'course' => $course,
                'user' => $user,
            ]);

            $isReformulating = $existingComment !== null && $existingComment->isDisabled();
            $alreadyCommented = $existingComment !== null && !$existingComment->isDisabled();

            $userEnrollment = $enrollmentRepository->findOneBy([
                'course' => $course,
                'user' => $user,
            ]);

            if ($existingComment === null || $isReformulating) {
                $comment = $existingComment ?? new CourseComment();
                $form = $this->createForm(CourseCommentType::class, $comment);
                $form->handleRequest($request);

                if ($form->isSubmitted() && $form->isValid()) {
                    if ($isReformulating) {
                        $comment->setIsDisabled(false);
                        $comment->setModerationMessage(null);
                        $entityManager->flush();

                        $this->addFlash('success', 'Votre avis reformulé a bien été publié.');
                    } else {
                        $comment->setCourse($course);
                        $comment->setUser($user);

                        $entityManager->persist($comment);
                        $entityManager->flush();

                        $this->addFlash('success', 'Merci ! Votre avis a bien été publié.');
                    }

                    return $this->redirectToRoute('app_course_show', ['slug' => $course->getSlug()]);
                }

                $commentFormView = $form->createView();
            }
        }

        $cart = $request->getSession()->get('cart', []);
        $inCart = in_array($course->getId(), $cart, true);

        return $this->render('course/show.html.twig', [
            'course' => $course,
            'comments' => $comments,
            'averageRating' => $averageRating,
            'existingComment' => $existingComment,
            'alreadyCommented' => $alreadyCommented,
            'userEnrollment' => $userEnrollment,
            'commentForm' => $commentFormView,
            'inCart' => $inCart,
        ]);
    }

    #[Route('/courses/{slug}/program.pdf', name: 'app_course_program_pdf', methods: ['GET'])]
    public function downloadProgramPdf(
        string $slug,
        CourseRepository $courseRepository,
        PdfGenerator $pdfGenerator
    ): Response {
        $course = $courseRepository->findOneBy(['slug' => $slug]);

        if (!$course || !$course->isPublished()) {
            throw $this->createNotFoundException('Cette formation est introuvable.');
        }

        return $pdfGenerator->renderPdfResponse(
            'pdf/course_program.html.twig',
            ['course' => $course],
            sprintf('programme-%s.pdf', $course->getSlug())
        );
    }
}