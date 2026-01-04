<?php

namespace App\Controller;

use App\Entity\Demande;
use App\Entity\User;
use App\Form\DemandeType;
use App\Repository\DemandeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
#[Route('/demande')]
final class DemandeController extends AbstractController
{
    #[Route(name: 'app_demande_index', methods: ['GET'])]
    public function index(Request $request, DemandeRepository $demandeRepository): Response
    {
        /** @var User $currentUser */
        $currentUser = $this->getUser();

        $statut = trim((string) $request->query->get('statut', ''));
        $categorie = trim((string) $request->query->get('categorie', ''));

        $qb = $demandeRepository->createQueryBuilder('d')
            ->orderBy('d.createdAt', 'DESC');

        // Visibilité selon rôle
        if ($this->isGranted('ROLE_ADMIN')) {
            // rien
        } elseif ($this->isGranted('ROLE_VALIDATEUR')) {
            // Le valideur ne voit pas les brouillons
            $qb->andWhere('d.statut != :draft')
                ->setParameter('draft', 'BROUILLON');
        } else {
            // Agent : uniquement ses demandes
            $qb->andWhere('d.createdBy = :me')
                ->setParameter('me', $currentUser);
        }

        // Filtres
        if ($statut !== '') {
            $qb->andWhere('d.statut = :statut')
                ->setParameter('statut', $statut);
        }

        if ($categorie !== '') {
            $qb->andWhere('d.categorie = :categorie')
                ->setParameter('categorie', $categorie);
        }

        $demandes = $qb->getQuery()->getResult();

        // Options de filtres
        $categories = array_values(array_unique(array_filter(array_map(
            fn(Demande $d) => $d->getCategorie(),
            $demandes
        ))));
        sort($categories);

        $statuts = ['BROUILLON', 'SOUMISE', 'EN_COURS', 'TERMINEE', 'REJETEE'];

        return $this->render('demande/index.html.twig', [
            'demandes' => $demandes,
            'filters' => [
                'statut' => $statut,
                'categorie' => $categorie,
            ],
            'categories' => $categories,
            'statuts' => $statuts,
        ]);
    }

    #[Route('/new', name: 'app_demande_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        /** @var User $currentUser */
        $currentUser = $this->getUser();

        $demande = new Demande();
        $demande->setCreatedBy($currentUser);

        $form = $this->createForm(DemandeType::class, $demande);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($demande);
            $entityManager->flush();

            $this->addFlash('success', 'Demande créée (brouillon).');

