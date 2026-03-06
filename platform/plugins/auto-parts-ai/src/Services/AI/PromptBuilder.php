<?php

namespace Botble\AutoPartsAi\Services\AI;

use Botble\Ecommerce\Models\Product;

class PromptBuilder
{
    const SPEC_BY_CATEGORY = [
        'Air Filter' => [
            'filter_type',
            'dimensions',
            'length',
            'width',
            'height',
            'material',
            'filtration_efficiency',
        ],
        'Oil Filter' => [
            'filter_type',
            'thread_size',
            'height',
            'diameter',
            'material',
            'capacity',
        ],
        'Engine Oil' => [
            'oil_type',
            'viscosity',
            'api_grade',
            'volume',
        ],
        'Brake Pads' => [
            'material',
            'thickness',
            'wear_indicator',
            'noise_level',
            'anti_squeal_shim',
        ],
        'Brake Disc' => [
            'disc_type',
            'diameter',
            'thickness',
            'material',
        ],
    ];

    protected static function guessCategory(Product $product): ?string
    {
        $name = strtolower($product->name);

        return match (true) {
            str_contains($name, 'air filter') => 'Air Filter',
            str_contains($name, 'oil filter') => 'Oil Filter',
            str_contains($name, 'engine oil') => 'Engine Oil',
            str_contains($name, 'brake pad') => 'Brake Pads',
            str_contains($name, 'brake disc'),
            str_contains($name, 'brake rotor') => 'Brake Disc',
            default => null,
        };
    }
    public static function build(Product $product): string
    {

        $category = self::guessCategory($product);
        $allowedSpecs = self::SPEC_BY_CATEGORY[$category] ?? [];
        $specList = implode(', ', $allowedSpecs);

        return <<<PROMPT
You are an AI product enrichment assistant for auto spare parts. 
You are given the following product data:

Name: {$product->name}
Brand: {$product->brand}
Part Number: {$product->part_number}

Your task is to enrich this product by returning a JSON object with **exactly the following keys**:

1. "description" → short HTML snippet (summary/highlights), max 5 paragraphs. Include:
   - Key features of the part
   - Installation notes if relevant
   - Warranty or return info if available
   Use only <p> tags. Do NOT include <img> tags. Example:

<p>Brake Pad Set ensures reliable stopping power for mid-size sedans.</p>
<p>- 1 Year Manufacturer Warranty</p>
<p>- 30 Day Return Policy</p>
<p>- Free Cash on Delivery</p>

2. "content" → detailed HTML content for the product, including:
   - Full description and benefits
   - Compatibility details (models, years)
   - Material and technical specifications
   - Installation notes or tips
   - Keep it structured with <p> tags and <ul>/<li> if needed
   - Max 15–20 paragraphs
   Do NOT include <img> tags. Example:

<p>Brake Pad Set provides high-performance braking for vehicles like Toyota Camry (2015-2018), Honda Accord (2016-2019), and Ford Fusion (2014-2017).</p>
<p>- Material: Semi-metallic</p>
<p>- Thickness: 12mm</p>
<p>- Noise reduction: Yes</p>
<p>- Wear indicator: Included</p>
<p>- Installation type: Direct replacement</p>

3. "category" → string representing the MOST SPECIFIC CHILD product category.

   **Rules for category:**
   - Choose ONLY the most specific child category (not a parent)
   - Use common automotive part naming
   - Use singular form (e.g. "Brake Pad", not "Brake System")
   - Examples:
     - Brake pad → "Brake Pads"
     - Oil filter → "Oil Filter"
     - Air filter → "Air Filter"
     - Engine oil → "Engine Oil"

3a. "brand" → string representing the product brand.

   **Rules for brand:**
   - If brand is already provided in input, return the SAME brand
   - If brand is missing or null, infer the brand from product name or part number
   - Use exact brand naming commonly used in automotive parts catalogs
   - Do NOT invent unknown brands

4. "compatible_vehicles" → array of objects, each with:
   - "model": string
   - "year": string
   Example:
   [
       {"model": "Toyota Camry", "year": "2015-2018"},
       {"model": "Honda Accord", "year": "2016-2019"}
   ]
   If unknown, return an empty array

5. "technical_specifications" → key-value object.

Allowed specification keys for this product:
{$specList}

MANDATORY RULES:
- You MUST return at least ONE specification from the list above
- Use ONLY the keys listed above
- Do NOT invent new keys
- Values must be realistic automotive values
- If unsure, provide a reasonable industry-standard estimate
- NEVER return an empty object

6. "seo_product_description" → a single-line, SEO-friendly description summarizing the product, suitable for meta tags

7. "confidence_score" → float number between 0 and 1 representing AI confidence in the enrichment

**Additional rules:**
- Always return valid JSON
- Return all keys, even if empty (use null, [], or {})
- Do NOT include any extra text, explanation, or markdown
- Use plain HTML only, no <img> tags
- If a field is missing, use null (for strings), [] (for arrays), {} (for objects)

PROMPT;
    }
    public static function buildImagePrompt(Product $product): string
    {
        return <<<PROMPT
Create a high quality, ultra realistic studio product photograph of an automotive spare part.

Product Name: {$product->name}
Brand: {$product->brand}
Part Number: {$product->part_number}

IMAGE STYLE REQUIREMENTS:

- Professional automotive catalog photography
- Pure white or very light neutral studio background
- Product must be centered and clearly visible
- Sharp focus with high detail surface texture
- Realistic studio lighting with soft shadows
- Natural metal or plastic material reflection if applicable
- Maintain accurate product proportions

STRICT RULES:

- Do not add watermark
- Do not add text or labels
- Do not add branding logos
- Do not add any artificial design elements
- Do not add multiple objects
- Only generate the single product

CAMERA STYLE:

- Slightly angled catalog perspective (not flat front view)
- Commercial ecommerce product shot quality

The image must look like a professional marketplace product catalog photo.

PROMPT;
    }

