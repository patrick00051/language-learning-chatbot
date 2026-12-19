<?php
declare(strict_types=1);

final class AdminForumController
{
    public function __construct(private ForumModeration $forum) {}

    // GET: Load forum management data
    public function show(): never
    {
        successResponse('Forum data loaded successfully.', [
            'stats' => $this->forum->stats(),
            'reports' => $this->forum->reports(''),
            'rooms' => $this->forum->rooms()
        ]);
    }

    // GET: Load reports by status
    public function getReports(string $status): never
    {
        if (!in_array($status, ['', 'open', 'removed', 'dismissed'], true)) {
            errorResponse(422, 'Invalid report status.');
        }

        successResponse('Reports loaded successfully.', [
            'reports' => $this->forum->reports($status)
        ]);
    }

    // PUT: Update a report status
    public function updateReport(int $id, array $data): never
    {
        $status = $data['status'] ?? null;

        if (!is_string($status) ||
            !in_array($status, ['removed', 'dismissed'], true)) {
            errorResponse(422, 'Invalid report status.');
        }

        $report = $this->forum->findReport($id);

        if (!$report) {
            errorResponse(404, 'Report not found.');
        }

        if ($report['status'] !== 'open') {
            errorResponse(409, 'This report has already been resolved.');
        }

        if ($status === 'removed') {
            if ($report['message_id'] !== null) {
                $this->forum->deleteMessage((int) $report['message_id']);
            } else {
                $this->forum->setReportStatus($id, 'removed');
            }
        } else {
            $this->forum->setReportStatus($id, 'dismissed');
        }

        successResponse('Report updated successfully.');
    }

    // PUT: Deactivate the user who authored a reported message
    public function deactivateUser(int $id): never
    {
        $report = $this->forum->findReport($id);

        if (!$report) {
            errorResponse(404, 'Report not found.');
        }

        if ($report['status'] !== 'open') {
            errorResponse(409, 'This report has already been resolved.');
        }

        if ($report['author_id'] === null) {
            errorResponse(404, 'The message author is no longer available.');
        }

        $this->forum->setUserStatus(
            (int) $report['author_id'],
            'inactive'
        );

        successResponse('User deactivated successfully.');
    }

    // GET: Search forum messages
    public function getMessages(array $params): never
    {
        $search = $params['search'] ?? '';
        $roomId = filter_var(
            $params['roomId'] ?? 0,
            FILTER_VALIDATE_INT
        );
        $page = filter_var(
            $params['page'] ?? 1,
            FILTER_VALIDATE_INT
        );

        if (!is_string($search) || $roomId === false ||
            $page === false || $roomId < 0 || $page < 1) {
            errorResponse(422, 'Invalid message search parameters.');
        }

        $limit = 20;
        $offset = ($page - 1) * $limit;

        successResponse('Messages loaded successfully.', [
            'messages' => $this->forum->searchMessages(
                trim($search),
                $roomId,
                $limit,
                $offset
            ),
            'total' => $this->forum->countMessages(
                trim($search),
                $roomId
            ),
            'page' => $page
        ]);
    }

    // DELETE: Delete a forum message
    public function deleteMessage(int $id): never
    {
        if (!$this->forum->findMessage($id)) {
            errorResponse(404, 'Message not found.');
        }

        $this->forum->deleteMessage($id);

        successResponse('Message deleted successfully.');
    }

    // POST: Create a discussion group
    public function createRoom(array $data): never
    {
        $name = $data['name'] ?? null;

        if (!is_string($name)) {
            errorResponse(422, 'Group name is required.');
        }

        $name = trim($name);

        if (strlen($name) < 2 || strlen($name) > 30) {
            errorResponse(422, 'Group name must be between 2 and 30 characters.');
        }

        if ($this->forum->roomNameTaken($name)) {
            errorResponse(409, 'A group with this name already exists.');
        }

        $id = $this->forum->createRoom($name);

        successResponse('Discussion group created successfully.', [
            'id' => $id,
            'name' => $name
        ], 201);
    }

    // PUT: Rename a discussion group
    public function renameRoom(int $id, array $data): never
    {
        $name = $data['name'] ?? null;

        if (!is_string($name)) {
            errorResponse(422, 'Group name is required.');
        }

        $name = trim($name);

        if (strlen($name) < 2 || strlen($name) > 30) {
            errorResponse(422, 'Group name must be between 2 and 30 characters.');
        }

        $room = $this->forum->findRoom($id);

        if (!$room) {
            errorResponse(404, 'Discussion group not found.');
        }

        if ($this->forum->roomNameTaken($name, $id)) {
            errorResponse(409, 'A group with this name already exists.');
        }

        $this->forum->renameRoom($id, $room['name'], $name);

        successResponse('Discussion group renamed successfully.', [
            'id' => $id,
            'name' => $name
        ]);
    }

    // DELETE: Delete a discussion group
    public function deleteRoom(int $id): never
    {
        if (!$this->forum->findRoom($id)) {
            errorResponse(404, 'Discussion group not found.');
        }

        $this->forum->deleteRoom($id);

        successResponse('Discussion group deleted successfully.');
    }
}
