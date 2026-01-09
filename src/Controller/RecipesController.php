<?php

namespace App\Controller;

use App\Entity\Recipes;
use App\Entity\Reviews;
use App\Entity\Steps;
use App\Form\RecipeType;
use App\Form\ReviewType;
use App\Form\StepType;
use App\Repository\RecipesRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/recipes')]
class RecipesController extends AbstractController
{
    #[Route('/', name: 'recipes_index', methods: ['GET'])]
    public function index(Request $request, RecipesRepository $recipesRepository): Response
    {
        $query = $request->query->get('q', '');
        $recipes = $recipesRepository->search($query);

        return $this->render('recipes/index.html.twig', [
            'recipes' => $recipes,
            'query' => $query,
        ]);
    }

    #[Route('/new', name: 'recipes_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        $recipe = new Recipes();
        $form = $this->createForm(RecipeType::class, $recipe);
        $form->handleRequest($request);
        
        if ($form->isSubmitted() && $form->isValid()) {
            $recipe->setAuthor($this->getUser());
            
            $entityManager->persist($recipe);
            $entityManager->flush();

            $this->addFlash('success', 'Recipe created successfully! You can now add steps.');
            return $this->redirectToRoute('recipes_edit', ['id' => $recipe->getId()]);
        }

        return $this->render('recipes/new.html.twig', [
            'recipe' => $recipe,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'recipes_show', methods: ['GET'])]
    public function show(Recipes $recipe): Response
    {
        return $this->render('recipes/show.html.twig', [
            'recipe' => $recipe,
        ]);
    }

