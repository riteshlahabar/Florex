<?php

declare(strict_types=1);

namespace Florex\Delivery\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Loads every Indian PIN code with its district and state into india_pincodes.
 *
 * Source: India Post's All India Pincode Directory (data.gov.in, Government
 * Open Data License - India), reduced to one row per PIN - the district and
 * state most of that PIN's post offices list. The file ships with the module
 * in Database/Data. Safe to re-run: rows are upserted on the PIN.
 */
class IndiaPincodesSeeder extends Seeder
{
    private const CHUNK = 1000;

    public function run(): void
    {
        $path = dirname(__DIR__).'/Data/india_pincodes.csv';
        $file = fopen($path, 'rb');

        if ($file === false) {
            throw new RuntimeException("Cannot read {$path}.");
        }

        fgetcsv($file, escape: ''); // pincode,district,state
        $batch = [];

        while (($row = fgetcsv($file, escape: '')) !== false) {
            if (count($row) !== 3 || ! preg_match('/^[1-9]\d{5}$/', (string) $row[0])) {
                continue;
            }

            $batch[] = ['pincode' => $row[0], 'district' => $row[1], 'state' => $row[2]];

            if (count($batch) === self::CHUNK) {
                $this->write($batch);
                $batch = [];
            }
        }

        fclose($file);
        $this->write($batch);
    }

    /**
     * @param  array<int, array{pincode: string, district: string, state: string}>  $batch
     */
    private function write(array $batch): void
    {
        if ($batch !== []) {
            DB::table('india_pincodes')->upsert($batch, ['pincode'], ['district', 'state']);
        }
    }
}
