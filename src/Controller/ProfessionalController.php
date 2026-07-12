<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\ReviewRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/professionnels')]
class ProfessionalController extends AbstractController
{
    #[Route('', name: 'app_professional_index')]
    public function index(Request $request, UserRepository $userRepository, ReviewRepository $reviewRepository): Response
    {
        $type = $request->query->get('type');
        $city = $request->query->get('city');
        $lat = $request->query->get('lat') !== null && $request->query->get('lat') !== '' ? (float) $request->query->get('lat') : null;
        $lng = $request->query->get('lng') !== null && $request->query->get('lng') !== '' ? (float) $request->query->get('lng') : null;
        $radius = $request->query->get('radius') !== null && $request->query->get('radius') !== '' ? (float) $request->query->get('radius') : null;

        $professionals = $userRepository->searchProfessionals($type, $city, $lat, $lng, $radius);

        $ratings = [];
        foreach ($professionals as $professional) {
            $ratings[$professional->getId()] = $reviewRepository->averageRatingFor($professional);
        }

        return $this->render('profile/directory.html.twig', [
            'professionals' => $professionals,
            'ratings' => $ratings,
            'types' => User::TYPES,
            'filters' => compact('type', 'city', 'lat', 'lng', 'radius'),
        ]);
    }
}
