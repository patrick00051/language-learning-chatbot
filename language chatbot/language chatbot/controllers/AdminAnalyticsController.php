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
        $engagement = $this->analytics->getEngagement($range);
        $languages = $this->analytics->getLanguages();
        $activity = $this->analytics->getActivity();

        successResponse('Analytics loaded successfully.', [
            'overview' => $overview,
            'engagement' => $engagement,
            'languages' => $languages,
            'activity' => $activity,
            'range' => $range
        ]);
    }
}
