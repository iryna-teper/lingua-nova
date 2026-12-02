<?php

namespace App\Controller;

use App\Entity\Course;
use App\Entity\Enrollment;
use App\Entity\User;
use App\Repository\CourseRepository;
use App\Repository\EnrollmentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/cart')]
#[IsGranted('ROLE_USER')]
final class CartController extends AbstractController
{
// panier d'inscription aux cours 
    #[Route('', name: 'app_cart_index', methods: ['GET'])]
    public function index(
        Request $request,
        CourseRepository $courseRepository,
        EnrollmentRepository $enrollmentRepository
    ): Response {
        /** @var User $user */
        $user = $this->getUser();
        $session = $request->getSession();
        $cartIds = $session->get('cart', []);

        $courses = [];
        $validIds = [];
        $total = 0.0;

        foreach ($cartIds as $courseId) {
            $course = $courseRepository->find((int) $courseId);
            if (!$course || !$course->isPublished()) {
                continue;
            }

            $existingEnrollment = $enrollmentRepository->findOneBy([
                'user' => $user,
                'course' => $course,
            ]);
            if ($existingEnrollment && $existingEnrollment->getStatus() !== 'cancelled') {
                continue;
            }

            $courses[] = $course;
            $validIds[] = $course->getId();
            $total += (float) $course->getPrice();
        }

        $session->set('cart', $validIds);

        return $this->render('cart/index.html.twig', [
            'courses' => $courses,
            'total' => $total,
        ]);
    }
   //ajout d'un cours au panier
    #[Route('/add/{id}', name: 'app_cart_add', methods: ['POST'])]
    public function add(
        Course $course,
        Request $request,
        EnrollmentRepository $enrollmentRepository
    ): Response {
        if (!$this->isCsrfTokenValid('add_to_cart_' . $course->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Jeton de sécurité invalide.');
            return $this->redirectToRoute('app_course_show', ['slug' => $course->getSlug()]);
        }

        if (!$course->isPublished()) {
            $this->addFlash('warning', 'Cette formation n’est pas disponible à l’inscription.');
            return $this->redirectToRoute('app_courses');
        }

        /** @var User $user */
        $user = $this->getUser();

        $existingEnrollment = $enrollmentRepository->findOneBy([
            'user' => $user,
            'course' => $course,
        ]);
        if ($existingEnrollment && $existingEnrollment->getStatus() !== 'cancelled') {
            $this->addFlash('info', 'Vous êtes déjà inscrit à cette formation.');
            return $this->redirectToRoute('app_course_show', ['slug' => $course->getSlug()]);
        }

        $session = $request->getSession();
        $cart = $session->get('cart', []);

        if (!in_array($course->getId(), $cart, true)) {
            $cart[] = $course->getId();
            $session->set('cart', $cart);
            $this->addFlash('success', sprintf('La formation « %s » a été ajoutée à votre panier.', $course->getName()));
        } else {
            $this->addFlash('info', 'Cette formation est déjà dans votre panier.');
        }

        return $this->redirectToRoute('app_cart_index');
    }

    //suppression d'un cours du panier
    #[Route('/remove/{id}', name: 'app_cart_remove', methods: ['POST'])]
    public function remove(Course $course, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('remove_from_cart_' . $course->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Jeton de sécurité invalide.');
            return $this->redirectToRoute('app_cart_index');
        }

        $session = $request->getSession();
        $cart = $session->get('cart', []);
        $cart = array_values(array_filter($cart, static fn ($id): bool => (int) $id !== $course->getId()));
        $session->set('cart', $cart);

        $this->addFlash('success', sprintf('La formation « %s » a été retirée du panier.', $course->getName()));

        return $this->redirectToRoute('app_cart_index');
    }
// validation du panier et création des inscriptions
    #[Route('/checkout', name: 'app_cart_checkout', methods: ['POST'])]
    public function checkout(
        Request $request,
        CourseRepository $courseRepository,
        EnrollmentRepository $enrollmentRepository,
        EntityManagerInterface $entityManager
    ): Response {
        if (!$this->isCsrfTokenValid('cart_checkout', (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Jeton de sécurité invalide.');
            return $this->redirectToRoute('app_cart_index');
        }

        /** @var User $user */
        $user = $this->getUser();
        $session = $request->getSession();
        $cartIds = $session->get('cart', []);

        if (empty($cartIds)) {
            $this->addFlash('warning', 'Votre panier est vide.');
            return $this->redirectToRoute('app_courses');
        }

        $allowedMethods = ['Carte bancaire', 'Bancontact', 'Virement SEPA'];
        $paymentMethod = (string) $request->request->get('payment_method', 'Carte bancaire');
        if (!in_array($paymentMethod, $allowedMethods, true)) {
            $paymentMethod = 'Carte bancaire';
        }

        $createdCount = 0;
        $now = new \DateTimeImmutable();

        foreach ($cartIds as $courseId) {
            $course = $courseRepository->find((int) $courseId);
            if (!$course || !$course->isPublished()) {
                continue;
            }

            $existingEnrollment = $enrollmentRepository->findOneBy([
                'user' => $user,
                'course' => $course,
            ]);

            if ($existingEnrollment) {
                if ($existingEnrollment->getStatus() !== 'cancelled') {
                    continue;
                }
//reactivation de l'inscription annulée
                $existingEnrollment->setStatus('paid');
                $existingEnrollment->setCancelledAt(null);
                $existingEnrollment->setCancelReason(null);
                $existingEnrollment->setPaymentMethod($paymentMethod);
                $existingEnrollment->setPrice((string) $course->getPrice());
                $existingEnrollment->setPaidAt($now);
                $createdCount++;
                continue;
            }
            
            // Création d'une nouvelle inscription au cours
            $enrollment = new Enrollment();
            $enrollment->setUser($user);
            $enrollment->setCourse($course);
            $enrollment->setPrice((string) $course->getPrice());
            $enrollment->setStatus('paid');
            $enrollment->setPaymentMethod($paymentMethod);
            $enrollment->setPaidAt($now);
            $enrollment->setInvoiceNumber(sprintf(
                'INV-%s-%s',
                $now->format('Ymd'),
                strtoupper(substr(bin2hex(random_bytes(3)), 0, 6))
            ));

            $entityManager->persist($enrollment);
            $createdCount++;
        }

        if ($createdCount > 0) {
            $entityManager->flush();
            $session->remove('cart');

            $this->addFlash(
                'success',
                sprintf('Félicitations ! Votre inscription à %d formation(s) est confirmée.', $createdCount)
            );
        } else {
            $session->remove('cart');
            $this->addFlash('info', 'Aucune nouvelle inscription n’a été enregistrée.');
        }

        return $this->redirectToRoute('app_profile');
    }
}