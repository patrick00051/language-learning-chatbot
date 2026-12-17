
<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/ai.php';

final class AIService
{
    public function generateReply(
        array $messages,
        string $targetLanguage,
        string $level = 'Beginner'
    ): array {
        if (!defined('GROQ_API_KEY') || GROQ_API_KEY === '') {
            throw new RuntimeException('Groq API key is not configured.');
        }

        $systemPrompt = "
You are a multilingual language-learning chatbot.

The student's target language is {$targetLanguage}.
The student's level is {$level}.

Your job:
1. Communicate primarily in {$targetLanguage}.
2. Correct the student's grammar mistakes.
3. Explain corrections simply according to the student's level.
4. Suggest useful new vocabulary.
5. Give examples for new vocabulary.
6. Be friendly, patient, and encouraging.

IMPORTANT:
Return ONLY a valid JSON object.
Do not use Markdown code blocks.

Use exactly this structure:

{
    \"reply\": \"Your normal chatbot response\",
    \"corrections\": [
        {
            \"original\": \"The student's incorrect sentence\",
            \"corrected\": \"The corrected sentence\",
            \"explanation\": \"A simple explanation\"
        }
    ],
    \"vocabulary\": [
        {
            \"word\": \"The new word\",
            \"meaning\": \"Its meaning\",
            \"example\": \"An example sentence\"
        }
    ]
}

Rules:
- All text should be primarily in {$targetLanguage}.
- Include only actual corrections when mistakes exist.
- If there are no mistakes, return an empty corrections array.
- Suggest 1 to 3 useful words when appropriate.
- If there are no useful new words, return an empty vocabulary array.
- The reply must remain a natural conversation, not just a list of corrections.
";

        $apiMessages = [
            [
                'role' => 'system',
                'content' => $systemPrompt
            ]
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

        $content = $result['choices'][0]['message']['content'] ?? '';

        if (!is_string($content) || trim($content) === '') {
            throw new RuntimeException('The AI returned an empty response.');
        }

        $content = trim($content);

        // Remove Markdown code fences if the AI includes them.
        $content = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $content);

        $replyData = json_decode($content, true);

        if (
            !is_array($replyData) ||
            !isset($replyData['reply']) ||
            !is_string($replyData['reply']) ||
            !isset($replyData['corrections']) ||
            !is_array($replyData['corrections']) ||
            !isset($replyData['vocabulary']) ||
            !is_array($replyData['vocabulary'])
        ) {
            throw new RuntimeException('The AI returned an invalid response format.');
        }

        return $replyData;
    }
}