    #[Route('/{id}/edit', name: 'recipes_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Recipes $recipe, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        if ($recipe->getAuthor() !== $this->getUser() && !$this->isGranted('ROLE_ADMIN')) {
            $this->addFlash('error', 'You can only edit your own recipes.');
            return $this->redirectToRoute('recipes_show', ['id' => $recipe->getId()]);
        }

        $form = $this->createForm(RecipeType::class, $recipe);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'Recipe updated successfully!');
            return $this->redirectToRoute('recipes_show', ['id' => $recipe->getId()]);
        }

        return $this->render('recipes/edit.html.twig', [
            'recipe' => $recipe,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/steps/new', name: 'recipes_steps_new', methods: ['GET', 'POST'])]
    public function newStep(Request $request, Recipes $recipe, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        if ($recipe->getAuthor() !== $this->getUser() && !$this->isGranted('ROLE_ADMIN')) {
            $this->addFlash('error', 'You can only add steps to your own recipes.');
            return $this->redirectToRoute('recipes_show', ['id' => $recipe->getId()]);
        }

        $step = new Steps();
        $form = $this->createForm(StepType::class, $step);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $step->setRecipes($recipe);
            
            $entityManager->persist($step);
            $entityManager->flush();

            $this->addFlash('success', 'Step added successfully!');
            return $this->redirectToRoute('recipes_edit', ['id' => $recipe->getId()]);
        }

        return $this->render('recipes/step_new.html.twig', [
            'recipe' => $recipe,
            'form' => $form,
        ]);
    }

    #[Route('/steps/{id}/delete', name: 'recipes_steps_delete', methods: ['POST'])]
    public function deleteStep(Request $request, Steps $step, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        $recipe = $step->getRecipes();
        $recipeId = $recipe->getId();

        if ($recipe->getAuthor() !== $this->getUser() && !$this->isGranted('ROLE_ADMIN')) {
            $this->addFlash('error', 'You can only delete steps from your own recipes.');
            return $this->redirectToRoute('recipes_show', ['id' => $recipeId]);
        }

        if ($this->isCsrfTokenValid('delete'.$step->getId(), $request->request->get('_token'))) {
            $entityManager->remove($step);
            $entityManager->flush();
            $this->addFlash('success', 'Step deleted successfully!');
        }

        return $this->redirectToRoute('recipes_edit', ['id' => $recipeId]);
    }

    #[Route('/{id}/reviews/new', name: 'recipes_reviews_new', methods: ['GET', 'POST'])]
    public function newReview(Request $request, Recipes $recipe, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        $existingReview = null;
        foreach ($recipe->getReviews() as $review) {
            if ($review->getAuthor() === $this->getUser()) {
                $existingReview = $review;
                break;
            }
        }

        if ($existingReview) {
            $this->addFlash('warning', 'You have already reviewed this recipe. You can only review once.');
            return $this->redirectToRoute('recipes_show', ['id' => $recipe->getId()]);
        }

        $review = new Reviews();
        $form = $this->createForm(ReviewType::class, $review);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $review->setRecipes($recipe);
            $review->setAuthor($this->getUser());
            
            $entityManager->persist($review);
            $entityManager->flush();

            $this->addFlash('success', 'Review added successfully!');
            return $this->redirectToRoute('recipes_show', ['id' => $recipe->getId()]);
        }

        return $this->render('recipes/review_new.html.twig', [
            'recipe' => $recipe,
            'form' => $form,
        ]);
    }

    #[Route('/reviews/{id}/delete', name: 'recipes_reviews_delete', methods: ['POST'])]
    public function deleteReview(Request $request, Reviews $review, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        
        if ($review->getAuthor() !== $user && !$this->isGranted('ROLE_ADMIN')) {
            $this->addFlash('error', 'You can only delete your own reviews.');
            return $this->redirectToRoute('recipes_show', ['id' => $review->getRecipes()->getId()]);
        }

        $recipeId = $review->getRecipes()->getId();

        if ($this->isCsrfTokenValid('delete'.$review->getId(), $request->request->get('_token'))) {
            $entityManager->remove($review);
            $entityManager->flush();
            $this->addFlash('success', 'Review deleted successfully!');
        }

        return $this->redirectToRoute('recipes_show', ['id' => $recipeId]);
    }

    #[Route('/{id}', name: 'recipes_delete', methods: ['POST'])]
    public function delete(Request $request, Recipes $recipe, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        if ($this->isCsrfTokenValid('delete'.$recipe->getId(), $request->request->get('_token'))) {
            $entityManager->remove($recipe);
            $entityManager->flush();
            $this->addFlash('success', 'Recipe deleted successfully!');
        }

        return $this->redirectToRoute('recipes_index');
    }

    #[Route('/{id}/ingredients/add', name: 'recipes_ingredients_add', methods: ['POST'])]
    public function addIngredient(Request $request, Recipes $recipe, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        if ($recipe->getAuthor() !== $this->getUser() && !$this->isGranted('ROLE_ADMIN')) {
            return $this->json(['error' => 'Unauthorized'], 403);
        }

        $data = json_decode($request->getContent(), true);
        $ingredientId = $data['ingredientId'] ?? null;

        if (!$ingredientId) {
            return $this->json(['error' => 'Ingredient ID required'], 400);
        }

        $ingredient = $entityManager->getRepository(\App\Entity\Ingredients::class)->find($ingredientId);
        if (!$ingredient) {
            return $this->json(['error' => 'Ingredient not found'], 404);
        }

        if (!$recipe->getIngredients()->contains($ingredient)) {
            $recipe->addIngredient($ingredient);
            $entityManager->flush();
        }

        return $this->json(['success' => true]);
    }

    #[Route('/{id}/ingredients/{ingredientId}/remove', name: 'recipes_ingredients_remove', methods: ['POST'])]
    public function removeIngredient(Request $request, Recipes $recipe, int $ingredientId, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        if ($recipe->getAuthor() !== $this->getUser() && !$this->isGranted('ROLE_ADMIN')) {
            return $this->json(['error' => 'Unauthorized'], 403);
        }

        $ingredient = $entityManager->getRepository(\App\Entity\Ingredients::class)->find($ingredientId);
        if ($ingredient && $recipe->getIngredients()->contains($ingredient)) {
            $recipe->removeIngredient($ingredient);
            $entityManager->flush();
        }

        return $this->json(['success' => true]);
    }
}
