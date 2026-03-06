<?php

namespace Botble\AutoPartsAi\Jobs;

use Botble\Ecommerce\Models\Product;
use Botble\AutoPartsAi\Services\AI\AIEnrichmentService;
use Botble\AutoPartsAi\Services\AI\CompatibilityMapper;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Botble\Base\Enums\BaseStatusEnum;
use Illuminate\Http\Request;
use Botble\Ecommerce\Services\Products\StoreProductService;
use Botble\Ecommerce\Models\ProductCategory;
use Botble\Ecommerce\Models\SpecificationAttribute;
use Botble\Ecommerce\Models\SpecificationTable;
use Botble\Ecommerce\Models\SpecificationTableGroup;
use Illuminate\Support\Facades\DB;
use Botble\Media\Facades\RvMedia;
use Illuminate\Http\File;
use Illuminate\Http\UploadedFile;
use Botble\Base\Models\AdminNotification;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;


class EnrichAutoPartWithAIJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 600;
    public function __construct(public int $productId, public ?string $referenceImagePath = null) {}

    public function handle(AIEnrichmentService $service)
    {
        $product = Product::find($this->productId);

        if (!$product) return;

        $aiData = $service->run($product, $product->source_url ?? null, $this->referenceImagePath);
        $cvData = $aiData['compatible_vehicles'] ?? [];

        $existingImages = $product->images ?? [];
        $imagePath = null;
        
        if (!empty($aiData['generated_image_url'])) {
            $imagePath = $this->uploadImageToMedia($aiData['generated_image_url']);
        }
        
        $imagesArray = [
            $existingImages[0] ?? null,
            $imagePath['url'] ?? null,
        ];
        // Log::warning('image array: ', ['image array' => $imagesArray]);
        Log::warning('imageeeeeeeeeeeeeeeeeeee: ', ['aiData' => $aiData['generated_image_url'] ?? null,]);
        
        $aiSpecifications = $aiData['technical_specifications'] ?? [];

        // Log::warning('yyyyyyyyyyyyyyyyyyyyyyyyyy: ', ['aaa' => $aiSpecifications ?? null,]);
        // Log::warning('55555555555555555555555555: ', ['aaa' => $specificationAttributes ?? null,]);

        $preparedData = $this->prepareProductData($product, $aiData);

        $request = new Request(array_merge($preparedData, [
            'name' => $product->name,
            // 'description' => $aiData['description'] ?? null,
            'content' => $aiData['content'] ?? null,
            'status' => BaseStatusEnum::PENDING,
            'specification_table_id' => 2,

            'slug' => $product->slug,
            'slug_id' => $product->slugable?->id,
            'is_slug_editable' => 1,
            'images' => $imagesArray ?? [],

        ]));
        // Log::warning('requestttttttttttttttttt: ', ['requesttttt' => $request ?? null,]);
        $product =  app(StoreProductService::class)->execute($request, $product);

        $product->status = BaseStatusEnum::PENDING;
        $product->saveQuietly();

        // AdminNotification::create([
        //     'title' => 'AI Enrichment Completed for Product ID: ' . $product->id,
        //     'action_url' => 'admin.products.edit', $product->id,
        //     'description' => 'AI enrichment job completed successfully.',
        //     'action_label' => 'View Product',
        // ]);

        if ($this->referenceImagePath && file_exists($this->referenceImagePath)) {
            unlink($this->referenceImagePath);
        }

        CompatibilityMapper::map($product, $aiData);
    }

    protected function uploadImageToMedia(string $base64)
    {
        try {
            $imageData = base64_decode($base64);

            if (!$imageData) {
                return null;
            }

            $manager = new ImageManager(new Driver());

            // Create image from AI base64
            $image = $manager->read($imageData);
    
            // Load logo
            $logoPath = public_path('storage/general/logo.png');
    
            if (file_exists($logoPath)) {
    
                $logo = $manager->read($logoPath);
    
                /*
                ---------------------------------
                Resize logo relative to image
                ---------------------------------
                Example: make logo 20% of image width
                */
    
                $logoWidth = intval($image->width() * 0.20);
    
                $logo->scale(width: $logoWidth);
    
                /*
                ---------------------------------
                Add opacity (optional)
                ---------------------------------
                */
    
                // $logo->opacity(70); // 0–100
    
                /*
                ---------------------------------
                Place watermark bottom-right
                ---------------------------------
                */
    
                $image->place(
                    $logo,
                    position: 'bottom-right',
                    offset_x: 20,
                    offset_y: 20
                );
            }

            $tmpPath = sys_get_temp_dir() . '/' . uniqid('ai_') . '.png';
            $image->save($tmpPath);
            $uploadedFile = new UploadedFile(
                $tmpPath,
                basename($tmpPath),
                'image/png',
                null,
                true
            );

            $result = RvMedia::handleUpload($uploadedFile, 0, 'products');
            \Log::info('RvMedia upload file path', ['result' => $result]);
            if (isset($result['data'])) {
                return $result['data'];
            }

            return null;
        } catch (\Throwable $e) {
            \Log::error('RvMedia upload failed', [
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }



    protected function prepareProductData(Product $product, array $aiData): array
    {
        $prepared = [];

        $additionalInfo = [];

        $specificationAttributes = [];

        $aiSpecifications = $aiData['technical_specifications'] ?? [];

        [$specificationAttributes, $additionalInfo] = $this->mapAiSpecificationsToBotbleAttributes($aiSpecifications);
        $prepared['specification_attributes'] = $specificationAttributes;

        $categoryIds = [];
        $aiCategories = $aiData['category'] ? [$aiData['category']] : [];

        foreach ($aiCategories as $catName) {
            $category = \Botble\Ecommerce\Models\ProductCategory::query()
                ->where('name', $catName)
                ->where('parent_id', '!=', 0)
                ->first();

            if ($category) {
                $categoryIds[] = $category->id;
            } else {
                $formattedName = ucwords(str_replace(['_', '-'], ' ', $catName));
                $additionalInfo[] = "Category: {$formattedName}";
            }
        }
        $prepared['categories'] = $categoryIds;
        $brandName = $aiData['brand'] ?? null;
        if ($brandName) {
            $brand = \Botble\Ecommerce\Models\Brand::query()
                ->where('name', $brandName)
                ->first();

            if ($brand) {
                $prepared['brand_id'] = $brand->id;
            } else {
                $formattedName = ucwords(str_replace(['_', '-'], ' ', $brandName));
                $additionalInfo[] = "Brand: {$formattedName}";
            }
        }


        $description = $aiData['description'] ?? '';
        if (count($additionalInfo)) {
            $description .= '<p><strong>Additional Info:</strong></p><p>' . implode('<br>', $additionalInfo) . '</p>';
        }

        $prepared['description'] = $description;
        $prepared['content'] = $aiData['content'] ?? null;

        return $prepared;
    }


    protected function mapAiSpecificationsToBotbleAttributes(array $aiSpecifications): array
    {
        $specificationAttributes = [];
        $additionalInfo = [];

        /*
        |--------------------------------------------------------------------------
        | 1. Fetch "Technical Specifications" table
        |--------------------------------------------------------------------------
        */
        $specTable = SpecificationTable::query()
            ->where('name', 'like', '%technical%')
            ->first();

        if (! $specTable) {
            foreach ($aiSpecifications as $name => $value) {
                $formattedName = ucwords(str_replace(['_', '-'], ' ', $name));
                $additionalInfo[] = "{$formattedName}: {$value}";
            }

            return [$specificationAttributes, $additionalInfo];
        }

        /*
        |--------------------------------------------------------------------------
        | 2. Fetch group IDs
        |--------------------------------------------------------------------------
        */
        $groupIds = DB::table('ec_specification_table_group')
            ->where('table_id', $specTable->id)
            ->pluck('group_id')
            ->toArray();

        if (empty($groupIds)) {
            foreach ($aiSpecifications as $name => $value) {
                $formattedName = ucwords(str_replace(['_', '-'], ' ', $name));
                $additionalInfo[] = "{$formattedName}: {$value}";
            }

            return [$specificationAttributes, $additionalInfo];
        }

        /*
        |--------------------------------------------------------------------------
        | 3. Fetch all attributes
        |--------------------------------------------------------------------------
        */
        $attributes = SpecificationAttribute::query()
            ->whereIn('group_id', $groupIds)
            ->get();

        if ($attributes->isEmpty()) {
            foreach ($aiSpecifications as $name => $value) {
                $formattedName = ucwords(str_replace(['_', '-'], ' ', $name));
                $additionalInfo[] = "{$formattedName}: {$value}";
            }

            return [$specificationAttributes, $additionalInfo];
        }

        /*
        |--------------------------------------------------------------------------
        | 4. Match AI specs
        |--------------------------------------------------------------------------
        */
        $matchedAttributeIds = [];

        foreach ($aiSpecifications as $name => $value) {

            $attribute = $attributes->first(function ($attribute) use ($name) {

                $ai = $this->normalizeSpecName($name);
                $db = $this->normalizeSpecName($attribute->name);

                if (str_contains($db, $ai) || str_contains($ai, $db)) {
                    return true;
                }

                similar_text($ai, $db, $percent);

                return $percent >= 70;
            });

            if ($attribute) {
                $specificationAttributes[$attribute->id] = [
                    'value' => $value,
                    'order' => 0,
                ];

                $matchedAttributeIds[] = $attribute->id;
            } else {

                $formattedName = ucwords(str_replace(['_', '-'], ' ', $name));
                $additionalInfo[] = "{$formattedName}: {$value}";
            }
        }

        /*
        |--------------------------------------------------------------------------
        | 5. Mark unmatched attributes as hidden
        |--------------------------------------------------------------------------
        */
        foreach ($attributes as $attribute) {
            if (! in_array($attribute->id, $matchedAttributeIds)) {
                $specificationAttributes[$attribute->id] = [
                    'value'  => null,
                    'hidden' => '1',
                    'order'  => 0,
                ];
            }
        }

        return [$specificationAttributes, $additionalInfo];
    }

    protected function normalizeSpecName(string $value): string
    {
        return strtolower(
            preg_replace('/[^a-z0-9]/', '', $value)
        );
    }

    protected function resolveBrandId(?string $brandName): ?int
    {
        if (!$brandName) {
            return null;
        }

        return \Botble\Ecommerce\Models\Brand::query()
            ->where('name', 'like', '%' . trim($brandName) . '%')
            ->value('id');
    }

    /**
     * Resolve AI category names into child category IDs
     */
    private function resolveCategoryIds(array $aiData): array
    {
        $categoryNames = [];


        if (!empty($aiData['category'])) {
            $categoryNames[] = $aiData['category'];
        }


        if (!empty($aiData['categories']) && is_array($aiData['categories'])) {
            $categoryNames = array_merge($categoryNames, $aiData['categories']);
        }

        $categoryNames = array_unique(array_filter($categoryNames));

        $categoryIds = [];

        foreach ($categoryNames as $name) {
            $category = ProductCategory::query()
                ->where('name', 'like', '%' . $name . '%')
                ->whereNotNull('parent_id')
                ->where('status', 'published')
                ->first();

            if ($category) {
                $categoryIds[] = (string) $category->id;
            }
        }

        return array_values(array_unique($categoryIds));
    }
}