            return $this->redirectToRoute('app_demande_show', [
                'id' => $demande->getId(),
            ], Response::HTTP_SEE_OTHER);
        }

        return $this->render('demande/new.html.twig', [
            'demande' => $demande,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_demande_show', methods: ['GET'])]
    public function show(Demande $demande): Response
    {
        $this->denyUnlessCanView($demande);

        return $this->render('demande/show.html.twig', [
            'demande' => $demande,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_demande_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Demande $demande, EntityManagerInterface $entityManager): Response
    {
        $this->denyUnlessCanView($demande);

        /** @var User $currentUser */
        $currentUser = $this->getUser();

        // Uniquement brouillon
        if ($demande->getStatut() !== 'BROUILLON') {
            throw $this->createAccessDeniedException("Cette demande n'est plus modifiable.");
        }

        // Uniquement propriétaire (ou admin)
        if (
            !$this->isGranted('ROLE_ADMIN')
            && $demande->getCreatedBy()?->getId() !== $currentUser->getId()
        ) {
            throw $this->createAccessDeniedException("Vous ne pouvez modifier que vos demandes.");
        }

        $form = $this->createForm(DemandeType::class, $demande);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $demande->setUpdatedAt(new \DateTimeImmutable());
            $entityManager->flush();

            $this->addFlash('success', 'Demande mise à jour.');

            return $this->redirectToRoute('app_demande_show', [
                'id' => $demande->getId(),
            ], Response::HTTP_SEE_OTHER);
        }

        return $this->render('demande/edit.html.twig', [
            'demande' => $demande,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_demande_delete', methods: ['POST'])]
    public function delete(Request $request, Demande $demande, EntityManagerInterface $entityManager): Response
    {
        $this->denyUnlessCanView($demande);

        /** @var User $currentUser */
        $currentUser = $this->getUser();

        // Uniquement brouillon
        if ($demande->getStatut() !== 'BROUILLON') {
            throw $this->createAccessDeniedException("Cette demande n'est plus supprimable.");
        }

        // Uniquement propriétaire (ou admin)
        if (
            !$this->isGranted('ROLE_ADMIN')
            && $demande->getCreatedBy()?->getId() !== $currentUser->getId()
        ) {
            throw $this->createAccessDeniedException("Vous ne pouvez supprimer que vos demandes.");
        }

        if ($this->isCsrfTokenValid('delete' . $demande->getId(), $request->request->get('_token', ''))) {
            $entityManager->remove($demande);
            $entityManager->flush();
            $this->addFlash('success', 'Demande supprimée.');
        }

        return $this->redirectToRoute('app_demande_index', [], Response::HTTP_SEE_OTHER);
    }

    // ----------------------------
    // WORKFLOW
    // ----------------------------

    #[Route('/{id}/submit', name: 'app_demande_submit', methods: ['POST'])]
    public function submit(Request $request, Demande $demande, EntityManagerInterface $entityManager): Response
    {
        /** @var User $currentUser */
        $currentUser = $this->getUser();

        // Uniquement si brouillon
        if ($demande->getStatut() !== 'BROUILLON') {
            throw $this->createAccessDeniedException("Cette demande n'est pas soumissible.");
        }

        // Propriétaire (ou admin)
        if (
            !$this->isGranted('ROLE_ADMIN')
            && $demande->getCreatedBy()?->getId() !== $currentUser->getId()
        ) {
            throw $this->createAccessDeniedException("Vous ne pouvez soumettre que vos demandes.");
        }

        if (!$this->isCsrfTokenValid('submit' . $demande->getId(), $request->request->get('_token', ''))) {
            throw $this->createAccessDeniedException('CSRF invalide.');
        }

        $now = new \DateTimeImmutable();
        $demande->setStatut('SOUMISE');
        $demande->setSubmittedAt($now);
        $demande->setUpdatedAt($now);

        $entityManager->flush();

        $this->addFlash('success', 'Demande soumise.');
        return $this->redirectToRoute('app_demande_show', ['id' => $demande->getId()]);
    }

    #[Route('/{id}/assign', name: 'app_demande_assign', methods: ['POST'])]
    public function assign(Request $request, Demande $demande, EntityManagerInterface $entityManager): Response
    {
        /** @var User $currentUser */
        $currentUser = $this->getUser();

        if (!$this->isGranted('ROLE_VALIDATEUR') && !$this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException();
        }

        if ($demande->getStatut() !== 'SOUMISE') {
            throw $this->createAccessDeniedException("Cette demande ne peut pas être prise en charge.");
        }

        if (!$this->isCsrfTokenValid('assign' . $demande->getId(), $request->request->get('_token', ''))) {
            throw $this->createAccessDeniedException('CSRF invalide.');
        }

        $now = new \DateTimeImmutable();
        $demande->setAssignedTo($currentUser);
        $demande->setStatut('EN_COURS');
        $demande->setUpdatedAt($now);

        $entityManager->flush();

        $this->addFlash('success', 'Demande prise en charge.');
        return $this->redirectToRoute('app_demande_show', ['id' => $demande->getId()]);
    }

    #[Route('/{id}/close', name: 'app_demande_close', methods: ['POST'])]
    public function close(Request $request, Demande $demande, EntityManagerInterface $entityManager): Response
    {
        if (!$this->isGranted('ROLE_VALIDATEUR') && !$this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException();
        }

        if ($demande->getStatut() !== 'EN_COURS') {
            throw $this->createAccessDeniedException("Cette demande ne peut pas être clôturée.");
        }

        if (!$this->isCsrfTokenValid('close' . $demande->getId(), $request->request->get('_token', ''))) {
            throw $this->createAccessDeniedException('CSRF invalide.');
        }

        $now = new \DateTimeImmutable();
        $demande->setStatut('TERMINEE');
        $demande->setClosedAt($now);
        $demande->setUpdatedAt($now);

        $entityManager->flush();

        $this->addFlash('success', 'Demande clôturée.');
        return $this->redirectToRoute('app_demande_show', ['id' => $demande->getId()]);
    }

    #[Route('/{id}/reject', name: 'app_demande_reject', methods: ['POST'])]
    public function reject(Request $request, Demande $demande, EntityManagerInterface $entityManager): Response
    {
        if (!$this->isGranted('ROLE_VALIDATEUR') && !$this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException();
        }

        if (!in_array($demande->getStatut(), ['SOUMISE', 'EN_COURS'], true)) {
            throw $this->createAccessDeniedException("Cette demande ne peut pas être rejetée.");
        }

        if (!$this->isCsrfTokenValid('reject' . $demande->getId(), $request->request->get('_token', ''))) {
            throw $this->createAccessDeniedException('CSRF invalide.');
        }

        $reason = trim((string) $request->request->get('reason', ''));
        if ($reason === '') {
            $this->addFlash('danger', 'Le motif de rejet est obligatoire.');
            return $this->redirectToRoute('app_demande_show', ['id' => $demande->getId()]);
        }

        $now = new \DateTimeImmutable();
        $demande->setStatut('REJETEE');
        $demande->setRejectionReason($reason);
        $demande->setClosedAt($now);
        $demande->setUpdatedAt($now);

        $entityManager->flush();

        $this->addFlash('success', 'Demande rejetée.');
        return $this->redirectToRoute('app_demande_show', ['id' => $demande->getId()]);
    }

    // ----------------------------
    // PRIORITÉ (Valideur/Admin)
    // ----------------------------

    #[Route('/{id}/priority', name: 'app_demande_priority', methods: ['POST'])]
    public function setPriority(Request $request, Demande $demande, EntityManagerInterface $entityManager): Response
    {
        if (!$this->isGranted('ROLE_VALIDATEUR') && !$this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException();
        }

        if (!in_array($demande->getStatut(), ['SOUMISE', 'EN_COURS'], true)) {
            throw $this->createAccessDeniedException("La priorité ne peut être définie qu'une fois la demande soumise.");
        }

        if (!$this->isCsrfTokenValid('priority' . $demande->getId(), $request->request->get('_token', ''))) {
            throw $this->createAccessDeniedException('CSRF invalide.');
        }

        $priority = (string) $request->request->get('priority', '');
        $allowed = ['BASSE', 'NORMALE', 'HAUTE', 'URGENTE'];

        if (!in_array($priority, $allowed, true)) {
            $this->addFlash('danger', 'Priorité invalide.');
            return $this->redirectToRoute('app_demande_show', ['id' => $demande->getId()]);
        }

        $demande->setPriorite($priority);
        $demande->setUpdatedAt(new \DateTimeImmutable());
        $entityManager->flush();

        $this->addFlash('success', 'Priorité mise à jour.');
        return $this->redirectToRoute('app_demande_show', ['id' => $demande->getId()]);
    }

    // ----------------------------
    // VISIBILITÉ
    // ----------------------------

    private function denyUnlessCanView(Demande $demande): void
    {
        /** @var User $currentUser */
        $currentUser = $this->getUser();

        // Admin : tout
        if ($this->isGranted('ROLE_ADMIN')) {
            return;
        }

        // Valideur : tout sauf brouillon
        if ($this->isGranted('ROLE_VALIDATEUR')) {
            if ($demande->getStatut() === 'BROUILLON') {
                throw $this->createAccessDeniedException("Cette demande n'est pas visible tant qu'elle n'est pas soumise.");
            }
            return;
        }

        // Agent : uniquement ses demandes
        if ($demande->getCreatedBy()?->getId() !== $currentUser->getId()) {
            throw $this->createAccessDeniedException("Accès refusé.");
        }
    }
}
