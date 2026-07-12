<?php

namespace App\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/profil')]
class ProfileController extends AbstractController
{
    #[Route('', name: 'app_profile_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, EntityManagerInterface $em): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        if ($request->isMethod('POST')) {
            $user->setFirstName((string) $request->request->get('firstName'));
            $user->setLastName((string) $request->request->get('lastName'));
            $user->setPhone((string) $request->request->get('phone') ?: null);
            $user->setCompanyName((string) $request->request->get('companyName') ?: null);
            $user->setAddress((string) $request->request->get('address') ?: null);
            $user->setCity((string) $request->request->get('city') ?: null);

            $lat = $request->request->get('latitude');
            $lng = $request->request->get('longitude');
            $user->setLatitude($lat !== '' && $lat !== null ? (float) $lat : null);
            $user->setLongitude($lng !== '' && $lng !== null ? (float) $lng : null);

            $em->flush();
            $this->addFlash('success', 'Profil mis à jour avec succès.');
            return $this->redirectToRoute('app_profile_edit');
        }

        return $this->render('profile/edit.html.twig', ['user' => $user]);
    }
}
