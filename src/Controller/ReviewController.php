<?php

namespace App\Controller;

use App\Entity\Review;
use App\Entity\User;
use App\Repository\ReviewRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/avis')]
class ReviewController extends AbstractController
{
    #[Route('/professionnel/{id}', name: 'app_review_professional', requirements: ['id' => '\d+'])]
    public function professional(int $id, UserRepository $userRepository, ReviewRepository $reviewRepository): Response
    {
        $professional = $userRepository->find($id);
        if (!$professional) {
            throw $this->createNotFoundException();
        }

        return $this->render('review/professional.html.twig', [
            'professional' => $professional,
            'reviews' => $reviewRepository->findBy(['target' => $professional], ['createdAt' => 'DESC']),
            'average' => $reviewRepository->averageRatingFor($professional),
        ]);
    }

    #[Route('/professionnel/{id}/ajouter', name: 'app_review_new', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function new(int $id, Request $request, UserRepository $userRepository, EntityManagerInterface $em): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $target = $userRepository->find($id);
        if (!$target) {
            throw $this->createNotFoundException();
        }

        $review = new Review();
        $review->setAuthor($user);
        $review->setTarget($target);
        $review->setRating((int) $request->request->get('rating', 5));
        $review->setComment((string) $request->request->get('comment'));

        $em->persist($review);
        $em->flush();

        $this->addFlash('success', 'Merci pour votre avis !');
        return $this->redirectToRoute('app_review_professional', ['id' => $id]);
    }
}
