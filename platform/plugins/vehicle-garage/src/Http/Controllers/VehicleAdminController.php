<?php

namespace Botble\VehicleGarage\Http\Controllers;

use Botble\Base\Http\Actions\DeleteResourceAction;
use Botble\Base\Http\Controllers\BaseController;
use Botble\Base\Supports\Breadcrumb;
use Botble\VehicleGarage\Forms\VehicleForm;
use Botble\VehicleGarage\Http\Requests\VehicleRequest;
use Botble\VehicleGarage\Models\Vehicle;
use Botble\VehicleGarage\Tables\VehicleTable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\IOFactory;

class VehicleAdminController extends BaseController
{
    protected function breadcrumb(): Breadcrumb
    {
        return parent::breadcrumb()
            ->add('Vehicle Garage', route('vehicle-garage.settings'))
            ->add('Vehicles', route('vehicle-garage.vehicles.index'));
    }

    public function index(VehicleTable $table)
    {
        $this->pageTitle('Vehicle Management');

        return $table->renderTable();
    }

    public function import(Request $request)
    {
        if ($request->isMethod('get')) {
            $this->pageTitle('Import Vehicles');
            
            return view('plugins/vehicle-garage::vehicles.import');
        }
        
        return $this->processImport($request);
    }

    public function create()
    {
        $this->pageTitle('Create Vehicle');

        return VehicleForm::create()->renderForm();
    }

    public function store(VehicleRequest $request)
    {
        $form = VehicleForm::create()->setRequest($request);
        $form->save();

        return $this
            ->httpResponse()
            ->setPreviousRoute('vehicle-garage.vehicles.index')
            ->setNextRoute('vehicle-garage.vehicles.edit', $form->getModel()->getKey())
            ->withCreatedSuccessMessage();
    }

    public function edit(Vehicle $vehicle)
    {
        $this->pageTitle(trans('core/base::forms.edit_item', ['name' => $vehicle->display_name]));

        return VehicleForm::createFromModel($vehicle)->renderForm();
    }

    public function update(Vehicle $vehicle, VehicleRequest $request)
    {
        VehicleForm::createFromModel($vehicle)->setRequest($request)->save();

        return $this
            ->httpResponse()
            ->setPreviousRoute('vehicle-garage.vehicles.index')
            ->withUpdatedSuccessMessage();
    }

    public function destroy(Vehicle $vehicle)
    {
        return DeleteResourceAction::make($vehicle);
    }

    /**
     * Export vehicles to Excel or CSV
     */
    public function export(Request $request)
    {
        $format = strtolower($request->input('format', 'excel')); // excel or csv
        
        if ($format === 'csv') {
            return $this->exportCsv();
        }
        
        return $this->exportExcel();
    }

    /**
     * Export vehicles to Excel
     */
    protected function exportExcel()
    {
        try {
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Vehicles');
            
            // Set headers
            $headers = [
                'A1' => 'ID',
                'B1' => 'Make',
                'C1' => 'Model',
                'D1' => 'Generation',
                'E1' => 'Trim',
                'F1' => 'Engine',
                'G1' => 'Year From',
                'H1' => 'Year To',
                'I1' => 'Body Type',
                'J1' => 'Fuel Type',
                'K1' => 'Notes',
                'L1' => 'Created At',
            ];
            
            foreach ($headers as $cell => $value) {
                $sheet->setCellValue($cell, $value);
            }
            
            // Style header row
            $sheet->getStyle('A1:L1')->getFont()->setBold(true);
            $sheet->getStyle('A1:L1')->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFE0E0E0');
            
            // Get all vehicles
            $vehicles = Vehicle::orderBy('make')
                ->orderBy('model')
                ->orderBy('generation')
                ->orderBy('trim')
                ->get();
            
            // Add data
            $row = 2;
            foreach ($vehicles as $vehicle) {
                $sheet->setCellValue('A' . $row, $vehicle->id);
                $sheet->setCellValue('B' . $row, $vehicle->make ?? '');
                $sheet->setCellValue('C' . $row, $vehicle->model ?? '');
                $sheet->setCellValue('D' . $row, $vehicle->generation ?? '');
                $sheet->setCellValue('E' . $row, $vehicle->trim ?? '');
                $sheet->setCellValue('F' . $row, $vehicle->engine ?? '');
                $sheet->setCellValue('G' . $row, $vehicle->year_from ?? '');
                $sheet->setCellValue('H' . $row, $vehicle->year_to ?? '');
                $sheet->setCellValue('I' . $row, $vehicle->body_type ?? '');
                $sheet->setCellValue('J' . $row, $vehicle->fuel_type ?? '');
                $sheet->setCellValue('K' . $row, $vehicle->notes ?? '');
                $sheet->setCellValue('L' . $row, $vehicle->created_at?->format('Y-m-d H:i:s') ?? '');
                $row++;
            }
            
            // Auto-size columns
            foreach (range('A', 'L') as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }
            
            // Generate filename
            $filename = 'vehicles-export-' . date('Y-m-d-His') . '.xlsx';
            
            // Create writer and return as download
            $writer = new Xlsx($spreadsheet);
            
            return response()->streamDownload(function () use ($writer) {
                $writer->save('php://output');
            }, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Cache-Control' => 'no-cache, no-store, must-revalidate',
                'Pragma' => 'no-cache',
                'Expires' => '0',
            ]);
            
        } catch (\Exception $e) {
            Log::error('[Vehicle Export] Export to Excel failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return redirect()->back()
                ->with('error', 'Export failed: ' . $e->getMessage());
        }
    }

