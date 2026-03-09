<?php

namespace App\Controller;

use App\Entity\Donor;
use App\Form\DonorType;
use App\Repository\DonorRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Service\ActivityLogService;

#[Route('/donor')]
final class DonorController extends AbstractController
{
    #[Route('', name: 'app_donor_index', methods: ['GET'])]
    public function index(DonorRepository $donorRepository): Response
    {
        $donors = $donorRepository->findAll();

        // If you show eligible donors on the index page (via include), pass it here too:
        $activeDonors = $donorRepository->findBy(['is_active' => true]);

        $eligibleDonors = array_values(array_filter($activeDonors, function (Donor $donor) {
            return $donor->isEligibleToDonate();
        }));

        return $this->render('donor/index.html.twig', [
            'donors' => $donors,
            'eligible_donors' => $eligibleDonors,
        ]);
    }

    #[Route('/new', name: 'app_donor_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        ActivityLogService $activityLogService
    ): Response {
        $donor = new Donor();
        $form = $this->createForm(DonorType::class, $donor);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($donor);
            $entityManager->flush();

            $activityLogService->log(
                sprintf('Added donor: %s', $donor->getFullName()),
                json_encode([
                    'id' => $donor->getId(),
                    'fullName' => $donor->getFullName(),
                    'bloodType' => $donor->getBloodType(),
                    'email' => $donor->getEmail(),
                ])
            );

            $this->addFlash('success', 'Donor registered successfully!');

            return $this->redirectToRoute('app_donor_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('donor/new.html.twig', [
            'donor' => $donor,
            'form' => $form,
        ]);
    }

    #[Route('/eligible/list', name: 'app_donor_eligible', methods: ['GET'])]
    public function eligibleDonors(DonorRepository $donorRepository): Response
    {
        $activeDonors = $donorRepository->findBy(['is_active' => true]);

        $eligibleDonors = array_values(array_filter($activeDonors, function (Donor $donor) {
            return $donor->isEligibleToDonate();
        }));

        return $this->render('donor/eligible.html.twig', [
            'eligible_donors' => $eligibleDonors,
        ]);
    }

    #[Route('/{id<\d+>}', name: 'app_donor_show', methods: ['GET'])]
    public function show(Donor $donor): Response
    {
        return $this->render('donor/show.html.twig', [
            'donor' => $donor,
        ]);
    }

    #[Route('/{id<\d+>}/edit', name: 'app_donor_edit', methods: ['GET', 'POST'])]
    public function edit(
        Request $request,
        Donor $donor,
        EntityManagerInterface $entityManager,
        ActivityLogService $activityLogService
    ): Response {
        $form = $this->createForm(DonorType::class, $donor);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $donor->setUpdatedAt(new \DateTime());
            $entityManager->flush();

            $activityLogService->log(
                sprintf('Updated donor: %s', $donor->getFullName()),
                json_encode([
                    'id' => $donor->getId(),
                    'fullName' => $donor->getFullName(),
                    'bloodType' => $donor->getBloodType(),
                ])
            );

            $this->addFlash('success', 'Donor information updated successfully!');

            return $this->redirectToRoute('app_donor_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('donor/edit.html.twig', [
            'donor' => $donor,
            'form' => $form,
        ]);
    }

    #[Route('/{id<\d+>}', name: 'app_donor_delete', methods: ['POST'])]
    public function delete(
        Request $request,
        Donor $donor,
        EntityManagerInterface $entityManager,
        ActivityLogService $activityLogService
    ): Response {
        if ($this->isCsrfTokenValid('delete' . $donor->getId(), $request->request->get('_token'))) {
            $activityLogService->log(
                sprintf('Deleted donor: %s', $donor->getFullName()),
                json_encode([
                    'id' => $donor->getId(),
                    'fullName' => $donor->getFullName(),
                ])
            );

            $entityManager->remove($donor);
            $entityManager->flush();

            $this->addFlash('success', 'Donor removed successfully!');
        }

        return $this->redirectToRoute('app_donor_index', [], Response::HTTP_SEE_OTHER);
    }
}