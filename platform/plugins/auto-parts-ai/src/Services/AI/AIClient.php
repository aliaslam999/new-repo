<?php

namespace Botble\AutoPartsAi\Services\AI;


use OpenAI;
use Illuminate\Support\Facades\Log;
use Botble\Ecommerce\Models\Product;

class AIClient
{
    protected static function client()
    {
        return OpenAI::client(config('services.openai.api_key'));
    }

    public static function ask(string $prompt): string
    {
        $client = self::client();

        $response = $client->chat()->create([
            'model' => 'gpt-4.1-mini', // recommended (fast + cheap)
            'messages' => [
                [
                    'role' => 'system',
                    'content' => 'You are an expert auto spare parts assistant. Return ONLY valid JSON.'
                ],
                [
                    'role' => 'user',
                    'content' => $prompt
                ],
            ],
            'temperature' => 0.3,
        ]);

        return $response->choices[0]->message->content ?? '';
    }

    public static function generateImageWithReference(string $prompt, string $imagePath): ?string
    {
        try {
            $response = self::client()->images()->edit([
                'model' => 'gpt-image-1',
                'image' => fopen($imagePath, 'r'),
                'prompt' => $prompt,
                'size' => '1024x1024',
            ]);

            if (!isset($response->data[0]->b64_json)) {
                return null;
            }

            return $response->data[0]->b64_json;
        } catch (\Throwable $e) {
            \Log::error('Image edit failed', [
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    public static function generateImage(string $prompt): ?string
    {
        try {
            $response = self::client()->images()->create([
                'model' => 'gpt-image-1',
                'prompt' => $prompt,
                'size' => '1024x1024',
            ]);

            if (!isset($response->data[0]->b64_json)) {
                \Log::error('Image API did not return base64 data', [
                    'response' => $response
                ]);
                return null;
            }

            return $response->data[0]->b64_json;
        } catch (\Throwable $e) {
            \Log::error('Image generation failed', [
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }
}
