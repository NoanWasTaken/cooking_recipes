<?php

namespace App\Controller;

use App\Entity\Ingredients;
use App\Repository\IngredientsRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api')]
class ApiController extends AbstractController
{
    #[Route('/ingredients/search', name: 'api_ingredients_search', methods: ['GET'])]
    public function searchIngredients(Request $request, IngredientsRepository $ingredientsRepository): JsonResponse
    {
        $query = $request->query->get('q', '');
        
        if (strlen($query) < 2) {
            return $this->json([]);
        }
        
        $ingredients = $ingredientsRepository->createQueryBuilder('i')
            ->where('LOWER(i.name) LIKE LOWER(:query)')
            ->setParameter('query', '%' . $query . '%')
            ->orderBy('i.name', 'ASC')
            ->getQuery()
            ->getResult();
        
        $results = array_map(function(Ingredients $ingredient) {
            return [
                'id' => $ingredient->getId(),
                'name' => $ingredient->getName()
            ];
        }, $ingredients);
        
        return $this->json($results);
    }
    
    #[Route('/ingredients/create', name: 'api_ingredients_create', methods: ['POST'])]
    public function createIngredient(Request $request, EntityManagerInterface $entityManager, IngredientsRepository $ingredientsRepository): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_USER');
        
        $data = json_decode($request->getContent(), true);
        $name = trim($data['name'] ?? '');
        
        if (empty($name)) {
            return $this->json(['error' => 'Name is required'], 400);
        }

        $existing = $ingredientsRepository->findOneBy(['name' => $name]);
        if ($existing) {
            return $this->json([
                'id' => $existing->getId(),
                'name' => $existing->getName()
            ]);
        }

        $ingredient = new Ingredients();
        $ingredient->setName($name);
        $entityManager->persist($ingredient);
        $entityManager->flush();
        
        return $this->json([
            'id' => $ingredient->getId(),
            'name' => $ingredient->getName()
        ], 201);
    }
}
