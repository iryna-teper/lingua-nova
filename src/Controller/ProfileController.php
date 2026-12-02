<?php

namespace App\Controller;

use App\Enum\EnrollmentStatus;
use App\Entity\Enrollment;
use App\Entity\User;
use App\Form\ChangePasswordType;
use App\Form\ProfileEditType;
use App\Service\FileUploader;
use App\Service\PdfGenerator;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class ProfileController extends AbstractController
{
    #[Route('/profile', name: 'app_profile', methods: ['GET'])]
    public function index(): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        return $this->render('profile/index.html.twig', [
            'user' => $user,
        ]);
    }

    #[Route('/profile/edit', name: 'app_profile_edit', methods: ['GET', 'POST'])]
    public function edit(
        Request $request,
        EntityManagerInterface $entityManager,
        FileUploader $fileUploader
    ): Response {
        /** @var User $user */
        $user = $this->getUser();

        $form = $this->createForm(ProfileEditType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $oldAvatar = null;

            /** @var UploadedFile|null $avatarFile */
            $avatarFile = $form->get('avatarFile')->getData();
            if ($avatarFile instanceof UploadedFile) {
                $previousImage = $user->getImage();
                try {
                    $user->setImage($fileUploader->upload($avatarFile, 'users'));
                    $oldAvatar = $previousImage;
                } catch (FileException) {
                    $this->addFlash('error', 'Impossible de téléverser la photo de profil.');
                }
            }

            $user->setUpdatedAt(new \DateTimeImmutable());
            $entityManager->flush();

            if ($oldAvatar) {
                $fileUploader->remove($oldAvatar, 'users');
            }

            $this->addFlash('success', 'Vos informations personnelles ont été mises à jour.');

            return $this->redirectToRoute('app_profile');
        }

        return $this->render('profile/edit.html.twig', [
            'user' => $user,
            'form' => $form,
        ]);
    }

    #[Route('/profile/password', name: 'app_profile_password', methods: ['GET', 'POST'])]
    public function changePassword(
        Request $request,
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $entityManager
    ): Response {
        /** @var User $user */
        $user = $this->getUser();

        $form = $this->createForm(ChangePasswordType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $plainNewPassword = (string) $form->get('newPassword')->getData();
            $hashedPassword = $passwordHasher->hashPassword($user, $plainNewPassword);

            $user->setPassword($hashedPassword);
            $user->setUpdatedAt(new \DateTimeImmutable());
            $entityManager->flush();

            $this->addFlash('success', 'Votre mot de passe a été modifié avec succès.');

            return $this->redirectToRoute('app_profile');
        }

        return $this->render('profile/password.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/profile/invoice/{id}.pdf', name: 'app_profile_invoice_pdf', methods: ['GET'])]
    public function downloadInvoicePdf(Enrollment $enrollment, PdfGenerator $pdfGenerator): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        if ($enrollment->getUser()?->getId() !== $user->getId()) {
            throw $this->createAccessDeniedException('Vous n’avez pas accès à cette facture.');
        }

        return $pdfGenerator->renderPdfResponse(
            'pdf/invoice.html.twig',
            ['enrollment' => $enrollment],
            sprintf('facture-%s.pdf', $enrollment->getInvoiceNumber())
        );
    }
    #[Route('/profile/enrollment/{id}/cancel', name: 'app_profile_enrollment_cancel', methods: ['POST'])]
    public function cancelEnrollment(
        Enrollment $enrollment,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        /** @var User $user */
        $user = $this->getUser();

        if ($enrollment->getUser()?->getId() !== $user->getId()) {
            throw $this->createAccessDeniedException('Vous n’avez pas accès à cette inscription.');
        }

        if (!$this->isCsrfTokenValid('cancel_my_enrollment_' . $enrollment->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Jeton de sécurité invalide.');
            return $this->redirectToRoute('app_profile');
        }

        if ($enrollment->getStatus() === EnrollmentStatus::Cancelled->value) {
            $this->addFlash('info', 'Cette inscription est déjà annulée.');
            return $this->redirectToRoute('app_profile');
        }

        $enrollment->setStatus(EnrollmentStatus::Cancelled->value);
        $enrollment->setCancelledAt(new \DateTimeImmutable());
        $enrollment->setCancelReason('Annulée par l’apprenant depuis son espace personnel');
        $entityManager->flush();

        $this->addFlash(
            'success',
            sprintf('Votre inscription à la formation « %s » a été annulée et remboursée.', $enrollment->getCourse()?->getName())
        );

        return $this->redirectToRoute('app_profile');
    }
}