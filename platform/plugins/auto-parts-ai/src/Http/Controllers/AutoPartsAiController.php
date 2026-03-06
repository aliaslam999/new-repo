<?php

namespace Botble\AutoPartsAi\Http\Controllers;

use Botble\Base\Http\Actions\DeleteResourceAction;
use Botble\AutoPartsAi\Http\Requests\AutoPartsAiRequest;
use Botble\AutoPartsAi\Models\AutoPartsAi;
use Botble\Base\Http\Controllers\BaseController;
use Botble\AutoPartsAi\Tables\AutoPartsAiTable;
use Botble\AutoPartsAi\Forms\AutoPartsAiForm;
use Botble\AutoPartsAi\Jobs\EnrichAutoPartWithAIJob;
use GPBMetadata\Google\Api\Log;
use Illuminate\Support\Facades\Log as FacadesLog;
use Botble\Base\Enums\BaseStatusEnum;
use Botble\Ecommerce\Models\Product;
use Botble\Slug\Facades\SlugHelper;
use Illuminate\Support\Facades\Auth;
use Botble\SeoHelper\Facades\MetaBox;
use Botble\Ecommerce\Services\Products\StoreProductService;
use Botble\Ecommerce\Services\Products\StoreProductTagService;
use Illuminate\Http\Request;
use Botble\Ecommerce\Enums\ProductTypeEnum;
use Illuminate\Support\Facades\Http;
use Symfony\Component\DomCrawler\Crawler;


class AutoPartsAiController extends BaseController
{
    public function __construct()
    {
        $this
            ->breadcrumb()
            ->add(trans(trans('plugins/auto parts ai::auto-parts-ai.name')), route('auto-parts-ai.index'));
    }

    public function index(AutoPartsAiTable $table)
    {
        // $this->pageTitle(trans('plugins/auto parts ai::auto-parts-ai.name'));

        // return $table->renderTable();
        return redirect()->route('auto-parts-ai.create');
    }

    public function create()
    {
        $this->pageTitle(trans('plugins/auto parts ai::auto-parts-ai.create'));

        return AutoPartsAiForm::create()->renderForm();
    }

    public function store(AutoPartsAiRequest $request)
    {
        // dd($request->all());
        if ($request->filled('url')) {
            return $this->handleUrlImport($request);
        }
        if ($request->hasFile('csv_file')) {
            return $this->handleCsvImport($request);
        }

        return $this->httpResponse()
            ->setMessage('No valid input provided.');
    }

    public function handleCsvImport(AutoPartsAiRequest $request)
    {
        if ($request->hasFile('csv_file')) {
            $filePath = $request->file('csv_file')->getRealPath();
            $rows = array_map('str_getcsv', file($filePath));
            $header = array_shift($rows);

            foreach ($rows as $row) {

                $name = $row[0] ?? null;
                $brand = $row[1] ?? null;
                $part_number = $row[2] ?? null;

                if (!$name) continue;
                $brandId = null;

                if (!empty($brand)) {
                    $brandId = $this->resolveBrandId($brand);
                }

                $requestData = [
                    'name'        => $name,
                    'price'       => 0,
                    'status'      => BaseStatusEnum::PENDING,
                    'product_type' => ProductTypeEnum::PHYSICAL,
                    'content'     => null,
                    'description' => null,
                    'slug'        => null,
                    'slug_id'     => 0,
                    'is_slug_editable' => 1,
                    'seo_meta' => [
                        'seo_title' => null,
                        'seo_description' => null,
                        'index' => 'index',
                    ],

                    'images' => [],
                    'brand_id' => $brandId,
                    'submitter' => $request->input('submitter'),
                ];
                $request = new Request($requestData);

                $product = new Product();

                $product = app(StoreProductService::class)
                    ->execute($request, $product);

                if (empty($product->sku)) {
                    $product->sku = $product->generateSku();
                }

                $product->status = BaseStatusEnum::PENDING;
                $product->saveQuietly();

                // Dispatch AI enrichment job
                EnrichAutoPartWithAIJob::dispatch($product->id)->delay(now()->addSeconds(5));
            }
        }
        return $this->buildResponse($request, 'CSV uploaded. AI enrichment started.');
    }

