<?php
/** Student / tutor side of the discussion rooms. */
class DiscussionController
{
    private const REASONS = ['Spam', 'Harassment', 'Off-topic', 'Other'];

    // GET /api/forum/rooms
    public function rooms(): void
    {
        success((new ForumRoom())->all());
    }

    // GET /api/forum/members
    public function members(): void
    {
        success((new User())->activeMembers());
    }

    // GET /api/forum/rooms/{id}/messages?after_id=
    public function messages(array $p): void
    {
        $room = (new ForumRoom())->find((int)$p['id']);
        if (!$room) fail('Room not found.', 404);

        $me = (int)currentUser()['id'];
        $rows = (new ForumMessage())->forRoom((int)$room['id'], (int)($_GET['after_id'] ?? 0));
        foreach ($rows as &$m) {
            $m['id'] = (int)$m['id'];
            $m['mine'] = (int)$m['user_id'] === $me;
        }
        success(['room' => $room, 'messages' => $rows]);
    }

    // POST /api/forum/rooms/{id}/messages   {text}
    public function send(array $p): void
    {
        if (!(new ForumRoom())->find((int)$p['id'])) fail('Room not found.', 404);

        $text = trim(input()['text'] ?? '');
        $errors = validate(['text' => $text], ['text' => 'required|max:1000']);
        if ($errors) fail('Validation failed.', 422, $errors);

        $messages = new ForumMessage();
        $id = $messages->create((int)$p['id'], (int)currentUser()['id'], $text);
        $m = $messages->find($id);
        $m['id'] = (int)$m['id'];
        $m['mine'] = true;
        success($m, 'Message sent.', 201);
    }

    // POST /api/forum/messages/{id}/report   {reason}
    public function report(array $p): void
    {
        $message = (new ForumMessage())->find((int)$p['id']);
        if (!$message) fail('Message not found.', 404);

        $reason = trim(input()['reason'] ?? '');
        if (!in_array($reason, self::REASONS, true)) fail('Choose a valid reason.', 422, ['reason' => 'Use one of: ' . implode(', ', self::REASONS)]);

        $me = currentUser();
        if ((int)$message['user_id'] === (int)$me['id']) fail('You cannot report your own message.', 409);

        $reports = new ForumReport();
        if ($reports->alreadyReportedByUser((int)$message['id'], (int)$me['id'])) fail('You already reported this message.', 409);

        $reports->create($message, (int)$me['id'], $me['name'], $reason);
        success([], 'Thanks, the admins will review it.', 201);
    }
}