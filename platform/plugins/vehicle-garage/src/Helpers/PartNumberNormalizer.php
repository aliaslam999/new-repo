<?php

namespace Botble\VehicleGarage\Helpers;

class PartNumberNormalizer
{
    /**
     * Normalize part number for consistent searching
     * 
     * Rules:
     * - Trim whitespace
     * - Remove all spaces and tabs
     * - Convert to uppercase
     * - Keep dashes (do NOT remove)
     * - Collapse multiple consecutive dashes to single dash
     * 
     * @param string|null $input
     * @return string
     */
    public static function normalize(?string $input): string
    {
        if (empty($input)) {
            return '';
        }

        // Trim whitespace
        $normalized = trim($input);

        // Remove all spaces and tabs
        $normalized = preg_replace('/[\s\t]+/', '', $normalized);

        // Convert to uppercase
        $normalized = strtoupper($normalized);

        // Collapse multiple consecutive dashes to single dash
        $normalized = preg_replace('/-+/', '-', $normalized);

        // Remove leading/trailing dashes (optional, but cleaner)
        $normalized = trim($normalized, '-');

        return $normalized;
    }

    /**
     * Normalize for display (keeps original format but cleans up)
     * 
     * @param string|null $input
     * @return string
     */
    public static function normalizeForDisplay(?string $input): string
    {
        if (empty($input)) {
            return '';
        }

        $normalized = trim($input);
        $normalized = preg_replace('/\s+/', ' ', $normalized); // Collapse multiple spaces to single
        $normalized = strtoupper($normalized);

        return $normalized;
    }
}

