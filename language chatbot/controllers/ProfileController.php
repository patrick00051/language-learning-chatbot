<?php
declare(strict_types=1);

final class ProfileController
{
    public function __construct(private User $users) {}

    private function currentUser(): array
    {
        $user = $this->users->findById(requireAuth());
        if (!$user) {
            logoutSession();
            errorResponse(401, 'Account no longer exists.');
        }
        requireRole($user['role'], ['student', 'tutor', 'admin']);
        return $user;
    }

    public function show(): never
    {
        successResponse('Profile loaded.', ['user' => User::publicData($this->currentUser())]);
    }

    public function update(array $data): never
    {
        $user = $this->currentUser();
        ValidationMiddleware::enforce(ValidationMiddleware::profile($data));
        $id = (int) $user['id'];
        $this->users->updateProfile($id, ValidationMiddleware::text($data, 'name'),
            ValidationMiddleware::text($data, 'preferredLanguage'), ValidationMiddleware::text($data, 'learningGoal'));
        $updated = $this->users->findById($id);
        if (!$updated) errorResponse(404, 'Account no longer exists.');
        successResponse('Your profile has been updated successfully!', ['user' => User::publicData($updated)]);
    }

    public function delete(array $data): never
    {
        $user = $this->currentUser();
        // Admin deletion is reserved for the team's account-administration policy.
        requireRole($user['role'], ['student', 'tutor']);
        if (!password_verify(ValidationMiddleware::password($data), $user['password_hash'])) {
            errorResponse(403, 'Incorrect password. Account was not deleted.');
        }
        try {
            if (!$this->users->delete((int) $user['id'])) errorResponse(404, 'Account no longer exists.');
        } catch (PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1451) {
                errorResponse(409, 'This account has related records. Contact the administrator.');
            }
            throw $e;
        }
        logoutSession();
        successResponse('Account deleted successfully.');
    }
}
