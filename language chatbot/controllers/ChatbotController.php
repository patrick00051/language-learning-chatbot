<?php
declare(strict_types=1);

final class ChatbotController
{
    
private function currentStudent(): array
{
    $userId = requireAuth();

    $user = (new User())->findById($userId);

    if (!$user || ($user['status'] ?? '') !== 'active') {
        errorResponse(403, 'Your account is inactive or unavailable.');
    }

    requireRole($user['role'], ['student']);

    return $user;
}


    private function readId(mixed $value): int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT);

        if ($id === false || $id < 1) {
            errorResponse(400, 'Invalid ID.');
        }

        return $id;
    }

    private function getConversation(int $id, int $userId): array
    {
        $conversation = (new Conversation())->find($id, $userId);

        if (!$conversation) {
            errorResponse(404, 'Conversation not found.');
        }

        return $conversation;
    }

    /**
     * GET /api/chatbot/conversations
     */
    public function conversations(): never
    {
        $user = $this->currentStudent();
$userId = (int) $user['id'];

        $conversations = (new Conversation())->all($userId);

        successResponse('Conversations loaded successfully.', [
            'conversations' => $conversations
        ]);
    }

    /**
     * POST /api/chatbot/conversations
     */
    public function createConversation(): never
    {
        $user = $this->currentStudent();
$userId = (int) $user['id'];

        $input = readJsonBody();
        $title = trim($input['title'] ?? 'New Conversation');

        if (!is_string($input['title'] ?? 'New Conversation') ||
            $title === '' ||
            mb_strlen($title, 'UTF-8') > 150) {
            errorResponse(422, 'Invalid conversation title.');
        }

        $id = (new Conversation())->create($userId, $title);

        successResponse('Conversation created successfully.', [
            'conversation_id' => $id
        ], 201);
    }

    /**
     * GET /api/chatbot/messages?id=1
     */
    public function messages(): never
    {
        $user = $this->currentStudent();
$userId = (int) $user['id'];

        $conversationId = $this->readId($_GET['id'] ?? null);

        $this->getConversation($conversationId, $userId);

        $messages = (new Message())->forConversation($conversationId);

        successResponse('Messages loaded successfully.', [
            'messages' => $messages
        ]);
    }

    /**
     * POST /api/chatbot/messages?id=1
     * JSON body: { "content": "Hello" }
     */
  
public function send(): never
{
    $user = $this->currentStudent();
    $userId = (int) $user['id'];

    $conversationId = $this->readId($_GET['id'] ?? null);

    $this->getConversation($conversationId, $userId);

    $input = readJsonBody();
    $content = $input['content'] ?? '';

    if (!is_string($content)) {
        errorResponse(422, 'Message must be text.');
    }

    $content = trim($content);

    if ($content === '' || mb_strlen($content, 'UTF-8') > 5000) {
        errorResponse(422, 'Message is required and must not exceed 5000 characters.');
    }

    $messages = new Message();

    // Save the student's message.
    $messageId = $messages->create(
        $conversationId,
        'user',
        $content
    );

    try {
        // Load conversation history.
        $history = $messages->forConversation($conversationId);

        // Keep only the fields needed by the AI.
        $aiMessages = [];

        foreach ($history as $message) {
            $aiMessages[] = [
                'role' => $message['role'],
                'content' => $message['content']
            ];
        }

        // Get the student's preferred language.
        $targetLanguage = $user['preferred_language'] ?? '';

        if (!is_string($targetLanguage) || trim($targetLanguage) === '') {
            throw new RuntimeException('Please select your preferred learning language.');
        }

        // Generate the AI response.
        $aiService = new AIService();

        $reply = $aiService->generateReply(
            $aiMessages,
            $targetLanguage
        );

        // Save the assistant response.
        $assistantId = $messages->create(
            $conversationId,
            'assistant',
            $reply
        );

        successResponse('Message sent successfully.', [
            'message' => $messages->find($messageId),
            'assistant_reply' => $messages->find($assistantId)
        ], 201);

    } catch (Throwable $e) {
        error_log('Chatbot AI error: ' . $e->getMessage());

        errorResponse(500, 'Your message was saved, but the AI could not generate a response. Please try again.');
    }
}


    /**
     * PUT /api/chatbot/conversations/rename?id=1
     */
    public function renameConversation(): never
    {
        $user = $this->currentStudent();
$userId = (int) $user['id'];

        $id = $this->readId($_GET['id'] ?? null);

        $this->getConversation($id, $userId);

        $input = readJsonBody();
        $title = $input['title'] ?? '';

        if (!is_string($title)) {
            errorResponse(422, 'Invalid conversation title.');
        }

        $title = trim($title);

        if ($title === '' || mb_strlen($title, 'UTF-8') > 150) {
            errorResponse(422, 'Title is required and must not exceed 150 characters.');
        }

        (new Conversation())->rename($id, $userId, $title);

        successResponse('Conversation renamed successfully.');
    }

    /**
     * DELETE /api/chatbot/conversations/delete?id=1
     */
    public function deleteConversation(): never
    {
        $user = $this->currentStudent();
$userId = (int) $user['id'];

        $id = $this->readId($_GET['id'] ?? null);

        $this->getConversation($id, $userId);

        (new Conversation())->delete($id, $userId);

        successResponse('Conversation deleted successfully.');
    }
}
