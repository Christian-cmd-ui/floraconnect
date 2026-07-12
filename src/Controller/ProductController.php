<?php

namespace App\Controller;

use App\Entity\Category;
use App\Entity\Product;
use App\Entity\User;
use App\Repository\CategoryRepository;
use App\Repository\ProductRepository;
use App\Repository\ReviewRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\SluggerInterface;

#[Route('/produits')]
class ProductController extends AbstractController
{
    #[Route('', name: 'app_product_index', methods: ['GET'])]
    public function index(Request $request, ProductRepository $productRepository, CategoryRepository $categoryRepository): Response
    {
        $keyword = $request->query->get('q');
        $categoryId = $request->query->get('category') ? (int) $request->query->get('category') : null;
        $minPrice = $request->query->get('min') !== null && $request->query->get('min') !== '' ? (float) $request->query->get('min') : null;
        $maxPrice = $request->query->get('max') !== null && $request->query->get('max') !== '' ? (float) $request->query->get('max') : null;
        $city = $request->query->get('city');

        $products = $productRepository->search($keyword, $categoryId, $minPrice, $maxPrice, $city);

        return $this->render('product/index.html.twig', [
            'products' => $products,
            'categories' => $categoryRepository->findAll(),
            'filters' => compact('keyword', 'categoryId', 'minPrice', 'maxPrice', 'city'),
        ]);
    }

    #[Route('/nouveau', name: 'app_product_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em, CategoryRepository $categoryRepository, SluggerInterface $slugger): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $this->denyAccessUnlessGranted('ROLE_USER');
        if (!$user->isProfessional()) {
            $this->addFlash('error', 'Seuls les fleuristes et cultivateurs peuvent publier des produits.');
            return $this->redirectToRoute('app_dashboard');
        }

        if ($request->isMethod('POST')) {
            $product = new Product();
            $product->setName((string) $request->request->get('name'));
            $product->setDescription((string) $request->request->get('description'));
            $product->setPrice((string) $request->request->get('price', '0'));
            $product->setStock((int) $request->request->get('stock', 0));
            $product->setSeller($user);

            $category = $em->getRepository(Category::class)->find((int) $request->request->get('category'));
            $product->setCategory($category);

            /** @var UploadedFile|null $imageFile */
            $imageFile = $request->files->get('image');
            if ($imageFile) {
                $newFilename = $slugger->slug(pathinfo($imageFile->getClientOriginalName(), PATHINFO_FILENAME)).'-'.uniqid().'.'.$imageFile->guessExtension();
                try {
                    $imageFile->move($this->getParameter('kernel.project_dir').'/public/images/uploads', $newFilename);
                    $product->setImage($newFilename);
                } catch (FileException $e) {
                    $this->addFlash('error', "Erreur lors de l'envoi de l'image.");
                }
            }

            $em->persist($product);
            $em->flush();

            $this->addFlash('success', 'Produit publié avec succès.');
            return $this->redirectToRoute('app_product_show', ['id' => $product->getId()]);
        }

        return $this->render('product/new.html.twig', [
            'categories' => $categoryRepository->findAll(),
        ]);
    }

    #[Route('/{id}', name: 'app_product_show', requirements: ['id' => '\d+'])]
    public function show(Product $product, ReviewRepository $reviewRepository): Response
    {
        return $this->render('product/show.html.twig', [
            'product' => $product,
            'sellerRating' => $reviewRepository->averageRatingFor($product->getSeller()),
        ]);
    }

    #[Route('/{id}/modifier', name: 'app_product_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Request $request, Product $product, EntityManagerInterface $em, CategoryRepository $categoryRepository): Response
    {
        if ($product->getSeller() !== $this->getUser() && !$this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException();
        }

        if ($request->isMethod('POST')) {
            $product->setName((string) $request->request->get('name'));
            $product->setDescription((string) $request->request->get('description'));
            $product->setPrice((string) $request->request->get('price', '0'));
            $product->setStock((int) $request->request->get('stock', 0));
            $product->setIsActive((bool) $request->request->get('isActive', false));

            $category = $em->getRepository(Category::class)->find((int) $request->request->get('category'));
            $product->setCategory($category);

            $em->flush();

            $this->addFlash('success', 'Produit mis à jour.');
            return $this->redirectToRoute('app_product_show', ['id' => $product->getId()]);
        }

        return $this->render('product/edit.html.twig', [
            'product' => $product,
            'categories' => $categoryRepository->findAll(),
        ]);
    }

    #[Route('/{id}/supprimer', name: 'app_product_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Request $request, Product $product, EntityManagerInterface $em): Response
    {
        if ($product->getSeller() !== $this->getUser() && !$this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException();
        }

        if ($this->isCsrfTokenValid('delete-product-'.$product->getId(), $request->request->get('_token'))) {
            $em->remove($product);
            $em->flush();
            $this->addFlash('success', 'Produit supprimé.');
        }

        return $this->redirectToRoute('app_dashboard');
    }
}
