<?php

namespace App\Controller;

use App\Entity\Ingredients;
use App\Repository\IngredientsRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/ingredients')]
class IngredientsController extends AbstractController
{
    #[Route('/', name: 'ingredients_index', methods: ['GET'])]
    public function index(IngredientsRepository $ingredientsRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        return $this->render('ingredients/index.html.twig', [
            'ingredients' => $ingredientsRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'ingredients_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $ingredient = new Ingredients();
        
        if ($request->isMethod('POST')) {
            $ingredient->setName($request->request->get('name'));
            
            $entityManager->persist($ingredient);
            $entityManager->flush();

            $this->addFlash('success', 'Ingredient created successfully!');
            return $this->redirectToRoute('ingredients_index');
        }

        return $this->render('ingredients/new.html.twig', [
            'ingredient' => $ingredient,
        ]);
    }

    #[Route('/{id}', name: 'ingredients_show', methods: ['GET'])]
    public function show(Ingredients $ingredient): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        return $this->render('ingredients/show.html.twig', [
            'ingredient' => $ingredient,
        ]);
    }

    #[Route('/{id}/edit', name: 'ingredients_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Ingredients $ingredient, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        if ($request->isMethod('POST')) {
            $ingredient->setName($request->request->get('name'));
            $entityManager->flush();

            $this->addFlash('success', 'Ingredient updated successfully!');
            return $this->redirectToRoute('ingredients_index');
        }

        return $this->render('ingredients/edit.html.twig', [
            'ingredient' => $ingredient,
        ]);
    }

    #[Route('/{id}/delete', name: 'ingredients_delete', methods: ['POST'])]
    public function delete(Request $request, Ingredients $ingredient, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        if ($this->isCsrfTokenValid('delete'.$ingredient->getId(), $request->request->get('_token'))) {
            $entityManager->remove($ingredient);
            $entityManager->flush();
            $this->addFlash('success', 'Ingredient deleted successfully!');
        }

        return $this->redirectToRoute('ingredients_index');
    }
}
