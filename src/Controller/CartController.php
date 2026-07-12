<?php

namespace App\Controller;

use App\Entity\Order;
use App\Entity\OrderItem;
use App\Entity\User;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/panier')]
class CartController extends AbstractController
{
    private const SESSION_KEY = 'cart';

    #[Route('', name: 'app_cart_show', methods: ['GET'])]
    public function show(RequestStack $requestStack, ProductRepository $productRepository): Response
    {
        $cart = $requestStack->getSession()->get(self::SESSION_KEY, []);
        $items = [];
        $total = 0.0;

        foreach ($cart as $productId => $quantity) {
            $product = $productRepository->find($productId);
            if (!$product) {
                continue;
            }
            $subtotal = (float) $product->getPrice() * $quantity;
            $total += $subtotal;
            $items[] = ['product' => $product, 'quantity' => $quantity, 'subtotal' => $subtotal];
        }

        return $this->render('order/cart.html.twig', [
            'items' => $items,
            'total' => $total,
        ]);
    }

    #[Route('/ajouter/{id}', name: 'app_cart_add', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function add(int $id, Request $request, RequestStack $requestStack): Response
    {
        $quantity = max(1, (int) $request->request->get('quantity', 1));
        $session = $requestStack->getSession();
        $cart = $session->get(self::SESSION_KEY, []);
        $cart[$id] = ($cart[$id] ?? 0) + $quantity;
        $session->set(self::SESSION_KEY, $cart);

        $this->addFlash('success', 'Produit ajouté au panier.');

        return $this->redirectToRoute('app_cart_show');
    }

    #[Route('/retirer/{id}', name: 'app_cart_remove', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function remove(int $id, RequestStack $requestStack): Response
    {
        $session = $requestStack->getSession();
        $cart = $session->get(self::SESSION_KEY, []);
        unset($cart[$id]);
        $session->set(self::SESSION_KEY, $cart);

        return $this->redirectToRoute('app_cart_show');
    }

    #[Route('/valider', name: 'app_cart_checkout', methods: ['GET', 'POST'])]
    public function checkout(Request $request, RequestStack $requestStack, ProductRepository $productRepository, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');
        $session = $requestStack->getSession();
        $cart = $session->get(self::SESSION_KEY, []);

        if (empty($cart)) {
            $this->addFlash('error', 'Votre panier est vide.');
            return $this->redirectToRoute('app_cart_show');
        }

        if ($request->isMethod('POST')) {
            /** @var User $user */
            $user = $this->getUser();

            $order = new Order();
            $order->setClient($user);
            $order->setDeliveryAddress((string) $request->request->get('deliveryAddress'));

            foreach ($cart as $productId => $quantity) {
                $product = $productRepository->find($productId);
                if (!$product) {
                    continue;
                }
                $item = new OrderItem();
                $item->setProduct($product);
                $item->setQuantity($quantity);
                $item->setUnitPrice($product->getPrice());
                $order->addItem($item);
            }

            $order->recalculateTotal();

            $em->persist($order);
            $em->flush();

            $session->remove(self::SESSION_KEY);

            $this->addFlash('success', 'Votre commande a été enregistrée.');
            return $this->redirectToRoute('app_order_show', ['id' => $order->getId()]);
        }

        return $this->render('order/checkout.html.twig');
    }
}
