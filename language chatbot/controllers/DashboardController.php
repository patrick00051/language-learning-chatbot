<?php
declare(strict_types=1);

// ===== DASHBOARD PAGE =====
// GET /api/student/dashboard
function dashboardIndex(): never
{
    $user = requireRole(["student", "tutor"]);
    $userId = (int) $user["id"];

    $progress = [];

    foreach (getProgress($userId) as $p) {
        $progress[] = [
            "lang"     => $p["lang"],
            "language" => $p["language"],
            "native"   => $p["native_name"],
            "average"  => (float) $p["average"],
            "quizzes"  => (int) $p["quizzes"]
        ];
    }

    $results = [];

    foreach (getLastResults($userId, 5) as $r) {
        $results[] = [
            "lang"  => $r["lang"],
            "level" => $r["level"],
            "date"  => $r["date"],
            "score" => (int) $r["score"],
            "total" => (int) $r["total"]
        ];
    }

    sendJson([
        "progress"      => $progress,
        "results"       => $results,
        "conversations" => getConversations($userId)
    ]);
}


// ===== GET ONE CONVERSATION =====
// GET /api/student/conversations/{id}
function dashboardConversation($id): never
{
    $user = requireRole(["student", "tutor"]);

    $conversation = getConversationWithMessages(
        (int) $id,
        (int) $user["id"]
    );

    if (!$conversation) {
        sendJson(["error" => "Conversation not found."], 404);
    }

    sendJson($conversation);
}


// ===== GET STUDENT CONVERSATIONS =====
function getConversations(int $userId): array
{
    $conversationModel = new Conversation();

    return $conversationModel->all($userId);
}


// ===== GET ONE CONVERSATION WITH ITS MESSAGES =====
function getConversationWithMessages(
    int $conversationId,
    int $userId
): ?array {

    $conversationModel = new Conversation();

    // Verify that this conversation belongs to this user.
    $conversation = $conversationModel->find(
        $conversationId,
        $userId
    );

    if (!$conversation) {
        return null;
    }

    // Retrieve its messages.
    $messageModel = new Message();

    $conversation["messages"] = $messageModel->forConversation(
        $conversationId
    );

    return $conversation;
}