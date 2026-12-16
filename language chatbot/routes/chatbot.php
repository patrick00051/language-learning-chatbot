
<?php
declare(strict_types=1);

$chatbot = new ChatbotController();

return [
    'chatbot/conversations' => [
        'GET' => static fn() => $chatbot->conversations(),
        'POST' => static fn() => $chatbot->createConversation(),
    ],

    'chatbot/messages' => [
        'GET' => static fn() => $chatbot->messages(),
        'POST' => static fn() => $chatbot->send(),
    ],

    'chatbot/conversations/rename' => [
        'PUT' => static fn() => $chatbot->renameConversation(),
    ],

    'chatbot/conversations/delete' => [
        'DELETE' => static fn() => $chatbot->deleteConversation(),
    ],
];
