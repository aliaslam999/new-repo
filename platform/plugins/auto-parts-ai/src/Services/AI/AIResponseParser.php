<?php

namespace Botble\AutoPartsAi\Services\AI;


class AIResponseParser
{
    public static function parse(string $response): array
    {
        // Remove extra whitespace or code blocks
        $response = trim($response);
        $response = preg_replace('/^```json|```$/i', '', $response);

        $data = json_decode($response, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            // Log error and return empty fallback
            \Log::error('AI JSON parse error', [
                'response' => $response,
                'error' => json_last_error_msg()
            ]);
            return [];
        }

        return $data;
    }
}
