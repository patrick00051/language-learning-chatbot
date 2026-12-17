<?php
declare(strict_types=1);

final class ChatbotSettings
{
    private const DEFAULT_SETTINGS = [
        'name' => 'LinguaBot',
        'tone' => 'Friendly',
        'replyLength' => 'Medium',
        'greeting' => "Hi! Let's practice together. What did you do today?",

        'languages' => [
            ['name' => 'English', 'on' => true],
            ['name' => 'Spanish', 'on' => true],
            ['name' => 'French', 'on' => true],
            ['name' => 'German', 'on' => false],
            ['name' => 'Arabic', 'on' => true],
        ],

        'levels' => [
            ['name' => 'Beginner', 'on' => true],
            ['name' => 'Intermediate', 'on' => true],
            ['name' => 'Advanced', 'on' => false],
        ],

        'defaultLevel' => 'Beginner',

        'topics' => [
            'Daily life',
            'Travel',
            'Food',
            'Work',
            'Hobbies',
        ],

        'options' => [
            'corrections' => true,
            'explanations' => true,
            'wordOfDay' => true,
            'quizzes' => false,
        ],

        'dailyGoal' => 20,
    ];

    public function __construct(private ?PDO $pdo = null) {}

    private function db(): PDO
    {
        return $this->pdo ??= Database::connection();
    }

    // GET: Load chatbot settings
    public function getSettings(): array
    {
        $stmt = $this->db()->prepare(
            'SELECT settings_json FROM chatbot_settings WHERE id = 1'
        );

        $stmt->execute();

        $row = $stmt->fetch();

        if (!$row) {
            return self::DEFAULT_SETTINGS;
        }

        $settings = json_decode(
            $row['settings_json'],
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        if (!is_array($settings)) {
            throw new RuntimeException('Invalid chatbot settings data.');
        }

        return $settings;
    }

    // SAVE: Store chatbot settings
    public function saveSettings(array $settings): void
    {
        $json = json_encode(
            $settings,
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        );

        $stmt = $this->db()->prepare(
            'INSERT INTO chatbot_settings (id, settings_json)
             VALUES (1, ?)
             ON DUPLICATE KEY UPDATE
             settings_json = VALUES(settings_json)'
        );

        $stmt->execute([$json]);
    }
}
