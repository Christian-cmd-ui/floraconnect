<?php

namespace App\Controller;

use App\Entity\Order;
use App\Entity\User;
use App\Repository\OrderRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/commandes')]
class OrderController extends AbstractController
{
    #[Route('', name: 'app_order_index')]
    public function index(OrderRepository $orderRepository): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        return $this->render('order/index.html.twig', [
            'orders' => $orderRepository->findBy(['client' => $user], ['createdAt' => 'DESC']),
        ]);
    }

    #[Route('/{id}', name: 'app_order_show', requirements: ['id' => '\d+'])]
    public function show(Order $order): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $isSeller = false;
        foreach ($order->getItems() as $item) {
            if ($item->getProduct()->getSeller() === $user) {
                $isSeller = true;
                break;
            }
        }

        if ($order->getClient() !== $user && !$isSeller && !$this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException();
        }

        return $this->render('order/show.html.twig', ['order' => $order]);
    }

    #[Route('/{id}/statut', name: 'app_order_update_status', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function updateStatus(Request $request, Order $order, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        $status = (string) $request->request->get('status');
        if (array_key_exists($status, Order::STATUSES)) {
            $order->setStatus($status);
            $em->flush();
            $this->addFlash('success', 'Statut de la commande mis à jour.');
        }

        return $this->redirectToRoute('app_order_show', ['id' => $order->getId()]);
    }
}
