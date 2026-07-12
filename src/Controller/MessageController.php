<?php

namespace App\Controller;

use App\Entity\Message;
use App\Entity\User;
use App\Repository\MessageRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/messagerie')]
class MessageController extends AbstractController
{
    #[Route('', name: 'app_message_inbox')]
    public function inbox(MessageRepository $messageRepository): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        return $this->render('message/inbox.html.twig', [
            'conversations' => $messageRepository->findConversationsFor($user),
        ]);
    }

    #[Route('/{id}', name: 'app_message_conversation', requirements: ['id' => '\d+'])]
    public function conversation(int $id, UserRepository $userRepository, MessageRepository $messageRepository, EntityManagerInterface $em): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $contact = $userRepository->find($id);
        if (!$contact) {
            throw $this->createNotFoundException();
        }

        $messages = $messageRepository->findConversation($user, $contact);

        // Marquer les messages reçus comme lus
        foreach ($messages as $message) {
            if ($message->getRecipient() === $user && !$message->isRead()) {
                $message->setIsRead(true);
            }
        }
        $em->flush();

        return $this->render('message/conversation.html.twig', [
            'contact' => $contact,
            'messages' => $messages,
        ]);
    }

    #[Route('/{id}/envoyer', name: 'app_message_send', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function send(int $id, Request $request, UserRepository $userRepository, EntityManagerInterface $em): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $recipient = $userRepository->find($id);
        if (!$recipient) {
            throw $this->createNotFoundException();
        }

        $content = trim((string) $request->request->get('content'));
        if ($content !== '') {
            $message = new Message();
            $message->setSender($user);
            $message->setRecipient($recipient);
            $message->setContent($content);
            $em->persist($message);
            $em->flush();
        }

        return $this->redirectToRoute('app_message_conversation', ['id' => $id]);
    }
}
