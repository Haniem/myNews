<?php

namespace App\Console\Commands;

use App\Models\City;
use App\Models\Region;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class ImportRussiaLocationsCommand extends Command
{
    protected $signature = 'locations:import-russia';
    protected $description = 'Synchronize Russian regions and populated places from the HH areas directory';

    public function handle(): int
    {
        $response = Http::withHeaders(['HH-User-Agent' => 'CitySpeaks/1.0 (admin@city.local)'])
            ->connectTimeout(5)->timeout(30)->retry(3, 500)->get('https://api.hh.ru/areas/113');
        if ($response->failed()) throw new RuntimeException('HH areas API returned '.$response->status());

        $regionsCount = 0;
        $citiesCount = 0;
        DB::transaction(function () use ($response, &$regionsCount, &$citiesCount) {
            foreach ($response->json('areas', []) as $regionData) {
                $region = $this->upsertRegion($regionData);
                $this->mergeDuplicateRegions($region);
                $regionsCount++;
                $places = $this->leafAreas($regionData['areas'] ?? []);
                if ($places === []) $places = [['id' => $regionData['id'], 'name' => $regionData['name']]];
                foreach ($places as $place) {
                    $this->upsertCity($region, $place);
                    $citiesCount++;
                }
            }
        });

        $this->info("Imported {$regionsCount} regions and {$citiesCount} populated places.");
        return self::SUCCESS;
    }

    private function upsertRegion(array $data): Region
    {
        $region = Region::query()->where('external_id', (string) $data['id'])->first()
            ?? Region::query()->where('name', $data['name'])->first()
            ?? Region::query()->where('slug', $this->slug($data['name'], $data['id']))->first()
            ?? new Region();
        $region->fill(['name' => $data['name'], 'slug' => $this->slug($data['name'], $data['id']), 'external_id' => (string) $data['id']])->save();
        return $region;
    }

    private function mergeDuplicateRegions(Region $target): void
    {
        Region::query()->where('name', $target->name)->whereKeyNot($target->id)->get()->each(function (Region $duplicate) use ($target) {
            foreach ($duplicate->cities as $sourceCity) {
                $targetCity = City::query()->where('region_id', $target->id)->where('name', $sourceCity->name)->first();
                if (! $targetCity) {
                    $sourceCity->update(['region_id' => $target->id]);
                    continue;
                }
                DB::table('publications')->where('city_id', $sourceCity->id)->update(['city_id' => $targetCity->id]);
                DB::table('organizations')->where('city_id', $sourceCity->id)->update(['city_id' => $targetCity->id]);
                DB::table('city_user')->where('city_id', $sourceCity->id)->get()->each(fn ($row) => DB::table('city_user')->insertOrIgnore(['city_id' => $targetCity->id, 'user_id' => $row->user_id]));
                DB::table('city_user')->where('city_id', $sourceCity->id)->delete();
                DB::table('districts')->where('city_id', $sourceCity->id)->update(['city_id' => $targetCity->id]);
                $sourceCity->delete();
            }
            DB::table('region_user')->where('region_id', $duplicate->id)->get()->each(fn ($row) => DB::table('region_user')->insertOrIgnore(['region_id' => $target->id, 'user_id' => $row->user_id]));
            DB::table('region_user')->where('region_id', $duplicate->id)->delete();
            $duplicate->delete();
        });
    }

    private function upsertCity(Region $region, array $data): void
    {
        $city = City::query()->where('external_id', (string) $data['id'])->first()
            ?? City::query()->where('region_id', $region->id)->where('slug', $this->slug($data['name'], $data['id']))->first()
            ?? new City();
        $city->fill(['region_id' => $region->id, 'name' => $data['name'], 'slug' => $this->slug($data['name'], $data['id']), 'external_id' => (string) $data['id']])->save();
    }

    private function leafAreas(array $areas): array
    {
        $leaves = [];
        foreach ($areas as $area) {
            empty($area['areas']) ? $leaves[] = $area : array_push($leaves, ...$this->leafAreas($area['areas']));
        }
        return $leaves;
    }

    private function slug(string $name, string|int $id): string
    {
        return Str::slug($name) ?: 'area-'.$id;
    }
}
