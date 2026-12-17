<?php
declare(strict_types=1);

final class TutorAnalyticsController
{
    public function __construct(private TutorAnalytics $analytics) {}

    // GET: Load tutor analytics
    public function show(int $tutorId): never
    {
        try {
            $data = $this->analytics->getDashboardData($tutorId);

            successResponse(
                'Tutor analytics loaded successfully.',
                $data
            );
        } catch (Throwable $e) {
            errorResponse(
                500,
                'Unable to load tutor analytics.'
            );
        }
    }
}
