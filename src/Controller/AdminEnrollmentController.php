<?php

namespace App\Controller;

use App\Entity\Enrollment;
use App\Enum\EnrollmentStatus;
use App\Repository\EnrollmentRepository;
use App\Service\PdfGenerator;
use Doctrine\ORM\EntityManagerInterface;
use Knp\Component\Pager\PaginatorInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/enrollments')]
#[IsGranted('ROLE_ADMIN')]
final class AdminEnrollmentController extends AbstractController
{
    public function __construct(private LoggerInterface $adminActionsLogger)
    {
    }

    #[Route('', name: 'admin_enrollments_index', methods: ['GET'])]
    public function index(
        Request $request,
        EnrollmentRepository $enrollmentRepository,
        PaginatorInterface $paginator
    ): Response {
        $statusFilter = $request->query->getString('status');
        $search = trim($request->query->getString('q'));

        $qb = $enrollmentRepository->createAdminFilterQueryBuilder($statusFilter, $search);

        $pagination = $paginator->paginate(
            $qb,
            $request->query->getInt('page', 1),
            10,
            [
                'defaultSortFieldName' => 'e.createdAt',
                'defaultSortDirection' => 'desc',
                'sortFieldAllowList' => [
                    'e.invoiceNumber',
                    'u.firstName',
                    'c.name',
                    'e.price',
                    'e.createdAt',
                    'e.status',
                ],
            ]
        );

        return $this->render('admin/enrollment/index.html.twig', [
            'pagination' => $pagination,
            'statusFilter' => $statusFilter,
            'search' => $search,
            'stats' => $enrollmentRepository->getStats(),
        ]);
    }

    #[Route('/{id}/invoice.pdf', name: 'admin_enrollments_invoice_pdf', methods: ['GET'])]
    public function downloadInvoicePdf(Enrollment $enrollment, PdfGenerator $pdfGenerator): Response
    {
        return $pdfGenerator->renderPdfResponse(
            'pdf/invoice.html.twig',
            ['enrollment' => $enrollment],
            sprintf('facture-%s.pdf', $enrollment->getInvoiceNumber())
        );
    }

    #[Route('/{id}/cancel', name: 'admin_enrollments_cancel', methods: ['POST'])]
    public function cancel(
        Enrollment $enrollment,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        if (!$this->isCsrfTokenValid('cancel_enrollment_' . $enrollment->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Jeton de sécurité invalide.');
            return $this->redirectToRoute('admin_enrollments_index');
        }

        if ($enrollment->getStatus() === EnrollmentStatus::Cancelled->value) {
            $this->addFlash('info', 'Cette inscription est déjà annulée.');
            return $this->redirectToRoute('admin_enrollments_index');
        }

        $reason = trim((string) $request->request->get('cancel_reason', ''));
        $enrollment->setStatus(EnrollmentStatus::Cancelled->value);
        $enrollment->setCancelledAt(new \DateTimeImmutable());
        $enrollment->setCancelReason($reason !== '' ? $reason : 'Annulée par un administrateur');
        $entityManager->flush();

        $this->adminActionsLogger->warning('Annulation d’une inscription par un administrateur', [
            'admin' => $this->getUser()?->getUserIdentifier(),
            'invoice' => $enrollment->getInvoiceNumber(),
            'student' => $enrollment->getUser()?->getEmail(),
            'course' => $enrollment->getCourse()?->getName(),
            'reason' => $enrollment->getCancelReason(),
        ]);

        $this->addFlash('success', sprintf('L’inscription %s a été annulée.', $enrollment->getInvoiceNumber()));

        return $this->redirectToRoute('admin_enrollments_index');
    }

    #[Route('/{id}/reactivate', name: 'admin_enrollments_reactivate', methods: ['POST'])]
    public function reactivate(
        Enrollment $enrollment,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        if (!$this->isCsrfTokenValid('reactivate_enrollment_' . $enrollment->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Jeton de sécurité invalide.');
            return $this->redirectToRoute('admin_enrollments_index');
        }

        if ($enrollment->getStatus() !== EnrollmentStatus::Cancelled->value) {
            $this->addFlash('info', 'Cette inscription est déjà active.');
            return $this->redirectToRoute('admin_enrollments_index');
        }

        $enrollment->setStatus(EnrollmentStatus::Paid->value);
        $enrollment->setCancelledAt(null);
        $enrollment->setCancelReason(null);
        $enrollment->setPaidAt(new \DateTimeImmutable());
        $entityManager->flush();

        $this->adminActionsLogger->info('Réactivation d’une inscription par un administrateur', [
            'admin' => $this->getUser()?->getUserIdentifier(),
            'invoice' => $enrollment->getInvoiceNumber(),
            'student' => $enrollment->getUser()?->getEmail(),
            'course' => $enrollment->getCourse()?->getName(),
        ]);

        $this->addFlash('success', sprintf('L’inscription %s a été réactivée.', $enrollment->getInvoiceNumber()));

        return $this->redirectToRoute('admin_enrollments_index');
    }
}