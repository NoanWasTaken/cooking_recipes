<?php

namespace App\Service;

use App\Repository\RecipesRepository;
use App\Repository\IngredientsRepository;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class ChatbotService
{
    private string $apiKey;
    private HttpClientInterface $httpClient;
    private RecipesRepository $recipesRepository;
    private IngredientsRepository $ingredientsRepository;

    public function __construct(
        HttpClientInterface $httpClient,
        RecipesRepository $recipesRepository,
        IngredientsRepository $ingredientsRepository,
        string $openaiApiKey
    ) {
        $this->httpClient = $httpClient;
        $this->recipesRepository = $recipesRepository;
        $this->ingredientsRepository = $ingredientsRepository;
        $this->apiKey = $openaiApiKey;
    }

    public function chat(array $messages, int $depth = 0): array
    {
        if ($depth > 5) {
            return [
                'response' => 'I apologize, but I encountered too many tool calls. Please try rephrasing your question.',
                'messages' => $messages,
            ];
        }

        $tools = $this->getTools();

        try {
            $response = $this->httpClient->request('POST', 'https://api.openai.com/v1/chat/completions', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->apiKey,
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'model' => 'gpt-5-nano',
                    'messages' => $messages,
                    'tools' => $tools,
                    'tool_choice' => 'auto',
                ],
            ]);

            $data = $response->toArray();
        } catch (\Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface $e) {
            $errorBody = $e->getResponse()->getContent(false);
            throw new \RuntimeException('OpenAI API Error: ' . $errorBody);
        } catch (\Exception $e) {
            throw new \RuntimeException('OpenAI API Error: ' . $e->getMessage());
        }

        $message = $data['choices'][0]['message'];

        $messages[] = [
            'role' => 'assistant',
            'content' => $message['content'] ?? null,
        ];

        if (isset($message['tool_calls']) && !empty($message['tool_calls'])) {
            $messages[count($messages) - 1]['tool_calls'] = $message['tool_calls'];

            foreach ($message['tool_calls'] as $toolCall) {
                $functionName = $toolCall['function']['name'];
                $arguments = json_decode($toolCall['function']['arguments'], true);
                
                $functionResult = $this->executeFunction($functionName, $arguments);
                
                $messages[] = [
                    'role' => 'tool',
                    'tool_call_id' => $toolCall['id'],
                    'content' => json_encode($functionResult),
                ];
            }

            return $this->chat($messages, $depth + 1);
        }

        return [
            'response' => $message['content'] ?? 'No response content',
            'messages' => $messages,
        ];
    }

    private function getTools(): array
    {
        return [
            [
                'type' => 'function',
                'function' => [
                    'name' => 'search_recipes',
                    'description' => 'Search for recipes by name, ingredient, or author. Returns a list of recipes with their basic information.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'query' => [
                                'type' => 'string',
                                'description' => 'The search query (recipe name, ingredient, or author name)',
                            ],
                        ],
                        'required' => ['query'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'get_recipe_details',
                    'description' => 'Get detailed information about a specific recipe including all ingredients and steps.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'recipe_id' => [
                                'type' => 'integer',
                                'description' => 'The ID of the recipe',
                            ],
                        ],
                        'required' => ['recipe_id'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'list_all_recipes',
                    'description' => 'Get a list of all available recipes in the database.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => new \stdClass(),
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'get_ingredients_list',
                    'description' => 'Get a list of all available ingredients in the database.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => new \stdClass(),
                    ],
                ],
            ],
        ];
    }

    private function executeFunction(string $functionName, array $arguments): array
    {
        return match ($functionName) {
            'search_recipes' => $this->searchRecipes($arguments['query']),
            'get_recipe_details' => $this->getRecipeDetails($arguments['recipe_id']),
            'list_all_recipes' => $this->listAllRecipes(),
            'get_ingredients_list' => $this->getIngredientsList(),
            default => ['error' => 'Unknown function'],
        };
    }

    private function searchRecipes(string $query): array
    {
        $recipes = $this->recipesRepository->search($query);
        
        return array_map(function ($recipe) {
            return [
                'id' => $recipe->getId(),
                'name' => $recipe->getName(),
                'author' => $recipe->getAuthor()->getFullName(),
                'ingredients_count' => $recipe->getIngredients()->count(),
                'steps_count' => $recipe->getSteps()->count(),
                'reviews_count' => $recipe->getReviews()->count(),
            ];
        }, $recipes);
    }

    private function getRecipeDetails(int $recipeId): array
    {
        $recipe = $this->recipesRepository->find($recipeId);
        
        if (!$recipe) {
            return ['error' => 'Recipe not found'];
        }

        $ingredients = [];
        foreach ($recipe->getIngredients() as $ingredient) {
            $ingredients[] = $ingredient->getName();
        }

        $steps = [];
        foreach ($recipe->getSteps() as $step) {
            $steps[] = [
                'name' => $step->getName(),
                'instructions' => $step->getInstructions(),
            ];
        }

        return [
            'id' => $recipe->getId(),
            'name' => $recipe->getName(),
            'author' => $recipe->getAuthor()->getFullName(),
            'ingredients' => $ingredients,
            'steps' => $steps,
            'reviews_count' => $recipe->getReviews()->count(),
        ];
    }

    private function listAllRecipes(): array
    {
        $recipes = $this->recipesRepository->findAll();
        
        return array_map(function ($recipe) {
            return [
                'id' => $recipe->getId(),
                'name' => $recipe->getName(),
                'author' => $recipe->getAuthor()->getFullName(),
            ];
        }, $recipes);
    }

    private function getIngredientsList(): array
    {
        $ingredients = $this->ingredientsRepository->findAll();
        
        return array_map(function ($ingredient) {
            return [
                'id' => $ingredient->getId(),
                'name' => $ingredient->getName(),
            ];
        }, $ingredients);
    }
}
