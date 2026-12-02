<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\ContactType;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Attribute\Route;

final class ContactController extends AbstractController
{
    #[Route('/contact', name: 'app_contact', methods: ['GET', 'POST'])]
    public function index(
        Request $request,
        UserRepository $userRepository,
        MailerInterface $mailer
    ): Response {
        $activeUsers = $userRepository->findBy(['isDisabled' => false], ['firstName' => 'ASC']);
        $admins = array_values(array_filter(
            $activeUsers,
            static fn (User $u): bool => in_array('ROLE_ADMIN', $u->getRoles(), true)
        ));

        $defaultData = [];
        /** @var User|null $currentUser */
        $currentUser = $this->getUser();
        if ($currentUser instanceof User) {
            $defaultData['fullName'] = trim($currentUser->getFirstName() . ' ' . $currentUser->getLastName());
            $defaultData['email'] = $currentUser->getEmail();
        }

        $form = $this->createForm(ContactType::class, $defaultData, [
            'admins' => $admins,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();
            /** @var User $recipient */
            $recipient = $data['recipient'];

            $email = (new Email())
                ->from('contact@linguanova.com')
                ->replyTo((string) $data['email'])
                ->to((string) $recipient->getEmail())
                ->subject('[LinguaNova Contact] ' . $data['subject'])
                ->text(sprintf(
                    "Bonjour %s,\n\nVous avez reçu un nouveau message depuis le formulaire de contact LinguaNova.\n\nExpéditeur : %s (%s)\nSujet : %s\n\nMessage :\n%s",
                    $recipient->getFirstName(),
                    $data['fullName'],
                    $data['email'],
                    $data['subject'],
                    $data['message']
                ));

            try {
                $mailer->send($email);
            } catch (TransportExceptionInterface) {

            }

            $this->addFlash(
                'success',
                sprintf(
                    'Merci %s, votre message a bien été transmis à %s %s.',
                    $data['fullName'],
                    $recipient->getFirstName(),
                    $recipient->getLastName()
                )
            );

            return $this->redirectToRoute('app_contact');
        }

        return $this->render('contact/index.html.twig', [
            'form' => $form,
        ]);
    }
}