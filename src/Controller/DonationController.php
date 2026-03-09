<?php

namespace App\Controller;

use App\Entity\Donation;
use App\Form\DonationType;
use App\Repository\DonationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Service\ActivityLogService;

#[Route('/donation')]
final class DonationController extends AbstractController
{
    #[Route(name: 'app_donation_index', methods: ['GET'])]
    public function index(DonationRepository $donationRepository): Response
    {
        return $this->render('donation/index.html.twig', [
            'donations' => $donationRepository->findBy([], ['donation_date' => 'DESC']),
        ]);
    }

    #[Route('/new', name: 'app_donation_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, ActivityLogService $activityLogService): Response
    {
        $donation = new Donation();
        $form = $this->createForm(DonationType::class, $donation);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Update donor's last donation date and total donations
            $donor = $donation->getDonor();
            if ($donor) {
                $donor->setLastDonationDate($donation->getDonationDate());
                $donor->setTotalDonations($donor->getTotalDonations() + 1);
                $donor->setUpdatedAt(new \DateTime());
            }

            $entityManager->persist($donation);
            $entityManager->flush();

            $activityLogService->log(
                sprintf('Added donation record: %s', $donation->getId()),
                json_encode([
                    'id' => $donation->getId(),
                    'donor' => $donation->getDonor()?->getFullName(),
                    'donationDate' => $donation->getDonationDate()->format('Y-m-d'),
                    'center' => $donation->getDonationCenter(),
                ])
            );

            $this->addFlash('success', 'Donation recorded successfully!');

            return $this->redirectToRoute('app_donation_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('donation/new.html.twig', [
            'donation' => $donation,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_donation_show', methods: ['GET'])]
    public function show(Donation $donation): Response
    {
        return $this->render('donation/show.html.twig', [
            'donation' => $donation,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_donation_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Donation $donation, EntityManagerInterface $entityManager, ActivityLogService $activityLogService): Response
    {
        $form = $this->createForm(DonationType::class, $donation);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $donation->setUpdatedAt(new \DateTime());
            $entityManager->flush();

            $activityLogService->log(
                sprintf('Edited donation record: %s', $donation->getId()),
                json_encode([
                    'id' => $donation->getId(),
                    'donor' => $donation->getDonor()?->getFullName(),
                    'donationDate' => $donation->getDonationDate()->format('Y-m-d'),
                ])
            );

            $this->addFlash('success', 'Donation record updated successfully!');

            return $this->redirectToRoute('app_donation_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('donation/edit.html.twig', [
            'donation' => $donation,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_donation_delete', methods: ['POST'])]
    public function delete(
        Request $request,
        Donation $donation,
        EntityManagerInterface $entityManager,
        ActivityLogService $activityLogService
    ): Response {
        if ($this->isCsrfTokenValid('delete'.$donation->getId(), $request->request->get('_token'))) {
            // Update donor's total donations count
            $donor = $donation->getDonor();
            if ($donor && $donor->getTotalDonations() > 0) {
                $donor->setTotalDonations($donor->getTotalDonations() - 1);
            }

            $activityLogService->log(
                sprintf('Deleted donation record: %s', $donation->getId()),
                json_encode([
                    'id' => $donation->getId(),
                    'donor' => $donation->getDonor()?->getFullName(),
                    'donationDate' => $donation->getDonationDate()->format('Y-m-d'),
                ])
            );

            $entityManager->remove($donation);
            $entityManager->flush();

            $this->addFlash('success', 'Donation record deleted successfully!');
        }

        return $this->redirectToRoute('app_donation_index', [], Response::HTTP_SEE_OTHER);
    }

    #[Route('/urgent/list', name: 'app_donation_urgent', methods: ['GET'])]
    public function urgentDonations(DonationRepository $donationRepository): Response
    {
        $urgentDonations = $donationRepository->findBy(
            ['is_urgent' => true],
            ['donation_date' => 'DESC']
        );

        return $this->render('donation/urgent.html.twig', [
            'urgent_donations' => $urgentDonations,
        ]);
    }
}