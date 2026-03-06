<?php

namespace Botble\Ecommerce\Http\Controllers;

use Botble\Base\Http\Responses\BaseHttpResponse;
use Botble\Ecommerce\Enums\ProductTypeEnum;
use Botble\Ecommerce\Enums\StockStatusEnum;
use Botble\Ecommerce\Forms\BulkUploadProductForm;
use Botble\Ecommerce\Http\Requests\BulkUploadProductRequest;
use Botble\Ecommerce\Models\Product;
use Botble\Ecommerce\Models\ProductCategory;
use Botble\Base\Enums\BaseStatusEnum;
use Botble\Media\Facades\RvMedia;
use Botble\Slug\Facades\SlugHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class BulkUploadProductController extends BaseController
{
    public function index()
    {
        $this->pageTitle('Bulk Upload Produk');

        return BulkUploadProductForm::create()->renderForm();
    }

    public function store(BulkUploadProductRequest $request, BaseHttpResponse $response)
    {
        try {
            DB::beginTransaction();

            $file = $request->file('file');
            $importType = $request->input('import_type');
            $notes = $request->input('notes');

            // Baca file Excel menggunakan PhpSpreadsheet
            $extension = strtolower($file->getClientOriginalExtension());
            
            try {
                $spreadsheet = IOFactory::load($file->getRealPath());
                $worksheet = $spreadsheet->getActiveSheet();
                $rows = $worksheet->toArray();
            } catch (\Exception $e) {
                return $response
                    ->setError()
                    ->setMessage('Gagal membaca file Excel: ' . $e->getMessage());
            }

            if (empty($rows) || count($rows) < 2) {
                return $response
                    ->setError()
                    ->setMessage('File kosong atau tidak ada data yang valid. Pastikan file memiliki header dan minimal 1 baris data.');
            }

            // Ambil header dari baris pertama
            $headers = array_shift($rows);
            $headers = array_map('trim', $headers); // Bersihkan spasi di header
            
            // Normalisasi header (lowercase dan replace spasi dengan underscore)
            $normalizedHeaders = [];
            foreach ($headers as $index => $header) {
                $normalizedHeaders[$index] = strtolower(str_replace([' ', '-'], '_', $header));
            }

            $successCount = 0;
            $errorCount = 0;
            $errors = [];

            // Proses setiap baris data
            foreach ($rows as $index => $row) {
                $rowNumber = $index + 2; // +2 karena header di baris 1, dan index mulai dari 0

                // Skip baris kosong
                if (empty(array_filter($row))) {
                    continue;
                }

                try {
                    // Mapping data dari row ke array asosiatif menggunakan header yang dinormalisasi
                    $rowData = [];
                    foreach ($normalizedHeaders as $colIndex => $normalizedHeader) {
                        $rowData[$normalizedHeader] = isset($row[$colIndex]) ? trim($row[$colIndex]) : null;
                    }

                    // Proses import produk
                    $this->processProductData($rowData, $importType);

                    $successCount++;
                } catch (\Exception $e) {
                    $errorCount++;
                    $errors[] = [
                        'row' => $rowNumber,
                        'message' => $e->getMessage(),
                    ];

                    Log::error('Bulk upload error at row ' . $rowNumber, [
                        'error' => $e->getMessage(),
                        'data' => $row,
                        'row_data' => $rowData ?? [],
                    ]);
                }
            }

            DB::commit();

            $message = sprintf(
                'Import selesai! Berhasil: %d baris, Gagal: %d baris.',
                $successCount,
                $errorCount
            );

            if (!empty($errors)) {
                $message .= ' Silakan cek log untuk detail error.';
            }

            return $response
                ->setMessage($message)
                ->setData([
                    'success_count' => $successCount,
                    'error_count' => $errorCount,
                    'errors' => $errors,
                ]);

        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Bulk upload failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return $response
                ->setError()
                ->setMessage('Terjadi kesalahan saat memproses file: ' . $e->getMessage());
        }
    }

    /**
     * Download template file untuk bulk upload produk
     */
    public function downloadTemplate()
    {
        $headers = [
            'Nama',
            'SKU',
            'Part Number',
            'Deskripsi',
            'Harga',
            'Harga Diskon',
            'Stok',
            'Berat',
            'Gambar (URL, pisahkan dengan |)',
            'Kategori',
            'Sub Kategori',
            'Available in Bahrain (Yes/No)',
        ];

        $exampleData = [
            [
                'Produk Contoh 1',
                'SKU-001',
                'PN-001',
                'Deskripsi produk contoh',
                '100000',
                '90000',
                '50',
                '1.5',
                'https://example.com/image1.jpg|https://example.com/image2.jpg',
                'Engine Parts',
                'Air Filter',
                'Yes',
            ],
        ];

        // Buat spreadsheet
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        // Set header
        $sheet->fromArray([$headers], null, 'A1');
        
        // Set contoh data
        $sheet->fromArray($exampleData, null, 'A2');
        
        // Auto size columns
        foreach (range('A', 'L') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Download sebagai Excel
        $filename = 'template_bulk_upload_produk.xlsx';
        $writer = new Xlsx($spreadsheet);
        
        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Proses data produk dari Excel
     */
    protected function processProductData(array $rowData, string $importType): void
    {
        // Mapping kolom Excel ke field Product
        // Support berbagai variasi nama kolom (case insensitive dan dengan/ tanpa underscore)
        $productData = [
            'name' => $this->getValue($rowData, ['nama', 'name', 'product_name', 'product', 'nama_produk', 'produk']),
            'sku' => $this->getValue($rowData, ['sku', 'kode', 'code', 'kode_produk', 'product_code', 'item_code']),
            'part_number' => $this->getValue($rowData, ['part_number', 'part_no', 'part_no', 'partnumber', 'part']),
            'description' => $this->getValue($rowData, ['deskripsi', 'description', 'desc', 'keterangan', 'detail']),
            'price' => $this->parsePrice($this->getValue($rowData, ['harga', 'price', 'harga_jual', 'selling_price', 'harga_normal'])),
            'sale_price' => $this->parsePrice($this->getValue($rowData, ['harga_diskon', 'sale_price', 'harga_promo', 'discount_price', 'harga_sale'])),
            'quantity' => (int) ($this->getValue($rowData, ['stok', 'quantity', 'stock', 'qty', 'jumlah', 'available']) ?: 0),
            'weight' => $this->parseFloat($this->getValue($rowData, ['berat', 'weight', 'bobot', 'kg'])),
            'status' => BaseStatusEnum::PUBLISHED,
            'product_type' => ProductTypeEnum::PHYSICAL,
            'stock_status' => StockStatusEnum::IN_STOCK,
            'with_storehouse_management' => true,
        ];

        // Get category and subcategory
        $categoryName = $this->getValue($rowData, ['kategori', 'category', 'kategori_utama', 'main_category']);
        $subCategoryName = $this->getValue($rowData, ['sub_kategori', 'subcategory', 'sub_category', 'subcategory_name']);

        // Get images
        $imageUrls = $this->getValue($rowData, ['gambar', 'image', 'images', 'gambar_url', 'image_url', 'foto']);
        
        // Get available in Bahrain
        $availableInBahrainStr = $this->getValue($rowData, ['available_in_bahrain', 'bahrain', 'available_bahrain', 'in_bahrain']);
        $availableInBahrain = false;
        
        if ($availableInBahrainStr) {
            $availableInBahrain = in_array(strtolower(trim($availableInBahrainStr)), ['yes', 'y', 'true', '1', 'ya']);
        }

        // Validasi data wajib
        if (empty($productData['name'])) {
            throw new \Exception('Nama produk wajib diisi');
        }

        if (empty($productData['sku'])) {
            // Generate SKU otomatis jika tidak ada
            $productData['sku'] = 'SKU-' . strtoupper(uniqid());
        }

        // Cek apakah produk sudah ada berdasarkan SKU
        $existingProduct = Product::where('sku', $productData['sku'])->first();

        switch ($importType) {
            case 'overwrite':
                // Update atau create
                if ($existingProduct) {
                    $existingProduct->update($productData);
                    $product = $existingProduct;
                } else {
                    $product = Product::create($productData);
                }
                break;

            case 'add_new':
                // Hanya create baru, skip jika sudah ada
                if (!$existingProduct) {
                    $product = Product::create($productData);
                } else {
                    throw new \Exception('Produk dengan SKU ' . $productData['sku'] . ' sudah ada');
                }
                break;

            case 'skip':
                // Skip jika sudah ada
                if (!$existingProduct) {
                    $product = Product::create($productData);
                } else {
                    // Jika sudah ada, skip tanpa error
                    return;
                }
                break;
        }

        // Handle images
        if (!empty($imageUrls)) {
            $imageArray = [];
            $urls = explode('|', $imageUrls);
            
            foreach ($urls as $url) {
                $url = trim($url);
                if (empty($url)) {
                    continue;
                }
                
                try {
                    // Download dan upload image dari URL
                    $uploaded = $this->downloadAndUploadImage($url);
                    if ($uploaded) {
                        $imageArray[] = $uploaded;
                    }
                } catch (\Exception $e) {
                    Log::warning('Failed to download image in bulk upload', [
                        'url' => $url,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
            
            if (!empty($imageArray)) {
                $product->images = json_encode($imageArray);
                $product->image = $imageArray[0] ?? null;
            }
        }

        // Check availability in Bahrain via Febest API if part_number exists
        if (!empty($productData['part_number']) && !$availableInBahrain) {
            try {
                $febestService = app(\Botble\Ecommerce\Services\FebestApiService::class);
                $availability = $febestService->getProductAvailability($productData['part_number']);
                $availableInBahrain = $availability['available_in_bahrain'] ?? false;
            } catch (\Exception $e) {
                Log::warning('Failed to check Febest availability in bulk upload', [
                    'part_number' => $productData['part_number'],
                    'error' => $e->getMessage(),
                ]);
            }
        }
        
        $product->available_in_bahrain = $availableInBahrain;
        $product->save();

        // Handle categories
        if (!empty($categoryName) || !empty($subCategoryName)) {
            $categoryIds = [];
            
            // Handle main category
            if (!empty($categoryName)) {
                $category = ProductCategory::where('slug', Str::slug($categoryName))
                    ->orWhere('name', $categoryName)
                    ->whereNull('parent_id')
                    ->first();
                
                if (!$category) {
                    $category = ProductCategory::create([
                        'name' => $categoryName,
                        'slug' => Str::slug($categoryName),
                        'status' => BaseStatusEnum::PUBLISHED,
                        'parent_id' => null,
                    ]);
                }
                
                if ($category) {
                    $categoryIds[] = $category->id;
                }
            }
            
            // Handle subcategory
            if (!empty($subCategoryName)) {
                $parentId = !empty($category) ? $category->id : null;
                
                $subCategory = ProductCategory::where('slug', Str::slug($subCategoryName))
                    ->orWhere('name', $subCategoryName)
                    ->where('parent_id', $parentId)
                    ->first();
                
                if (!$subCategory) {
                    $subCategory = ProductCategory::create([
                        'name' => $subCategoryName,
                        'slug' => Str::slug($subCategoryName),
                        'status' => BaseStatusEnum::PUBLISHED,
                        'parent_id' => $parentId,
                    ]);
                }
                
                if ($subCategory) {
                    $categoryIds[] = $subCategory->id;
                }
            }
            
            // Sync categories
            if (!empty($categoryIds)) {
                $product->categories()->sync($categoryIds);
            }
        }

        // Generate slug otomatis jika belum ada
        if (isset($product) && empty($product->slug)) {
            SlugHelper::createSlug($product, $product->name);
        }
    }

    /**
     * Download dan upload gambar dari URL
     */
    protected function downloadAndUploadImage(string $url): ?string
    {
        try {
            $result = RvMedia::uploadFromUrl($url, 0, 'products');
            
            if (!$result['error'] && isset($result['data'])) {
                return $result['data']->url;
            }
            
            return null;
        } catch (\Exception $e) {
            Log::error('Image download failed in bulk upload', [
                'url' => $url,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Parse harga dari string ke float
     */
    protected function parsePrice($value): ?float
    {
        if (empty($value)) {
            return null;
        }

        // Hapus karakter non-numeric kecuali titik dan koma
        $value = preg_replace('/[^\d.,]/', '', (string) $value);
        // Ganti koma dengan titik
        $value = str_replace(',', '.', $value);
        
        return (float) $value ?: null;
    }

    /**
     * Parse float dari string
     */
    protected function parseFloat($value): ?float
    {
        if (empty($value)) {
            return null;
        }

        $value = str_replace(',', '.', (string) $value);
        return (float) $value ?: null;
    }

    /**
     * Ambil value dari array dengan berbagai variasi key (case insensitive)
     */
    protected function getValue(array $data, array $possibleKeys): ?string
    {
        foreach ($possibleKeys as $key) {
            // Cek exact match
            if (isset($data[$key]) && !empty($data[$key])) {
                return (string) $data[$key];
            }
            
            // Cek case insensitive
            foreach ($data as $dataKey => $value) {
                if (strtolower($dataKey) === strtolower($key) && !empty($value)) {
                    return (string) $value;
                }
            }
        }
        
        return null;
    }
}

