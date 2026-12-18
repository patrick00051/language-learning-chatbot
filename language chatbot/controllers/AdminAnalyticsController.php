<?php
declare(strict_types=1);

final class AdminAnalyticsController
{
    public function __construct(private AdminAnalytics $analytics) {}

    // GET: Load admin analytics
    public function show(string $range): never
    {
        if (!in_array($range, ['week', 'month'], true)) {
            errorResponse(422, 'Invalid analytics time range.');
        }

        $overview = $this->analytics->getOverview();

        // Get engagement and activity together.
        $rangeData = $this->analytics->getRangeData($range);

        $languages = $this->analytics->getLanguages();
        $quiz = $this->analytics->getQuiz();

        successResponse('Analytics loaded successfully.', [
            'overview' => $overview,
            'engagement' => [
                'labels' => $rangeData['labels'],
                'students' => $rangeData['students'],
                'tutors' => $rangeData['tutors']
            ],
            'activity' => $rangeData['activity'],
            'languages' => $languages,
            'quiz' => $quiz,
            'range' => $range
        ]);
    }
}
