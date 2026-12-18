<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class YangonLocationSeeder extends Seeder
{
    private array $summary = [];

    public function run(): void
    {
        $path = database_path('data/myanmar-administrative-divisions.json');

        if (! is_file($path)) {
            throw new RuntimeException("Dataset not found at {$path}.");
        }

        $payload = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        $data = $payload['data'] ?? null;

        if (! is_array($data)) {
            throw new RuntimeException('Unexpected dataset structure: expected a top-level data object.');
        }

        $regions = array_values(array_filter(
            $data['region'] ?? [],
            static fn (array $record): bool => ($record['id'] ?? null) === 'MMR013'
        ));

        if (count($regions) !== 1) {
            throw new RuntimeException('Expected exactly one source region with ID MMR013.');
        }

        $regionSourceId = $regions[0]['id'];
        $districts = array_values(array_filter(
            $data['district'] ?? [],
            static fn (array $record): bool => ($record['parent_id'] ?? null) === $regionSourceId
        ));
        $districtSourceIds = array_column($districts, 'id');
        $townships = array_values(array_filter(
            $data['township'] ?? [],
            static fn (array $record): bool => in_array($record['parent_id'] ?? null, $districtSourceIds, true)
        ));
        $townshipSourceIds = array_column($townships, 'id');
        $wards = array_values(array_filter(
            $data['ward'] ?? [],
            static fn (array $record): bool => in_array($record['parent_id'] ?? null, $townshipSourceIds, true)
        ));

        $counts = [
            count($regions),
            count($districts),
            count($townships),
            count($wards),
        ];

        if ($counts !== [1, 4, 49, 1408]) {
            throw new RuntimeException(
                'Unexpected Yangon source counts; expected 1 region, 4 districts, 49 townships, and 1408 wards/village tracts.'
            );
        }

        DB::transaction(function () use ($regions, $districts, $townships, $wards): void {
            $countryId = $this->findMyanmarCountryId();
            $regionIds = $this->importLevel('state_regions', $regions, 'country_id', [], 'region', $countryId);
            $districtIds = $this->importLevel('districts', $districts, 'state_region_id', $regionIds, 'district');
            $townshipIds = $this->importLevel('townships', $townships, 'district_id', $districtIds, 'township');
            $this->importLevel('wards', $wards, 'township_id', $townshipIds, 'ward');
        });

        foreach ($this->summary as $table => $counts) {
            $this->command->info(sprintf(
                '%s: %d inserted, %d skipped, %d duplicate candidates under a different parent.',
                $table,
                $counts['inserted'],
                $counts['skipped'],
                $counts['duplicate_candidates']
            ));
        }
    }

    private function findMyanmarCountryId(): int
    {
        $countryId = DB::table('countries')
            ->where('iso_code', 'MM')
            ->value('id');

        if (! $countryId) {
            $countryId = DB::table('countries')
                ->where('name', 'Myanmar')
                ->value('id');
        }

        if (! $countryId) {
            throw new RuntimeException('Myanmar country record is missing; no country was inserted.');
        }

        return (int) $countryId;
    }

    private function importLevel(
        string $table,
        array $records,
        string $parentColumn,
        array $parentIds,
        string $level,
        ?int $fixedParentId = null
    ): array {
        $parentIdsToLoad = [];

        foreach ($records as $record) {
            $parentSourceId = $record['parent_id'] ?? null;
            $parentId = $fixedParentId ?? ($parentIds[$parentSourceId] ?? null);

            if (! $parentId) {
                throw new RuntimeException("Parent not found for {$table} record {$record['id']}.");
            }

            $parentIdsToLoad[] = (int) $parentId;
        }

        $parentIdsToLoad = array_values(array_unique($parentIdsToLoad));
        $existingRows = $parentIdsToLoad === []
            ? collect()
            : DB::table($table)
                ->whereIn($parentColumn, $parentIdsToLoad)
                ->get(['id', $parentColumn, 'name']);

        $existingByParent = [];
        $existingByName = [];

        foreach ($existingRows as $row) {
            $key = $this->normalizeName($row->name, $level);
            $existingByParent[$row->{$parentColumn}][$key][] = $row;
            $existingByName[$key][] = $row;
        }

        $sourceNamesByParent = [];
        $sourceIds = [];
        $this->summary[$table] = [
            'inserted' => 0,
            'skipped' => 0,
            'duplicate_candidates' => 0,
        ];

        foreach ($records as $record) {
            $sourceId = (string) ($record['id'] ?? '');
            $parentSourceId = $record['parent_id'] ?? null;
            $parentId = $fixedParentId ?? ($parentIds[$parentSourceId] ?? null);

            if ($sourceId === '' || ! $parentId) {
                throw new RuntimeException("Invalid source ID or parent for {$table} record.");
            }

            $names = $this->candidateNames($record, $level, $table, $sourceId);
            $preferredName = $this->preferredName($record, $table, $sourceId);
            $identityName = $this->normalizeName($preferredName, $level);

            if (isset($sourceNamesByParent[$parentId][$identityName]) &&
                $sourceNamesByParent[$parentId][$identityName] !== $sourceId) {
                throw new RuntimeException("Duplicate source name candidate for {$table} under parent {$parentId}.");
            }
            $sourceNamesByParent[$parentId][$identityName] = $sourceId;

            $matches = [];
            foreach ($names as $name) {
                foreach ($existingByParent[$parentId][$name] ?? [] as $row) {
                    $matches[$row->id] = $row;
                }
            }

            if (count($matches) > 1) {
                throw new RuntimeException("Multiple existing matches found for {$table} source record {$sourceId}.");
            }

            if ($matches !== []) {
                $sourceIds[$sourceId] = (int) array_values($matches)[0]->id;
                $this->summary[$table]['skipped']++;

                continue;
            }

            $wrongParentMatches = [];
            foreach ($names as $name) {
                foreach ($existingByName[$name] ?? [] as $row) {
                    if ((int) $row->{$parentColumn} !== (int) $parentId) {
                        $wrongParentMatches[$row->id] = $row;
                    }
                }
            }

            $this->summary[$table]['duplicate_candidates'] += count($wrongParentMatches);

            if (mb_strlen($preferredName, 'UTF-8') > 150) {
                throw new RuntimeException("Name exceeds the 150-character {$table}.name column for source record {$sourceId}.");
            }

            $newId = DB::table($table)->insertGetId([
                $parentColumn => $parentId,
                'name' => $preferredName,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $sourceIds[$sourceId] = (int) $newId;
            $this->summary[$table]['inserted']++;
        }

        return $sourceIds;
    }

    private function candidateNames(array $record, string $level, string $table, string $sourceId): array
    {
        $names = [];

        foreach (['name_en', 'name_local'] as $field) {
            $name = trim((string) ($record[$field] ?? ''));
            if ($name !== '') {
                $names[$this->normalizeName($name, $level)] = true;
            }
        }

        if ($names === []) {
            throw new RuntimeException("Missing name for {$table} source record {$sourceId}.");
        }

        return array_keys($names);
    }

    private function preferredName(array $record, string $table, string $sourceId): string
    {
        foreach (['name_en', 'name_local'] as $field) {
            $name = trim((string) ($record[$field] ?? ''));
            if ($name !== '') {
                return $name;
            }
        }

        throw new RuntimeException("Missing name for {$table} source record {$sourceId}.");
    }

    private function normalizeName(string $name, string $level): string
    {
        $normalized = mb_strtolower($name, 'UTF-8');
        $normalized = preg_replace('/[^\p{L}\p{M}\p{N}]+/u', '', $normalized);

        $suffixes = [
            'region' => ['region', 'state'],
            'district' => ['district'],
            'township' => ['township'],
            'ward' => [],
        ];

        foreach ($suffixes[$level] as $suffix) {
            if (str_ends_with($normalized, $suffix)) {
                return substr($normalized, 0, -strlen($suffix));
            }
        }

        return $normalized;
    }
}
