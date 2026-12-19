<?php
declare(strict_types=1);

final class ChatbotSettingsController
{
    public function __construct(private ChatbotSettings $settings) {}

    // GET: Display chatbot settings
    public function show(): never
    {
        $settings = $this->settings->getSettings();

        successResponse('Chatbot settings loaded successfully.', [
            'settings' => $settings
        ]);
    }

    // PUT: Update chatbot settings
    public function update(array $data): never
    {
        // Convert nested objects into arrays
        $data = json_decode(
            json_encode($data, JSON_THROW_ON_ERROR),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $required = [
            'name', 'tone', 'replyLength', 'greeting',
            'languages', 'levels', 'defaultLevel',
            'topics', 'options', 'dailyGoal'
        ];

        foreach ($required as $field) {
            if (!array_key_exists($field, $data)) {
                errorResponse(422, "Missing setting: {$field}");
            }
        }

        if (
            !is_string($data['name']) ||
            trim($data['name']) === '' ||
            !is_string($data['tone']) ||
            !is_string($data['replyLength']) ||
            !is_string($data['greeting'])
        ) {
            errorResponse(422, 'Invalid chatbot information.');
        }

        if (
            !is_array($data['languages']) ||
            !is_array($data['levels']) ||
            !is_array($data['topics']) ||
            !is_array($data['options'])
        ) {
            errorResponse(422, 'Invalid chatbot settings lists.');
        }

        foreach ($data['languages'] as $language) {
            if (
                !is_array($language) ||
                !is_string($language['name'] ?? null) ||
                !is_bool($language['on'] ?? null)
            ) {
                errorResponse(422, 'Invalid language settings.');
            }
        }

        foreach ($data['levels'] as $level) {
            if (
                !is_array($level) ||
                !is_string($level['name'] ?? null) ||
                !is_bool($level['on'] ?? null)
            ) {
                errorResponse(422, 'Invalid difficulty level settings.');
            }
        }

        foreach ($data['topics'] as $topic) {
            if (!is_string($topic) || trim($topic) === '') {
                errorResponse(422, 'Invalid topic name.');
            }
        }

        $optionKeys = [
            'corrections',
            'explanations',
            'wordOfDay',
            'quizzes'
        ];

        foreach ($optionKeys as $key) {
            if (!is_bool($data['options'][$key] ?? null)) {
                errorResponse(422, 'Invalid chatbot options.');
            }
        }

        $enabledLevels = array_column(
            array_filter($data['levels'], fn($level) => $level['on']),
            'name'
        );

        if (!in_array($data['defaultLevel'], $enabledLevels, true)) {
            errorResponse(422, 'The default level must be enabled.');
        }

        if (
            !is_int($data['dailyGoal']) ||
            $data['dailyGoal'] < 1 ||
            $data['dailyGoal'] > 200
        ) {
            errorResponse(422, 'Daily goal must be between 1 and 200.');
        }

        $this->settings->saveSettings($data);

        successResponse('Chatbot settings updated successfully.', [
            'settings' => $this->settings->getSettings()
        ]);
    }
}
