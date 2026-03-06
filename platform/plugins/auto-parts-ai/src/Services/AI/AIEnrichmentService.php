<?php

namespace Botble\AutoPartsAi\Services\AI;

use Botble\Ecommerce\Models\Product;
use Laravel\Prompts\Prompt;
use Illuminate\Support\Facades\Log;

// use Botble\AutoPartsAi\Services\AI\PromptBuilder;
// use Botble\AutoPartsAi\Services\AI\AIClient;
// use Botble\AutoPartsAi\Services\AI\AIResponseParser;

class AIEnrichmentService
{
    public function run(Product $product, ?string $url = null, ?string $referenceImagePath = null): array
    {
        // $textPrompt = PromptBuilder::build($product);

        $textPrompt = $url ? PromptBuilder::buildFromUrl([
            'name' => $product->name,
            'brand' => $product->brand,
            'part_number' => $product->part_number,
        ], $url) : PromptBuilder::build($product);

        $response = AIClient::ask($textPrompt);

        $referenceImagePath = ($referenceImagePath && file_exists($referenceImagePath))
            ? $referenceImagePath
            : null;

        if ($referenceImagePath) {
            $imagePrompt = PromptBuilder::buildImageReferencePrompt($product);

            $imageUrl = AIClient::generateImageWithReference(
                $imagePrompt,
                $referenceImagePath
            );
        } else {
            $imagePrompt = PromptBuilder::buildImagePrompt($product);

            $imageUrl = AIClient::generateImage($imagePrompt);
        }

        // $imagePrompt = $referenceImagePath ? PromptBuilder::buildImageReferencePrompt($product): PromptBuilder::buildImagePrompt($product);
        // $imageUrl = $referenceImagePath ? AIClient::generateImageWithReference($imagePrompt, $referenceImagePath) : AIClient::generateImage($imagePrompt);

        // Log::warning('imageeeeeeeeeeeeeeeeeeeee: ', ['Prompt' => $imageUrl]);

        $aiData = AIResponseParser::parse($response);

        // Log::warning('imageeeeeeeeeeeeeeeeeeee: ', ['image' => $imageUrl]);


        $aiData['generated_image_url'] = $imageUrl;

        // Optional: add default fallback
        $aiData['seo_product_description'] ??= '';
        $aiData['confidence_score'] ??= 0;
        $aiData['compatible_vehicles'] ??= [];
        $aiData['category'] ??= '';
        $aiData['technical_specifications'] ??= '';

        return $aiData;
    }
}
