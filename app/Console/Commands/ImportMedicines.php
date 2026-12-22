<?php

namespace App\Console\Commands;

use App\Models\Medicine;
use Illuminate\Console\Command;

/**
 * Loads the shared medicine list from a CSV with the header
 * name,strength,form,generic_name,category,needs_cold_chain,is_common
 * Rows that already exist (same name and strength) are updated, not doubled.
 */
class ImportMedicines extends Command
{
    protected $signature = 'medicines:import {file : Path to the CSV file}';
    protected $description = 'Add or update medicines in the shared list from a CSV file';

    public function handle()
    {
        $path = $this->argument('file');
        if (!is_readable($path)) {
            $this->error("Cannot read {$path}");
            return self::FAILURE;
        }

        $handle = fopen($path, 'r');
        $header = array_map(fn ($h) => strtolower(trim($h)), fgetcsv($handle) ?: []);
        if (!in_array('name', $header, true)) {
            $this->error('The first row must be a header with at least a "name" column.');
            return self::FAILURE;
        }

        $added = $updated = 0;
        while (($line = fgetcsv($handle)) !== false) {
            $row = array_combine($header, array_pad($line, count($header), null));
            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $strength = trim((string) ($row['strength'] ?? '')) ?: null;
            $form = strtolower(trim((string) ($row['form'] ?? '')));

            $values = array_filter([
                'form' => in_array($form, Medicine::FORMS, true) ? $form : null,
                'generic_name' => trim((string) ($row['generic_name'] ?? '')) ?: null,
                'category' => trim((string) ($row['category'] ?? '')) ?: null,
            ], fn ($v) => $v !== null) + [
                'needs_cold_chain' => $this->yes($row['needs_cold_chain'] ?? ''),
                'is_common' => $this->yes($row['is_common'] ?? ''),
            ];

            $medicine = Medicine::whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
                ->where(fn ($w) => $strength ? $w->whereRaw('LOWER(strength) = ?', [mb_strtolower($strength)]) : $w->whereNull('strength'))
                ->first();

            if ($medicine) {
                $medicine->update($values);
                $updated++;
            } else {
                Medicine::create(['name' => $name, 'strength' => $strength] + $values);
                $added++;
            }
        }
        fclose($handle);

        $this->info("Added {$added}, updated {$updated}.");

        return self::SUCCESS;
    }

    private function yes($value): bool
    {
        return in_array(strtolower(trim((string) $value)), ['1', 'yes', 'y', 'true'], true);
    }
}
