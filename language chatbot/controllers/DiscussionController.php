
<?php
declare(strict_types=1);

/**
 * Student / tutor side of the discussion rooms.
 */
final class DiscussionController
{
    private const REASONS = ['Spam', 'Harassment', 'Off-topic', 'Other'];

    /**
     * Get the currently authenticated active student or tutor.
     */
    private function currentMember(): array
    {
        $userId = requireAuth();

        $user = (new User())->findById($userId);

        if (!$user || ($user['status'] ?? '') !== 'active') {
            errorResponse(403, 'Your account is inactive or unavailable.');
        }

        requireRole($user['role'], ['student', 'tutor']);

        return $user;
    }

    /**
     * Validate a positive integer ID.
     */
    private function readId(mixed $value): int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT);

        if ($id === false || $id < 1) {
            errorResponse(400, 'Invalid ID.');
        }

        return $id;
    }

    /**
     * GET /api/forum/rooms
     */
    public function rooms(): never
    {
        $this->currentMember();

        $rooms = (new ForumRoom())->all();

        successResponse('Discussion rooms loaded successfully.', [
            'rooms' => $rooms
        ]);
    }

    /**
     * GET /api/forum/members
     */
    public function members(): never
    {
        $this->currentMember();

        $members = (new User())->activeMembers();

        successResponse('Active members loaded successfully.', [
            'members' => $members
        ]);
    }

    /**
     * GET /api/forum/rooms/{id}/messages?after_id=
     */
    public function messages(array $params): never
    {
        $me = $this->currentMember();

        $roomId = $this->readId($params['id'] ?? null);

        $roomModel = new ForumRoom();
        $room = $roomModel->find($roomId);

        if (!$room) {
            errorResponse(404, 'Room not found.');
        }

        $afterId = filter_var(
            $_GET['after_id'] ?? 0,
            FILTER_VALIDATE_INT
        );

        if ($afterId === false || $afterId < 0) {
            errorResponse(400, 'Invalid after_id value.');
        }

        $rows = (new ForumMessage())->forRoom(
            $roomId,
            $afterId
        );

        foreach ($rows as &$message) {
            $message['id'] = (int) $message['id'];
            $message['mine'] =
                (int) $message['user_id'] === (int) $me['id'];
        }
        unset($message);

        successResponse('Messages loaded successfully.', [
            'room' => $room,
            'messages' => $rows
        ]);
    }

    /**
     * POST /api/forum/rooms/{id}/messages
     * JSON body: { "text": "..." }
     */
    public function send(array $params): never
    {
        $me = $this->currentMember();

        $roomId = $this->readId($params['id'] ?? null);

        $room = (new ForumRoom())->find($roomId);

        if (!$room) {
            errorResponse(404, 'Room not found.');
        }

        $input = readJsonBody();
        $text = trim($input['text'] ?? '');

        if (!is_string($input['text'] ?? null) ||
            $text === '' ||
            mb_strlen($text, 'UTF-8') > 1000) {
            errorResponse(422, 'Validation failed.', [
                'text' => 'Message is required and must not exceed 1000 characters.'
            ]);
        }

        $messages = new ForumMessage();

        $id = $messages->create(
            $roomId,
            (int) $me['id'],
            $text
        );

        $message = $messages->find($id);

        if (!$message) {
            errorResponse(500, 'Unable to retrieve the sent message.');
        }

        $message['id'] = (int) $message['id'];
        $message['mine'] = true;

        successResponse('Message sent successfully.', [
            'message' => $message
        ], 201);
    }

    /**
     * POST /api/forum/messages/{id}/report
     * JSON body: { "reason": "Spam" }
     */
    public function report(array $params): never
    {
        $me = $this->currentMember();

        $messageId = $this->readId($params['id'] ?? null);

        $message = (new ForumMessage())->find($messageId);

        if (!$message) {
            errorResponse(404, 'Message not found.');
        }

        $input = readJsonBody();
        $reason = $input['reason'] ?? '';

        if (!is_string($reason) ||
            !in_array($reason, self::REASONS, true)) {
            errorResponse(422, 'Choose a valid reason.', [
                'reason' => 'Use one of: ' . implode(', ', self::REASONS)
            ]);
        }

        if ((int) $message['user_id'] === (int) $me['id']) {
            errorResponse(409, 'You cannot report your own message.');
        }

        $reports = new ForumReport();

        if ($reports->alreadyReportedByUser(
            $messageId,
            (int) $me['id']
        )) {
            errorResponse(409, 'You already reported this message.');
        }

        $reports->create(
            $message,
            (int) $me['id'],
            $me['name'],
            $reason
        );

        successResponse(
            'Thanks, the admins will review it.',
            [],
            201
        );
    }
}
