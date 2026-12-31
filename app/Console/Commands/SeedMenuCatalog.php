<?php

namespace App\Console\Commands;

use App\Services\MenuCatalogImportService;
use Illuminate\Console\Command;
use JsonException;

class SeedMenuCatalog extends Command
{
    protected $signature = 'menu:seed {--input= : JSON catalog path produced by the TypeScript parser}';

    protected $description = 'Transactionally upsert a structured menu catalog';

    public function handle(MenuCatalogImportService $importer): int
    {
        $path = $this->option('input');
        if (! is_string($path) || ! is_file($path) || ! is_readable($path)) {
            $this->error('Provide a readable JSON catalog with --input.');

            return self::FAILURE;
        }

        try {
            $catalog = json_decode(
                (string) file_get_contents($path),
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (JsonException $exception) {
            $this->error('The parsed catalog JSON is invalid: '.$exception->getMessage());

            return self::FAILURE;
        }

        if (is_array($catalog) && isset($catalog['items']) && is_array($catalog['items'])) {
            $catalog = $catalog['items'];
        }

        if (! is_array($catalog) || ! array_is_list($catalog)) {
            $this->error('The catalog JSON must be an array of menu item rows.');

            return self::FAILURE;
        }

        $result = $importer->import($catalog);
        $this->info(sprintf(
            'Menu catalog seeded: %d inserted, %d updated; %d/%d active.',
            $result['inserted_count'],
            $result['updated_count'],
            $result['active_count'],
            $result['active_item_cap']
        ));

        return self::SUCCESS;
    }
}
