
<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/ai.php';

final class AIService
{
    public function generateReply(array $messages, string $targetLanguage): string
    {
        if (!defined('GROQ_API_KEY') || GROQ_API_KEY === '') {
            throw new RuntimeException('Groq API key is not configured.');
        }

        $apiMessages = [];

        $apiMessages[] = [
            'role' => 'system',
            'content' =>
                "You are a multilingual language-learning tutor.

                Help the student practice {$targetLanguage}.

                Reply in the target language when appropriate.

                Correct grammar mistakes and explain why they are wrong.

                Suggest useful vocabulary with meanings and examples.

                Keep explanations clear and suitable for the student's level.

                Be friendly, patient, and educational."
        ];

        foreach ($messages as $message) {
            $apiMessages[] = [
                'role' => $message['role'],
                'content' => $message['content']
            ];
        }

        $data = [
            'model' => 'qwen/qwen3.8-27b',
            'messages' => $apiMessages,
            'temperature' => 0.7,
            'max_completion_tokens' => 2048
        ];

        $curl = curl_init(
            'https://api.groq.com/openai/v1/chat/completions'
        );

        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . GROQ_API_KEY
            ],
            CURLOPT_POSTFIELDS => json_encode($data),
            CURLOPT_TIMEOUT => 60
        ]);

        $response = curl_exec($curl);
        $statusCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);

        if ($response === false) {
            $error = curl_error($curl);
            curl_close($curl);

            throw new RuntimeException('AI connection failed: ' . $error);
        }

        curl_close($curl);

        $result = json_decode($response, true);

        if ($statusCode < 200 || $statusCode >= 300) {
            $errorMessage = $result['error']['message'] ?? 'Unknown API error.';

            throw new RuntimeException('Groq API error: ' . $errorMessage);
        }

        $reply = $result['choices'][0]['message']['content'] ?? '';

        if (!is_string($reply) || trim($reply) === '') {
            throw new RuntimeException('The AI returned an empty response.');
        }

        return trim($reply);
    }
}
