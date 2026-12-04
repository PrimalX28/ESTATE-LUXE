<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class MyanmarAdministrativeDivisionSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('data/myanmar-administrative-divisions.json');

        if (! is_file($path)) {
            throw new RuntimeException(
                "Dataset not found at {$path}. Download the official Open Admin Data JSON before seeding."
            );
        }

        $payload = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        $data = $payload['data'] ?? null;

        if (! is_array($data)) {
            throw new RuntimeException('Unexpected dataset structure: expected a top-level data object.');
        }

        $regions = $data['region'] ?? [];
        $districts = $data['district'] ?? [];
        $townships = $data['township'] ?? [];
        $wards = $data['ward'] ?? [];

        $actual = [
            'region' => count($regions),
            'district' => count($districts),
            'township' => count($townships),
            'ward' => count($wards),
        ];

        $expected = ['region' => 15, 'district' => 77, 'township' => 491, 'ward' => 17043];

        if ($actual !== $expected) {
            throw new RuntimeException(
                'Dataset count validation failed. Expected '.json_encode($expected).' but received '.json_encode($actual)
            );
        }

        DB::transaction(function () use ($regions, $districts, $townships, $wards): void {
            $countryId = $this->ensureMyanmarCountry();
            $stateIds = $this->importLevel('state_regions', $regions, 'country_id', $countryId);
            $districtIds = $this->importLevel('districts', $districts, 'state_region_id', null, $stateIds);
            $townshipIds = $this->importLevel('townships', $townships, 'district_id', null, $districtIds);

            $this->importLevel('wards', $wards, 'township_id', null, $townshipIds, false);
        });
    }

    private function ensureMyanmarCountry(): int
    {
        $countryId = DB::table('countries')
            ->where('iso_code', 'MM')
            ->value('id');

        if (! $countryId) {
            $countryId = DB::table('countries')
                ->where('name', 'Myanmar')
                ->value('id');
        }

        $values = [
            'name' => 'Myanmar',
            'iso_code' => 'MM',
            'updated_at' => now(),
        ];

        if ($countryId) {
            DB::table('countries')->where('id', $countryId)->update($values);

            return (int) $countryId;
        }

        return (int) DB::table('countries')->insertGetId($values + [
            'phone_code' => '+95',
            'created_at' => now(),
        ]);
    }

    private function importLevel(
        string $table,
        array $records,
        string $parentColumn,
        ?int $fixedParentId = null,
        array $parentIds = [],
        bool $returnSourceIds = true
    ): array {
        $rows = [];
        $sourceRecords = [];

        foreach ($records as $record) {
            $parentId = $fixedParentId;

            if ($parentId === null) {
                $parentSourceId = $record['parent_id'] ?? null;

                if (! $parentSourceId || ! isset($parentIds[$parentSourceId])) {
                    throw new RuntimeException("Parent not found for {$table} record {$record['id']}.");
                }

                $parentId = $parentIds[$parentSourceId];
            }

            $name = trim((string) ($record['name_en'] ?? ''));
            if ($name === '') {
                $name = trim((string) ($record['name_local'] ?? ''));
            }

            if ($name === '') {
                throw new RuntimeException("Missing name for {$table} record {$record['id']}.");
            }

            $rows[] = [
                $parentColumn => $parentId,
                'name' => $name,
                'created_at' => now(),
                'updated_at' => now(),
            ];
            $sourceRecords[] = [
                'source_id' => (string) $record['id'],
                'parent_id' => $parentId,
                'name' => $name,
            ];
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table($table)->upsert($chunk, [$parentColumn, 'name'], ['updated_at']);
        }

        if (! $returnSourceIds || $sourceRecords === []) {
            return [];
        }

        $storedIds = [];
        $parentIdsToLoad = array_values(array_unique(array_column($sourceRecords, 'parent_id')));

        foreach (DB::table($table)
            ->whereIn($parentColumn, $parentIdsToLoad)
            ->get(['id', $parentColumn, 'name']) as $row) {
            $key = hash('sha256', $row->{$parentColumn}."\0".$row->name);
            $storedIds[$key] = (int) $row->id;
        }

        $sourceIds = [];
        foreach ($sourceRecords as $record) {
            $key = hash('sha256', $record['parent_id']."\0".$record['name']);
            if (! isset($storedIds[$key])) {
                throw new RuntimeException("Failed to resolve imported {$table} record {$record['source_id']}.");
            }

            $sourceIds[$record['source_id']] = $storedIds[$key];
        }

        return $sourceIds;
    }
}
