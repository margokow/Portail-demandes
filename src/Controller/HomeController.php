<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\DemandeRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(DemandeRepository $demandeRepository): Response
    {
        /** @var User $currentUser */
        $currentUser = $this->getUser();

        // Stats agent (ses demandes)
        $myDraft = $demandeRepository->count(['createdBy' => $currentUser, 'statut' => 'BROUILLON']);
        $mySubmitted = $demandeRepository->count(['createdBy' => $currentUser, 'statut' => 'SOUMISE']);
        $myInProgress = $demandeRepository->count(['createdBy' => $currentUser, 'statut' => 'EN_COURS']);

        // Stats valideur/admin
        $toTreat = 0;
        $inProgress = 0;

        if ($this->isGranted('ROLE_VALIDATEUR') || $this->isGranted('ROLE_ADMIN')) {
            $toTreat = $demandeRepository->count(['statut' => 'SOUMISE']);
            $inProgress = $demandeRepository->count(['statut' => 'EN_COURS']);
        }

        return $this->render('home/index.html.twig', [
            'myDraft' => $myDraft,
            'mySubmitted' => $mySubmitted,
            'myInProgress' => $myInProgress,
            'toTreat' => $toTreat,
            'inProgress' => $inProgress,
        ]);
    }
}
