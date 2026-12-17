<?php
declare(strict_types=1);

/** Admin side of the forum: reports, messages and discussion groups. */
final class ForumController
{
    public function __construct(private ForumModeration $forum, private User $users) {}

    // ===================== STAT CARDS =====================

    // GET admin/forum/stats
    public function stats(): never
    {
        successResponse('Forum stats loaded.', $this->forum->stats());
    }

    // ===================== REPORTS =====================

    // GET admin/forum/reports?status=open|removed|dismissed   (empty = all)
    public function reports(): never
    {
        $status = is_string($_GET['status'] ?? null) ? $_GET['status'] : '';
        if ($status !== '' && !in_array($status, ForumModeration::REPORT_STATUSES, true)) {
            errorResponse(422, 'Invalid status.', ['status' => 'Use open, removed or dismissed.']);
        }
        successResponse('Reports loaded.', ['reports' => $this->forum->reports($status)]);
    }

    // PUT admin/forum/reports/remove?id=   (deletes the message and closes its open reports)
    public function removeReported(): never
    {
        $report = $this->openReport();
        if ($report['message_id'] !== null) {
            $this->forum->deleteMessage((int) $report['message_id']);
        } else {
            $this->forum->setReportStatus((int) $report['id'], 'removed');   // message was already deleted
        }
        successResponse('Message removed.');
    }

    // PUT admin/forum/reports/dismiss?id=
    public function dismissReport(): never
    {
        $report = $this->openReport();
        $this->forum->setReportStatus((int) $report['id'], 'dismissed');
        successResponse('Report dismissed.');
    }

    // PUT admin/forum/reports/deactivate?id=   (deactivates the author of the reported message)
    public function deactivateAuthor(int $adminId): never
    {
        $report = $this->openReport();
        if ($report['author_id'] === null) errorResponse(404, 'This user no longer exists.');

        $author = $this->users->findById((int) $report['author_id']);
        if (!$author) errorResponse(404, 'This user no longer exists.');
        if ((int) $author['id'] === $adminId) errorResponse(409, 'You cannot deactivate your own account.');
        if ($author['role'] === 'admin') errorResponse(409, 'Admin accounts cannot be deactivated here.');

        $this->forum->setUserStatus((int) $author['id'], 'inactive');
        successResponse('User deactivated.');
    }

    // ===================== ALL MESSAGES =====================

    // GET admin/forum/messages?search=&room_id=&page=&limit=
    public function messages(): never
    {
        $page   = max(1, (int) ($_GET['page'] ?? 1));
        $limit  = min(100, max(1, (int) ($_GET['limit'] ?? 100)));
        $search = is_string($_GET['search'] ?? null) ? trim($_GET['search']) : '';
        $roomId = max(0, (int) ($_GET['room_id'] ?? 0));

        $total = $this->forum->countMessages($search, $roomId);
        successResponse('Messages loaded.', [
            'messages'   => $this->forum->searchMessages($search, $roomId, $limit, ($page - 1) * $limit),
            'pagination' => ['page' => $page, 'limit' => $limit, 'total' => $total, 'pages' => (int) ceil($total / $limit)],
        ]);
    }

    // DELETE admin/forum/messages?id=
    public function deleteMessage(): never
    {
        $id = $this->id();
        if (!$this->forum->findMessage($id)) errorResponse(404, 'Message not found.');
        $this->forum->deleteMessage($id);
        successResponse('Message deleted.');
    }

    // ===================== DISCUSSION GROUPS =====================

    // GET admin/forum/rooms
    public function rooms(): never
    {
        successResponse('Groups loaded.', ['rooms' => $this->forum->rooms()]);
    }

    // POST admin/forum/rooms   {name}
    public function createRoom(array $data): never
    {
        $name = $this->roomName($data, 0);
        try {
            $id = $this->forum->createRoom($name);
        } catch (PDOException $e) {
            if (isDuplicateKey($e)) $this->nameTakenError();
            throw $e;
        }
        successResponse('Group created.', ['id' => $id, 'name' => $name, 'messages' => 0], 201);
    }

    // PUT admin/forum/rooms?id=   {name}
    public function renameRoom(array $data): never
    {
        $room = $this->targetRoom();
        $name = $this->roomName($data, (int) $room['id']);
        try {
            $this->forum->renameRoom((int) $room['id'], $room['name'], $name);
        } catch (PDOException $e) {
            if (isDuplicateKey($e)) $this->nameTakenError();
            throw $e;
        }
        successResponse('Group renamed.', ['id' => (int) $room['id'], 'name' => $name]);
    }

    // DELETE admin/forum/rooms?id=   (deletes the group and all its messages)
    public function deleteRoom(): never
    {
        $room = $this->targetRoom();
        $this->forum->deleteRoom((int) $room['id']);
        successResponse('Group deleted.');
    }

    // ===================== HELPERS =====================

    // The ?id= of the request, as a positive integer.
    private function id(): int
    {
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        if (!is_int($id) || $id < 1) errorResponse(422, 'A valid id is required.');
        return $id;
    }

    private function openReport(): array
    {
        $report = $this->forum->findReport($this->id());
        if (!$report) errorResponse(404, 'Report not found.');
        if ($report['status'] !== 'open') errorResponse(409, 'This report is already resolved.');
        return $report;
    }

    private function targetRoom(): array
    {
        $room = $this->forum->findRoom($this->id());
        if (!$room) errorResponse(404, 'Group not found.');
        return $room;
    }

    // Validated group name: 2-30 characters, no control characters, not used by another group.
    private function roomName(array $data, int $exceptId): string
    {
        $name = is_string($data['name'] ?? null) ? trim($data['name']) : '';
        $length = mb_strlen($name);
        if ($length < 2 || $length > 30 || preg_match('/^[^\p{C}]+$/u', $name) !== 1) {
            $message = 'Enter a name between 2 and 30 characters.';
            errorResponse(422, $message, ['name' => $message]);
        }
        if ($this->forum->roomNameTaken($name, $exceptId)) $this->nameTakenError();
        return $name;
    }

    private function nameTakenError(): never
    {
        $message = 'A group with this name already exists.';
        errorResponse(409, $message, ['name' => $message]);
    }
}