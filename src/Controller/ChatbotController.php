<?php

namespace App\Controller;

use App\Service\ChatbotService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/chatbot')]
class ChatbotController extends AbstractController
{
    #[Route('/', name: 'chatbot_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('chatbot/index.html.twig');
    }

    #[Route('/chat', name: 'chatbot_chat', methods: ['POST'])]
    public function chat(Request $request, ChatbotService $chatbotService): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $messages = $data['messages'] ?? [];

        if (empty($messages)) {
            return $this->json(['error' => 'No messages provided'], 400);
        }

        try {
            $result = $chatbotService->chat($messages);
            return $this->json($result);
        } catch (\Exception $e) {
            error_log('Chatbot error: ' . $e->getMessage());
            error_log('Trace: ' . $e->getTraceAsString());
            
            return $this->json([
                'error' => 'Failed to get response from chatbot',
                'details' => $e->getMessage()
            ], 500);
        }
    }
}
