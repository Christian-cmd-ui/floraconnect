<?php

namespace App\Controller;

use App\Entity\DecorationRequest;
use App\Entity\User;
use App\Repository\DecorationRequestRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/decoration')]
class DecorationController extends AbstractController
{
    #[Route('', name: 'app_decoration_index')]
    public function index(DecorationRequestRepository $repository): Response
    {
        return $this->render('decoration/index.html.twig', [
            'requests' => $repository->findOpenRequests(),
        ]);
    }

    #[Route('/nouvelle', name: 'app_decoration_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        if ($request->isMethod('POST')) {
            $decoRequest = new DecorationRequest();
            $decoRequest->setClient($user);
            $decoRequest->setEventType((string) $request->request->get('eventType'));
            $decoRequest->setEventLocation((string) $request->request->get('eventLocation'));
            $decoRequest->setDescription((string) $request->request->get('description'));
            $budget = $request->request->get('budget');
            $decoRequest->setBudget($budget !== '' ? (string) $budget : null);

            $eventDate = $request->request->get('eventDate');
            if ($eventDate) {
                $decoRequest->setEventDate(new \DateTimeImmutable($eventDate));
            }

            $em->persist($decoRequest);
            $em->flush();

            $this->addFlash('success', 'Votre demande de décoration a été publiée.');
            return $this->redirectToRoute('app_decoration_index');
        }

        return $this->render('decoration/new.html.twig');
    }

    #[Route('/{id}', name: 'app_decoration_show', requirements: ['id' => '\d+'])]
    public function show(DecorationRequest $decorationRequest): Response
    {
        return $this->render('decoration/show.html.twig', ['decorationRequest' => $decorationRequest]);
    }

    #[Route('/{id}/accepter', name: 'app_decoration_accept', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function accept(DecorationRequest $decorationRequest, EntityManagerInterface $em): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $this->denyAccessUnlessGranted('ROLE_DECORATEUR');

        $decorationRequest->setDecorateur($user);
        $decorationRequest->setStatus(DecorationRequest::STATUS_ACCEPTED);
        $em->flush();

        $this->addFlash('success', 'Vous avez accepté cette demande de décoration.');
        return $this->redirectToRoute('app_decoration_show', ['id' => $decorationRequest->getId()]);
    }
}