    /**
     * Export vehicles to CSV
     */
    protected function exportCsv()
    {
        try {
            $headers = [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="vehicles-export-' . date('Y-m-d-His') . '.csv"',
            ];
            
            $callback = function () {
                $file = fopen('php://output', 'w');
                
                // BOM for UTF-8 (so Excel can read it correctly)
                fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
                
                // Header
                fputcsv($file, [
                    'ID',
                    'Make',
                    'Model',
                    'Generation',
                    'Trim',
                    'Engine',
                    'Year From',
                    'Year To',
                    'Body Type',
                    'Fuel Type',
                    'Notes',
                    'Created At',
                ]);
                
                // Get all vehicles
                $vehicles = Vehicle::orderBy('make')
                    ->orderBy('model')
                    ->orderBy('generation')
                    ->orderBy('trim')
                    ->get();
                
                // Add data
                foreach ($vehicles as $vehicle) {
                    fputcsv($file, [
                        $vehicle->id,
                        $vehicle->make ?? '',
                        $vehicle->model ?? '',
                        $vehicle->generation ?? '',
                        $vehicle->trim ?? '',
                        $vehicle->engine ?? '',
                        $vehicle->year_from ?? '',
                        $vehicle->year_to ?? '',
                        $vehicle->body_type ?? '',
                        $vehicle->fuel_type ?? '',
                        $vehicle->notes ?? '',
                        $vehicle->created_at?->format('Y-m-d H:i:s') ?? '',
                    ]);
                }
                
                fclose($file);
            };
            
            return response()->stream($callback, 200, $headers);
            
        } catch (\Exception $e) {
            Log::error('[Vehicle Export] Export to CSV failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return redirect()->back()
                ->with('error', 'Export failed: ' . $e->getMessage());
        }
    }

    /**
     * Process import vehicles from CSV
     * Format: make, model, years (comma-separated years)
     */
    protected function processImport(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt|max:10240', // 10MB max
        ]);
        