    public function handleUrlImport(AutoPartsAiRequest $request)
    {
        $urls = [];

        if ($request->filled('url')) {
            $urls[] = $request->input('url');
        }

        if ($request->filled('extra_urls')) {
            $urls = array_merge($urls, (array) $request->input('extra_urls'));
        }

        // $urls = array_filter(array_unique($urls));

        FacadesLog::warning('Fetched HTML snippet:', [
            'url' => $urls,
            // 'html' => substr($html, 0, 1000)
        ]);

        foreach ($urls as $url) {

            $response = Http::get($url);
            // FacadesLog::warning('111111111111111111:', [
            //     'url' => $urls,
            //     'html' => $response
            // ]);
            if (!$response->ok()) {
                continue;
            }


            $html = $response->body();

            FacadesLog::warning('Fetched HTML snippet:', [
                'url' => $url,
                'html' => substr($html, 0, 1000)
            ]);

            $crawler = new Crawler($html);

            $imageUrl = null;

            if ($crawler->filter('meta[property="og:image"]')->count()) {
                $imageUrl = $crawler->filter('meta[property="og:image"]')->attr('content');
            }

            $tempPath = null;

            if ($imageUrl) {
                $imageResponse = Http::get($imageUrl);

                if ($imageResponse->ok()) {
                    $tempPath = storage_path('app/temp_product_image_' . uniqid() . '.jpg');
                    file_put_contents($tempPath, $imageResponse->body());
                }
            }

            $name = null;

            $jsonLdNode = $crawler->filter('script[type="application/ld+json"]');

            if ($jsonLdNode->count()) {
                foreach ($jsonLdNode as $node) {
                    $json = $node->textContent;
                    $data = json_decode($json, true);

                    if (
                        isset($data['@type']) &&
                        strtolower($data['@type']) === 'product'
                    ) {

                        if (isset($data['name'])) {
                            $name = $data['name'];
                        }

                        break;
                    }
                }
            }

            if (!$name && $crawler->filter('meta[property="og:title"]')->count()) {
                $name = $crawler->filter('meta[property="og:title"]')->attr('content');
            }

            if (!$name && $crawler->filter('title')->count()) {
                $name = $crawler->filter('title')->text(null);
            }

            $brand = null;

            if ($jsonLdNode->count()) {
                foreach ($jsonLdNode as $node) {
                    $json = $node->textContent;
                    $data = json_decode($json, true);

                    if (isset($data['brand']['name'])) {
                        $brand = $data['brand']['name'];
                        break;
                    }
                }
            }

            $part_number = null;

            if ($jsonLdNode->count()) {
                foreach ($jsonLdNode as $node) {
                    $json = $node->textContent;
                    $data = json_decode($json, true);

                    if (isset($data['sku'])) {
                        $part_number = $data['sku'];
                        break;
                    }
                }
            }

            $requestData = [
                'name' => $name,
                'brand' => $brand,
                'part_number' => $part_number,
                'status' => BaseStatusEnum::PENDING,
                'product_type' => ProductTypeEnum::PHYSICAL,
                'content' => null,
                'description' => null,
                'slug' => null,
                'slug_id' => 0,
                'is_slug_editable' => 1,
                'seo_meta' => [
                    'seo_title' => null,
                    'seo_description' => null,
                    'index' => 'index',
                ],
            ];

            $requestObj = new Request($requestData);

            $product = app(StoreProductService::class)
                ->execute($requestObj, new Product());

            if (empty($product->sku)) {
                $product->sku = $product->generateSku();
            }

            $product->status = BaseStatusEnum::PENDING;
            $product->saveQuietly();

            EnrichAutoPartWithAIJob::dispatch($product->id, $tempPath)
                ->delay(now()->addSeconds(5));
        }

        // $url = $request->input('url');

        // // 1️⃣ Fetch product data from the URL
        // $response = Http::get($url);

        // if (!$response->ok()) {
        //     return response()->json([
        //         'message' => 'Failed to fetch product data from the URL'
        //     ], 422);
        // }

        // // $data = $response->json();

        // $html = $response->body(); // raw HTML

        // FacadesLog::warning('Fetched HTML snippet:', ['html' => substr($html, 0, 1000)]);

        // // Initialize Crawler
        // $crawler = new Crawler($html);

        // // 2️⃣ Extract name
        // $name = null;

        // // Try JSON-LD first
        // $jsonLdNode = $crawler->filter('script[type="application/ld+json"]');
        // if ($jsonLdNode->count()) {
        //     foreach ($jsonLdNode as $node) {
        //         $json = $node->textContent;
        //         $data = json_decode($json, true);
        //         if (isset($data['@type']) && strtolower($data['@type']) === 'product') {
        //             if (isset($data['name'])) $name = $data['name'];
        //             break;
        //         }
        //     }
        // }

        // // Fallback to og:title
        // if (!$name && $crawler->filter('meta[property="og:title"]')->count()) {
        //     $name = $crawler->filter('meta[property="og:title"]')->attr('content');
        // }

        // // Fallback to <title>
        // if (!$name && $crawler->filter('title')->count()) {
        //     $name = $crawler->filter('title')->text(null);
        // }

        // // 3️⃣ Extract brand
        // $brand = null;

        // // Try JSON-LD brand
        // if ($jsonLdNode->count()) {
        //     foreach ($jsonLdNode as $node) {
        //         $json = $node->textContent;
        //         $data = json_decode($json, true);
        //         if (isset($data['brand']['name'])) {
        //             $brand = $data['brand']['name'];
        //             break;
        //         }
        //     }
        // }

        // // 4️⃣ Extract part_number
        // $part_number = null;

        // // JSON-LD sku
        // if ($jsonLdNode->count()) {
        //     foreach ($jsonLdNode as $node) {
        //         $json = $node->textContent;
        //         $data = json_decode($json, true);
        //         if (isset($data['sku'])) {
        //             $part_number = $data['sku'];
        //             break;
        //         }
        //     }
        // }

        // // 5️⃣ Fallback: HTML tables
        // $rows = $crawler->filter('table tr');
        // foreach ($rows as $row) {
        //     $th = $row->getElementsByTagName('th')->item(0);
        //     $td = $row->getElementsByTagName('td')->item(0);
        //     if ($th && $td) {
        //         $key = strtolower(trim($th->textContent));
        //         $value = trim($td->textContent);
        //         if (!$brand && $key === 'brand') $brand = $value;
        //         if (!$part_number && in_array($key, ['part number', 'sku'])) $part_number = $value;
        //     }
        // }

        // // 6️⃣ Log extracted data
        // FacadesLog::warning('Extracted data:', [
        //     'name' => $name,
        //     'brand' => $brand,
        //     'part_number' => $part_number,
        // ]);

        // // FacadesLog::warning('URLLLLLLLLLLLLLLLLL: ', ['data' => $crawler ?? null,]);


        // $requestData = [
        //     'name' => $name ?? null,
        //     'brand' => $brand ?? null,
        //     'part_number' => $data['part_number'] ?? null,
        //     // 'price' => $data['price'] ?? 0,
        //     'status' => BaseStatusEnum::PENDING,
        //     'product_type' => ProductTypeEnum::PHYSICAL,
        //     'content' => null,
        //     'description' => null,
        //     'slug' => null,
        //     'slug_id' => 0,
        //     'is_slug_editable' => 1,
        //     'seo_meta' => [
        //         'seo_title' => null,
        //         'seo_description' => null,
        //         'index' => 'index',
        //     ],
        //     'images' => $data['images'] ?? [],
        // ];

        // $requestObj = new Request($requestData);

        // $product = new Product();

        // $product = app(StoreProductService::class)
        //     ->execute($requestObj, $product);

        // if (empty($product->sku)) {
        //     $product->sku = $product->generateSku();
        // }

        // $product->status = BaseStatusEnum::PENDING;
        // $product->saveQuietly();

        // EnrichAutoPartWithAIJob::dispatch($product->id)->delay(now()->addSeconds(5));

        return $this->buildResponse(
            $request,
            'Product created from URL. AI enrichment started.'
        );
    }

    protected function buildResponse(Request $request, string $message)
    {
        if ($request->input('submitter') === 'apply') {
            return $this->httpResponse()
                ->setMessage($message);
        }

        return $this->httpResponse()
            ->setNextUrl(route('products.index'))
            ->setMessage($message);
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

    public function edit(AutoPartsAi $autoPartsAi)
    {
        $this->pageTitle(trans('core/base::forms.edit_item', ['name' => $autoPartsAi->name]));

        return AutoPartsAiForm::createFromModel($autoPartsAi)->renderForm();
    }

    public function update(AutoPartsAi $autoPartsAi, AutoPartsAiRequest $request)
    {
        AutoPartsAiForm::createFromModel($autoPartsAi)
            ->setRequest($request)
            ->save();

        return $this
            ->httpResponse()
            ->setPreviousUrl(route('auto-parts-ai.index'))
            ->setMessage(trans('core/base::notices.update_success_message'));
    }

    public function destroy(AutoPartsAi $autoPartsAi)
    {
        return DeleteResourceAction::make($autoPartsAi);
    }
}
