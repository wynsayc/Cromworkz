<?php

namespace App\Controller;

use App\Entity\BloodInventory;
use App\Form\BloodInventoryType;
use App\Repository\BloodInventoryRepository;
use App\Repository\DonorRepository;
use App\Service\ActivityLogService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/blood/inventory')]
final class BloodInventoryController extends AbstractController
{
    private function calculateStatus(BloodInventory $bloodInventory): string
    {
        $units = $bloodInventory->getUnitsAvailable();
        $criticalLevel = $bloodInventory->getCriticalLevel() ?? 10;
        
        if ($units <= 0 || $units <= $criticalLevel) {
            return 'critical';
        }
        
        if ($units <= ($criticalLevel * 2)) {
            return 'low';
        }
        
        return 'good';
    }

    #[Route('', name: 'app_blood_inventory_index', methods: ['GET'])]
    public function index(
        BloodInventoryRepository $bloodInventoryRepository,
        DonorRepository $donorRepository
    ): Response {
        $activeDonors = $donorRepository->findBy(['is_active' => true]);

        $eligibleDonors = array_values(array_filter($activeDonors, function ($donor) {
            return method_exists($donor, 'isEligibleToDonate') ? $donor->isEligibleToDonate() : true;
        }));

        return $this->render('blood_inventory/index.html.twig', [
            'blood_inventories' => $bloodInventoryRepository->findAll(),
            'eligible_donors' => $eligibleDonors,
        ]);
    }

    #[Route('/new', name: 'app_blood_inventory_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        ActivityLogService $activityLogService
    ): Response {
        $bloodInventory = new BloodInventory();
        $form = $this->createForm(BloodInventoryType::class, $bloodInventory);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $bloodInventory->setLastUpdated(new \DateTime());
            $bloodInventory->setStatus($this->calculateStatus($bloodInventory));
            
            $entityManager->persist($bloodInventory);
            $entityManager->flush();

            $activityLogService->log(
                sprintf('Added blood inventory: %s', $bloodInventory->getBloodType()),
                json_encode([
                    'id' => $bloodInventory->getId(),
                    'bloodType' => $bloodInventory->getBloodType(),
                    'units' => $bloodInventory->getUnitsAvailable(),
                ])
            );

            if ($request->isXmlHttpRequest()) {
                return new JsonResponse([
                    'success' => true,
                    'message' => 'Blood inventory added successfully!'
                ]);
            }

            $this->addFlash('success', 'Blood inventory added successfully!');
            return $this->redirectToRoute('app_blood_inventory_index', [], Response::HTTP_SEE_OTHER);
        }

        if ($request->isXmlHttpRequest()) {
            return $this->render('blood_inventory/_form.html.twig', [
                'form' => $form->createView(),
                'blood_inventory' => $bloodInventory,
                'is_edit' => false
            ]);
        }

        return $this->render('blood_inventory/new.html.twig', [
            'blood_inventory' => $bloodInventory,
            'form' => $form,
        ]);
    }

    #[Route('/{id<\d+>}', name: 'app_blood_inventory_show', methods: ['GET'])]
    public function show(BloodInventory $bloodInventory, Request $request): Response
    {
        if ($request->isXmlHttpRequest()) {
            return $this->render('blood_inventory/show.html.twig', [
                'blood_inventory' => $bloodInventory,
            ]);
        }

        return $this->render('blood_inventory/show.html.twig', [
            'blood_inventory' => $bloodInventory,
        ]);
    }

    #[Route('/{id<\d+>}/edit', name: 'app_blood_inventory_edit', methods: ['GET', 'POST'])]
    public function edit(
        Request $request,
        BloodInventory $bloodInventory,
        EntityManagerInterface $entityManager,
        ActivityLogService $activityLogService
    ): Response {
        $form = $this->createForm(BloodInventoryType::class, $bloodInventory);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $bloodInventory->setLastUpdated(new \DateTime());
            $bloodInventory->setStatus($this->calculateStatus($bloodInventory));
            
            $entityManager->flush();

            $activityLogService->log(
                sprintf('Updated blood inventory: %s', $bloodInventory->getBloodType()),
                json_encode([
                    'id' => $bloodInventory->getId(),
                    'bloodType' => $bloodInventory->getBloodType(),
                    'units' => $bloodInventory->getUnitsAvailable(),
                ])
            );

            if ($request->isXmlHttpRequest()) {
                return new JsonResponse([
                    'success' => true,
                    'message' => 'Blood inventory updated successfully!'
                ]);
            }

            $this->addFlash('success', 'Blood inventory updated successfully!');
            return $this->redirectToRoute('app_blood_inventory_index', [], Response::HTTP_SEE_OTHER);
        }

        if ($request->isXmlHttpRequest()) {
            return $this->render('blood_inventory/_form.html.twig', [
                'form' => $form->createView(),
                'blood_inventory' => $bloodInventory,
                'is_edit' => true
            ]);
        }

        return $this->render('blood_inventory/edit.html.twig', [
            'blood_inventory' => $bloodInventory,
            'form' => $form,
        ]);
    }

    #[Route('/{id<\d+>}', name: 'app_blood_inventory_delete', methods: ['POST'])]
    public function delete(
        Request $request,
        BloodInventory $bloodInventory,
        EntityManagerInterface $entityManager,
        ActivityLogService $activityLogService
    ): Response {
        if ($this->isCsrfTokenValid('delete' . $bloodInventory->getId(), $request->request->get('_token'))) {
            $activityLogService->log(
                sprintf('Deleted blood inventory: %s', $bloodInventory->getBloodType()),
                json_encode([
                    'id' => $bloodInventory->getId(),
                    'bloodType' => $bloodInventory->getBloodType(),
                ])
            );

            $entityManager->remove($bloodInventory);
            $entityManager->flush();

            if ($request->isXmlHttpRequest()) {
                return new JsonResponse([
                    'success' => true,
                    'message' => 'Blood inventory deleted successfully!'
                ]);
            }

            $this->addFlash('success', 'Blood inventory deleted successfully!');
        }

        return $this->redirectToRoute('app_blood_inventory_index', [], Response::HTTP_SEE_OTHER);
    }
}