        try {
            $file = $request->file('file');
            $extension = strtolower($file->getClientOriginalExtension());
            
            if ($extension !== 'csv') {
                return redirect()->back()
                    ->with('error', 'Only CSV files are supported for import.');
            }
            
            // Read CSV file
            $handle = fopen($file->getRealPath(), 'r');
            
            if ($handle === false) {
                return redirect()->back()
                    ->with('error', 'Failed to read CSV file.');
            }
            
            // Skip BOM if present
            $firstLine = fgets($handle);
            if (substr($firstLine, 0, 3) === chr(0xEF).chr(0xBB).chr(0xBF)) {
                rewind($handle);
                fseek($handle, 3);
            } else {
                rewind($handle);
            }
            
            // Read header
            $headers = fgetcsv($handle);
            if (!$headers) {
                fclose($handle);
                return redirect()->back()
                    ->with('error', 'CSV file is empty or invalid.');
            }
            
            // Normalize headers
            $headers = array_map('trim', $headers);
            $headers = array_map('strtolower', $headers);
            
            // Validate required headers
            if (!in_array('make', $headers) || !in_array('model', $headers) || !in_array('years', $headers)) {
                fclose($handle);
                return redirect()->back()
                    ->with('error', 'CSV file must contain "make", "model", and "years" columns.');
            }
            
            // Note: trim is optional in import
            
            $created = 0;
            $updated = 0;
            $skipped = 0;
            $errors = [];
            $rowCount = 0;
            
            DB::beginTransaction();
            
            try {
                // Read data rows
                while (($row = fgetcsv($handle)) !== false) {
                    $rowCount++;
                    
                    if (count($row) < count($headers)) {
                        $skipped++;
                        $errors[] = "Row {$rowCount}: Insufficient columns";
                        continue;
                    }
                    
                    // Map row data to headers
                    $data = [];
                    foreach ($headers as $index => $header) {
                        $data[$header] = isset($row[$index]) ? trim($row[$index]) : null;
                    }
                    
                    $make = $data['make'] ?? null;
                    $model = $data['model'] ?? null;
                    $yearsStr = $data['years'] ?? null;
                    
                    // Validate required fields
                    if (empty($make) || empty($model)) {
                        $skipped++;
                        $errors[] = "Row {$rowCount}: Missing make or model";
                        continue;
                    }
                    
                    // Parse years
                    $years = [];
                    if (!empty($yearsStr)) {
                        // Remove quotes if present and split by comma
                        $yearsStr = trim($yearsStr, '"\'');
                        $yearsArray = explode(',', $yearsStr);
                        
                        foreach ($yearsArray as $year) {
                            $year = trim($year);
                            if (is_numeric($year) && $year > 1900 && $year < 2100) {
                                $years[] = (int) $year;
                            }
                        }
                    }
                    
                    if (empty($years)) {
                        // No years provided, create vehicle without year range
                        $yearFrom = null;
                        $yearTo = null;
                    } else {
                        $yearFrom = min($years);
                        $yearTo = max($years);
                    }
                    
                    try {
                        // Get optional fields from CSV
                        $generation = $data['generation'] ?? null;
                        $trim = $data['trim'] ?? null;
                        $engine = $data['engine'] ?? null;
                        $bodyType = $data['body_type'] ?? null;
                        $fuelType = $data['fuel_type'] ?? null;
                        $notes = $data['notes'] ?? null;
                        
                        // Use updateOrCreate to handle duplicates
                        $vehicle = Vehicle::updateOrCreate(
                            [
                                'make' => $make,
                                'model' => $model,
                                'generation' => $generation ? trim($generation) : null,
                                'trim' => $trim ? trim($trim) : null,
                                'engine' => $engine ? trim($engine) : null,
                            ],
                            [
                                'make' => $make,
                                'model' => $model,
                                'generation' => $generation ? trim($generation) : null,
                                'trim' => $trim ? trim($trim) : null,
                                'engine' => $engine ? trim($engine) : null,
                                'year_from' => $yearFrom,
                                'year_to' => $yearTo,
                                'body_type' => $bodyType ? trim($bodyType) : null,
                                'fuel_type' => $fuelType ? trim($fuelType) : null,
                                'notes' => $notes ? trim($notes) : null,
                            ]
                        );
                        
                        if ($vehicle->wasRecentlyCreated) {
                            $created++;
                        } else {
                            $updated++;
                        }
                        
                    } catch (\Exception $e) {
                        $skipped++;
                        $errors[] = "Row {$rowCount}: {$make} {$model} - " . $e->getMessage();
                        Log::error('[Vehicle Import] Error at row ' . $rowCount, [
                            'error' => $e->getMessage(),
                            'data' => $row,
                        ]);
                    }
                }
                
                fclose($handle);
                
                DB::commit();
                
                $message = sprintf(
                    'Import completed! Created: %d, Updated: %d, Skipped: %d, Total: %d rows.',
                    $created,
                    $updated,
                    $skipped,
                    $rowCount
                );
                
                if (!empty($errors) && $skipped > 0) {
                    $message .= ' Some rows were skipped. Check details below.';
                }
                
                return redirect()->back()
                    ->with('success', $message)
                    ->with('import_stats', [
                        'created' => $created,
                        'updated' => $updated,
                        'skipped' => $skipped,
                        'total' => $rowCount,
                    ])
                    ->with('import_errors', array_slice($errors, 0, 50)); // Limit to first 50 errors
                
            } catch (\Exception $e) {
                DB::rollBack();
                if (is_resource($handle)) {
                    fclose($handle);
                }
                throw $e;
            }
            
        } catch (\Exception $e) {
            Log::error('[Vehicle Import] Import failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return redirect()->back()
                ->with('error', 'Import failed: ' . $e->getMessage());
        }
    }

    /**
     * Download CSV template with example format
     */
    public function downloadTemplate()
    {
        try {
            $headers = [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="vehicle-import-template.csv"',
            ];
            
            $callback = function () {
                $file = fopen('php://output', 'w');
                
                // BOM for UTF-8 (so Excel can read it correctly)
                fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
                
                // Header
                fputcsv($file, ['make', 'model', 'generation', 'trim', 'engine', 'years', 'body_type', 'fuel_type', 'notes']);
                
                // Example rows
                fputcsv($file, ['AUDI', 'A4', '', '', '', '1996,1997,1998,1999,2000,2001,2002,2003,2004,2005,2006,2007,2008,2009,2010,2011,2012,2013,2014,2015,2016,2017,2018,2019,2020,2021,2022,2023,2024,2025,2026', '', '', '']);
                fputcsv($file, ['BMW', 'M3', '', '', '', '1996,1997,1998,1999,2001,2002,2003,2004,2005,2006,2008,2009,2010,2011,2012,2013,2015,2016,2017,2018,2021,2022,2023,2024,2025,2026', '', '', '']);
                fputcsv($file, ['MINI', 'Cooper', '', 'S', '1.6L Turbo', '2013', 'Hatchback', 'Petrol', '']);
                
                fclose($file);
            };
            
            return response()->stream($callback, 200, $headers);
            
        } catch (\Exception $e) {
            Log::error('[Vehicle Import] Template download failed', [
                'error' => $e->getMessage(),
            ]);
            
            return redirect()->back()
                ->with('error', 'Failed to download template: ' . $e->getMessage());
        }
    }
}








