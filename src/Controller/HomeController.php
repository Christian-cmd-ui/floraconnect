<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\DecorationRequestRepository;
use App\Repository\OrderRepository;
use App\Repository\ProductRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(ProductRepository $productRepository): Response
    {
        return $this->render('home/index.html.twig', [
            'latestProducts' => $productRepository->findLatest(8),
        ]);
    }

    #[Route('/compte', name: 'app_dashboard')]
    public function dashboard(OrderRepository $orderRepository, DecorationRequestRepository $decorationRequestRepository): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        return $this->render('home/dashboard.html.twig', [
            'user' => $user,
            'orders' => $user->getOrders(),
            'products' => $user->getProducts(),
        ]);
    }
}
