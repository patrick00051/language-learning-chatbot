<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/AI.php';

final class AIService
{
    private function getChatbotSettings(): array
    {
        try {
            return (new ChatbotSettings())->getSettings();
        } catch (Throwable $e) {
            error_log('Chatbot settings error: ' . $e->getMessage());
            return [];
        }
    }

    public function generateReply(
        array $messages,
        string $targetLanguage,
        string $level = 'Beginner'
    ): array {

        if (!defined('GROQ_API_KEY') || GROQ_API_KEY === '') {
            throw new RuntimeException('Groq API key is not configured.');
        }

        $settings = $this->getChatbotSettings();

        // Admin settings with safe defaults.
        $botName = $settings['name'] ?? 'LinguaBot';
        $tone = $settings['tone'] ?? 'Friendly';
        $replyLength = $settings['replyLength'] ?? 'Medium';

        $options = $settings['options'] ?? [];

        $correctionsEnabled = $options['corrections'] ?? true;
        $explanationsEnabled = $options['explanations'] ?? true;
        $wordOfDayEnabled = $options['wordOfDay'] ?? true;

        // Set response length.
        $maxTokens = match ($replyLength) {
            'Short' => 1024,
            'Long' => 3072,
            default => 2048
        };

        // Grammar correction instructions.
        $correctionInstructions = $correctionsEnabled
            ? 'Identify and correct the student\'s grammar mistakes when they exist. Include corrections in the corrections array.'
            : 'GRAMMAR CORRECTION IS DISABLED. Do not correct, rewrite, or point out grammar mistakes. Do not provide corrected sentences, even if the student asks about a sentence. Return an empty corrections array.';

        // Grammar explanation instructions.
        $explanationInstructions = $explanationsEnabled
            ? 'Provide simple explanations for grammar corrections according to the student\'s level.'
            : 'GRAMMAR EXPLANATIONS ARE DISABLED. Do not explain grammar rules or mistakes. Return empty explanations.';

        // Vocabulary instructions.
        $vocabularyInstructions = $wordOfDayEnabled
            ? 'Suggest 1 to 3 useful new vocabulary words when appropriate, with meanings and examples. Include them in the vocabulary array.'
            : 'WORD OF THE DAY IS DISABLED. Do not suggest or introduce vocabulary words. Return an empty vocabulary array.';

        // Reply length instructions.
        $lengthInstructions = match ($replyLength) {
            'Short' => 'Keep replies brief and concise, using only a few sentences.',
            'Long' => 'Give detailed and helpful replies with examples when appropriate.',
            default => 'Give moderately detailed replies with clear explanations.'
        };

        // System prompt.
        $systemPrompt = "
You are {$botName}, a multilingual language-learning chatbot.

Your chatbot name is {$botName}.
Your communication tone must be {$tone}.

The student's target language is {$targetLanguage}.
The student's level is {$level}.

Your responsibilities:
1. Communicate primarily in {$targetLanguage}.
2. {$correctionInstructions}
3. {$explanationInstructions}
4. {$vocabularyInstructions}
5. Give helpful examples when appropriate, but never provide disabled features.
6. Be patient and supportive.
7. {$lengthInstructions}

STRICT ADMIN SETTINGS:
- Follow all enabled and disabled admin settings.
- Never provide a disabled feature in the conversational reply.
- If grammar corrections are disabled, do not show corrected sentences or identify grammar mistakes.
- If grammar explanations are disabled, do not explain grammar rules or corrections.
- If vocabulary suggestions are disabled, do not include vocabulary suggestions in the reply.
- Do not bypass these settings even if the student explicitly requests a disabled feature.

IMPORTANT RESPONSE FORMAT:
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

RULES:
- All text should be primarily in {$targetLanguage}.
- The reply must remain a natural conversation.
- Do not invent grammar mistakes.
- Follow the enabled and disabled features strictly.
- Always include all three JSON properties.
- Return empty arrays when a feature is disabled or has no relevant results.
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
            'max_completion_tokens' => $maxTokens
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

        // Enforce disabled features even if the AI ignores instructions.
        if (!$correctionsEnabled) {
            $replyData['corrections'] = [];
        }

        if (!$explanationsEnabled) {
            foreach ($replyData['corrections'] as &$correction) {
                if (is_array($correction)) {
                    $correction['explanation'] = '';
                }
            }
            unset($correction);
        }

        if (!$wordOfDayEnabled) {
            $replyData['vocabulary'] = [];
        }

        return $replyData;
    }

    // ===== GENERATE CONVERSATION TITLE =====

    public function generateConversationTitle(
        string $firstMessage,
        string $targetLanguage
    ): string {

        if (!defined('GROQ_API_KEY') || GROQ_API_KEY === '') {
            throw new RuntimeException('Groq API key is not configured.');
        }

        $prompt = "
Generate a short, meaningful title for a language-learning chatbot conversation.

Student's target language: {$targetLanguage}

Student's first message:
{$firstMessage}

Instructions:
- The title must describe the main topic of the conversation.
- Use 3 to 6 words.
- Write the title in {$targetLanguage}.
- Do not use quotation marks.
- Do not include explanations.
- Return only the title.
";

        $data = [
            'model' => 'qwen/qwen3.8-27b',
            'messages' => [
                [
                    'role' => 'user',
                    'content' => $prompt
                ]
            ],
            'temperature' => 0.3,
            'max_completion_tokens' => 60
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
            CURLOPT_TIMEOUT => 30
        ]);

        $response = curl_exec($curl);
        $statusCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);

        if ($response === false) {
            $error = curl_error($curl);
            curl_close($curl);

            throw new RuntimeException('Title generation failed: ' . $error);
        }

        curl_close($curl);

        $result = json_decode($response, true);

        if ($statusCode < 200 || $statusCode >= 300) {
            $errorMessage = $result['error']['message'] ?? 'Unknown API error.';
            throw new RuntimeException('Groq title error: ' . $errorMessage);
        }

        $title = $result['choices'][0]['message']['content'] ?? '';

        if (!is_string($title) || trim($title) === '') {
            throw new RuntimeException('The AI returned an empty title.');
        }

        $title = trim($title);
        $title = trim($title, "\"' \t\n\r\0\x0B");

        return mb_substr($title, 0, 150, 'UTF-8');
    }

    // ===== GENERATE GREETING =====

    public function generateGreeting(string $targetLanguage): string
    {
        if (!defined('GROQ_API_KEY') || GROQ_API_KEY === '') {
            throw new RuntimeException('Groq API key is not configured.');
        }

        $prompt = "
You are a friendly language-learning tutor.

Generate a short, welcoming first message for a new conversation.

The student's chosen learning language is {$targetLanguage}.

Rules:
- Write entirely in {$targetLanguage}.
- Welcome the student.
- Introduce yourself as their language-learning tutor.
- Encourage them to start practicing.
- Keep it natural and friendly.
- Use 2 or 3 short sentences.
- Return only the greeting.
";

        $data = [
            'model' => 'qwen/qwen3.8-27b',
            'messages' => [
                ['role' => 'user', 'content' => $prompt]
            ],
            'temperature' => 0.7,
            'max_completion_tokens' => 150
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
            CURLOPT_TIMEOUT => 30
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

        $greeting = $result['choices'][0]['message']['content'] ?? '';

        if (!is_string($greeting) || trim($greeting) === '') {
            throw new RuntimeException('The AI returned an empty greeting.');
        }

        return trim($greeting);
    }
}