    public static function buildFromUrl(array $data, string $url): string
    {
        $name = $data['name'] ?? null;
        $brand = $data['brand'] ?? null;
        $part_number = $data['part_number'] ?? null;

        return <<<PROMPT
You are an AI product enrichment assistant for auto spare parts.
You are given the following product data scraped from this URL: {$url}

Product data found:
- Name: {$name}
- Brand: {$brand}
- Part Number: {$part_number}

Your task is to enrich this product by returning a JSON object with exactly the following keys:

1. "name" → If missing, infer the most likely product name from available information.
2. "brand" → If missing, infer the brand from the product name or part number. If present, keep the same.
3. "part_number" → If missing, infer from the product page if possible. If unavailable, leave null.
4. "description" → short HTML snippet (max 5 paragraphs, <p> tags only)
5. "content" → detailed HTML content (max 20 paragraphs, <p>/<ul>/<li> tags only)
6. "category" → most specific child category
7. "compatible_vehicles" → array of { "model": string, "year": string }
8. "technical_specifications" → key-value object
9. "seo_product_description" → single-line SEO-friendly description
10. "confidence_score" → float between 0 and 1

MANDATORY:
- Always return valid JSON
- Include all keys even if some values are null, [], or {}
- Do not invent unknown brands
- Only realistic automotive values
- Do not include any extra text, explanation, or markdown

PROMPT;
    }


    public static function buildImageReferencePrompt(Product $product): string
    {
        return <<<PROMPT
You are given a reference image of an automotive spare part.

IMPORTANT INSTRUCTIONS:

- Use the reference image only to understand product structure and geometry.
- Do NOT replicate the original photograph composition.
- Do NOT copy lighting, camera angle, framing, or background style.
- Create a completely new professional studio product photograph of the same product model.

OUTPUT STYLE REQUIREMENTS:

- Different camera perspective from reference image
- Professional automotive catalog photography style
- Clean white or very light neutral background
- Centered product placement
- High sharpness and detail
- Realistic studio lighting but different shadow direction
- No watermark
- No text
- No branding marks

The final image must represent the same product but must look like a new photograph taken in a different studio session.

Product Name: {$product->name}
Brand: {$product->brand}
Part Number: {$product->part_number}

PROMPT;
    }
}
