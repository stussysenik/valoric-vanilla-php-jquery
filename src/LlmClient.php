<?php
// b2b/src/LlmClient.php — BYOK client. No server-side key storage. Key passes through.

class LlmClient {
    private string $apiKey;
    private string $provider;

    public function __construct(string $apiKey, string $provider = 'openai') {
        $this->apiKey = $apiKey;
        $this->provider = $provider;
    }

    public function complete(string $systemPrompt, string $userPrompt): ?string {
        if ($this->provider === 'anthropic') {
            return $this->anthropic($systemPrompt, $userPrompt);
        }
        return $this->openai($systemPrompt, $userPrompt);
    }

    private function openai(string $system, string $user): ?string {
        $payload = [
            'model' => 'gpt-4o-mini',
            'messages' => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $user]
            ],
            'temperature' => 0,
            'response_format' => ['type' => 'json_object']
        ];

        $ch = curl_init('https://api.openai.com/v1/chat/completions');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $this->apiKey
            ],
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_TIMEOUT => 30
        ]);

        $res = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code !== 200) return null;

        $data = json_decode($res, true);
        return $data['choices'][0]['message']['content'] ?? null;
    }

    private function anthropic(string $system, string $user): ?string {
        $payload = [
            'model' => 'claude-sonnet-4-20250514',
            'max_tokens' => 1024,
            'system' => $system,
            'messages' => [
                ['role' => 'user', 'content' => $user . "\n\nRespond with ONLY valid JSON, no markdown, no explanation."]
            ]
        ];

        $ch = curl_init('https://api.anthropic.com/v1/messages');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'x-api-key: ' . $this->apiKey,
                'anthropic-version: 2023-06-01'
            ],
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_TIMEOUT => 30
        ]);

        $res = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code !== 200) return null;

        $data = json_decode($res, true);
        $text = $data['content'][0]['text'] ?? '';
        $text = preg_replace('/^```json\s*|\s*```$/', '', trim($text));
        return $text;
    }
}
