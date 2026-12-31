<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Services\MenuCatalogImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Shuchkin\SimpleXLSXGen;
use Symfony\Component\HttpFoundation\Response;

class AdminMenuCatalogController extends Controller
{
    public function import(Request $request, MenuCatalogImportService $importer): JsonResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx', 'max:10240'],
            'dry_run' => ['sometimes', 'boolean'],
        ]);

        $rows = $importer->readFile(
            $validated['file']->getRealPath(),
            $validated['file']->getClientOriginalExtension()
        );

        return response()->json(
            $importer->import($rows, $request->boolean('dry_run'))
        );
    }

    public function export(Request $request): Response
    {
        $format = $request->validate([
            'format' => ['nullable', 'in:csv,xlsx'],
        ])['format'] ?? 'csv';
        $rows = $this->exportRows();

        if ($format === 'xlsx') {
            $contents = (string) SimpleXLSXGen::fromArray($rows);

            return response($contents, 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="msp-menu-catalog.xlsx"',
                'Cache-Control' => 'no-store',
            ]);
        }

        return response()->streamDownload(function () use ($rows): void {
            $stream = fopen('php://output', 'wb');
            if ($stream === false) {
                throw new \RuntimeException('Unable to open the CSV export stream.');
            }

            fwrite($stream, "\xEF\xBB\xBF");
            foreach ($rows as $row) {
                fputcsv($stream, $this->escapeSpreadsheetFormulaCells($row), ',', '"', '');
            }

            fclose($stream);
        }, 'msp-menu-catalog.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store',
        ]);
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    private function exportRows(): array
    {
        $rows = [[
            'category',
            'category_description',
            'name_en',
            'name_bn',
            'description',
            'description_bn',
            'dietary_type',
            'price',
            'gst_applicable',
            'gst_rate',
            'serving_size',
            'serving_capacity',
            'preparation_time',
            'is_active',
            'is_available',
            'is_visible',
            'variants',
            'add_ons',
            'customizations',
        ]];
        $menus = Menu::query()
            ->with(['category', 'itemVariants', 'itemAddons'])
            ->orderBy('category_id')
            ->orderBy('name_en')
            ->get();

        foreach ($menus as $menu) {
            $variants = $menu->itemVariants->map(function ($variant): array {
                $option = [
                    'id' => $variant->code,
                    'name' => $variant->name_en,
                    'name_bn' => $variant->name_bn,
                ];
                $option[$variant->price_type === 'adjustment' ? 'price_adjustment' : 'price'] =
                    (float) $variant->price;

                return $option;
            })->all();

            $addons = $menu->itemAddons->map(fn ($addon): array => [
                'id' => $addon->code,
                'name' => $addon->name_en,
                'name_bn' => $addon->name_bn,
                'price' => (float) $addon->price,
            ])->all();

            $rows[] = [
                $menu->category?->name,
                $menu->category?->description,
                $menu->name_en,
                $menu->name_bn,
                $menu->description,
                $menu->description_bn,
                $menu->dietary_type,
                (float) $menu->price,
                $menu->gst_applicable ? 'true' : 'false',
                (float) $menu->gst_rate,
                $menu->serving_size,
                $menu->serving_capacity,
                $menu->preparation_time,
                $menu->is_active ? 'true' : 'false',
                $menu->is_available ? 'true' : 'false',
                $menu->is_visible ? 'true' : 'false',
                json_encode($variants, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                json_encode($addons, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                json_encode($menu->customizations ?? [], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            ];
        }

        return $rows;
    }

    /**
     * @param  array<int, mixed>  $row
     * @return array<int, mixed>
     */
    private function escapeSpreadsheetFormulaCells(array $row): array
    {
        return array_map(static function (mixed $value): mixed {
            if (is_string($value) && preg_match('/^\s*[=+\-@]/u', $value) === 1) {
                return "'".$value;
            }

            return $value;
        }, $row);
    }
}
