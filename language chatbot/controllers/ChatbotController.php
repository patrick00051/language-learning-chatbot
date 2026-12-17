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

    // Get the selected language.
    $languages = [
        'en' => 'English',
        'fr' => 'French',
        'de' => 'German',
        'es' => 'Spanish',
        'ar' => 'Arabic'
    ];

    $languageCode = $input['language'] ?? '';


    if (!is_string($languageCode) || !isset($languages[$languageCode])) {
        errorResponse(422, 'Please select a valid learning language.');
    }

    $targetLanguage = $languages[$languageCode];
      (new Conversation())->updateLanguage(
    $conversationId,
    $userId,
    $targetLanguage
);

    // Get the student's learning level.
    $level = $input['level'] ?? 'Beginner';

    $allowedLevels = ['Beginner', 'Intermediate', 'Advanced'];

    if (!is_string($level) || !in_array($level, $allowedLevels, true)) {
        errorResponse(422, 'Invalid learning level.');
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

        $aiMessages = [];

        foreach ($history as $message) {
            $aiMessages[] = [
                'role' => $message['role'],
                'content' => $message['content']
            ];
        }

        // Generate the AI response.
        $aiService = new AIService();

$aiResult = $aiService->generateReply(
    $aiMessages,
    $targetLanguage,
    $level
);

$reply = $aiResult['reply'];

        // Save the assistant response.
        $assistantId = $messages->create(
            $conversationId,
            'assistant',
            $reply
        );

        successResponse('Message sent successfully.', [
    'message' => $messages->find($messageId),
    'assistant_reply' => $messages->find($assistantId),
    'corrections' => $aiResult['corrections'],
    'vocabulary' => $aiResult['vocabulary']
], 201);

    } catch (Throwable $e) {
        error_log('Chatbot AI error: ' . $e->getMessage());

        errorResponse(
            500,
            'Your message was saved, but the AI could not generate a response. Please try again.'
        );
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
