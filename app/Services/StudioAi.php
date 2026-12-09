<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class StudioAi
{
    public function available(): bool
    {
        return $this->provider() === 'Ollama' || filled(config('studio.gemini_key'));
    }

    public function provider(): string
    {
        return config('studio.ai_provider') === 'ollama' ? 'Ollama' : 'Gemini';
    }

    public function readsAttachments(): bool
    {
        return $this->provider() === 'Gemini';
    }

    public function json(string $instruction, array $input, array $files = [], ?array $schema = null): array
    {
        if ($this->provider() === 'Ollama') {
            $response = Http::acceptJson()->withoutRedirecting()->connectTimeout(3)->timeout(40)
                ->post('http://127.0.0.1:11434/api/chat', [
                    'model' => config('studio.ollama_model'),
                    'stream' => false,
                    'format' => $schema ?? 'json',
                    'options' => ['temperature' => 0.2, 'num_predict' => 1152],
                    'messages' => [
                        ['role' => 'system', 'content' => $instruction],
                        ['role' => 'user', 'content' => json_encode($input, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE)],
                    ],
                ]);

            $result = $response->successful() ? json_decode((string) $response->json('message.content'), true) : null;
            if (! is_array($result)) {
                throw new RuntimeException('Ollama did not return usable JSON.');
            }

            return $result;
        }

        $model = config('studio.gemini_model');

        if (! $this->available() || ! preg_match('/^[a-z0-9.-]+$/iD', $model)) {
            throw new RuntimeException('Set GEMINI_API_KEY and GEMINI_MODEL in the environment.');
        }

        $response = Http::acceptJson()
            ->withHeaders(['x-goog-api-key' => config('studio.gemini_key')])
            ->withoutRedirecting()
            ->connectTimeout(4)
            ->timeout(35)
            ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", [
                'systemInstruction' => ['parts' => [['text' => $instruction]]],
                'contents' => [['parts' => [
                    ['text' => json_encode($input, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE)],
                    ...$files,
                ]]],
                'generationConfig' => array_filter([
                    'responseMimeType' => 'application/json', 'maxOutputTokens' => 4096, 'responseJsonSchema' => $schema,
                ]),
            ]);

        $result = $response->successful()
            ? json_decode((string) $response->json('candidates.0.content.parts.0.text'), true)
            : null;

        if (! is_array($result)) {
            throw new RuntimeException('Gemini did not return usable JSON.');
        }

        return $result;
    }
}
