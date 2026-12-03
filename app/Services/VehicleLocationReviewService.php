<?php

namespace App\Services;

use App\Models\OperationalUnit;
use App\Models\Vehicle;
use App\Models\VehicleConsignment;
use App\Models\VehicleLocation;
use Illuminate\Support\Str;

class VehicleLocationReviewService
{
    public function build(bool $includeConsignments): array
    {
        $vehicles = Vehicle::select('id', 'license', 'foreign_license', 'model', 'storage_location')->get()->keyBy('id');
        $groups = [];
        $add = function (string $source, string $key, string $name, $vehicleId = null) use (&$groups, $vehicles): void {
            $id = hash('sha256', $source.'|'.$key);
            $groups[$id] ??= ['id' => $id, 'source' => $source, 'name' => $name, 'vehicles' => [], 'similar' => []];
            if ($vehicleId !== null && isset($vehicles[$vehicleId])) {
                $groups[$id]['vehicles'][$vehicleId] = $vehicles[$vehicleId]->only('id', 'license', 'foreign_license', 'model');
            }
        };
        foreach ($vehicles as $vehicle) {
            $name = (string) $vehicle->storage_location;
            $add('storage', $name, $name, $vehicle->id);
        }
        $units = OperationalUnit::all()->keyBy('id');
        foreach ($units as $unit) {
            $add('unit', (string) $unit->id, $unit->name);
        }
        $at = now();
        foreach (VehicleLocation::whereIn('vehicle_id', $vehicles->keys())->where('starts_at', '<=', $at)
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', $at))->get() as $location) {
            if (isset($units[$location->operational_unit_id])) {
                $unit = $units[$location->operational_unit_id];
                $add('unit', (string) $unit->id, $unit->name, $location->vehicle_id);
            }
        }
        if ($includeConsignments) {
            foreach (VehicleConsignment::with('to_unit')->whereIn('vehicle_id', $vehicles->keys())
                ->where('status', VehicleConsignment::STATUS_ACTIVE)->where('starts_at', '<=', $at)
                ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', $at))->get() as $consignment) {
                $source = $consignment->to_unit ? 'consignment_unit' : 'consignment_manual';
                $key = $consignment->to_unit ? (string) $consignment->to_unit_id : (string) $consignment->to_unit_name;
                $add($source, $key, $consignment->to_destination_label, $consignment->vehicle_id);
            }
        }
        foreach ($groups as $id => &$group) {
            $normalized = $this->comparisonName($group['name']);
            foreach ($groups as $otherId => $other) {
                if ($id !== $otherId && $group['source'] === $other['source'] && $normalized !== ''
                    && $normalized === $this->comparisonName($other['name'])) {
                    $group['similar'][] = $other['name'];
                }
            }
            $group['count'] = count($group['vehicles']);
            $group['vehicles'] = array_values($group['vehicles']);
        }
        unset($group);
        uasort($groups, fn ($a, $b) => strnatcasecmp($a['name'], $b['name']));
        return $groups;
    }

    private function comparisonName(string $name): string
    {
        $name = Str::lower(Str::ascii(trim($name)));
        $name = preg_replace('/\bst\.?\s+/', 'santa ', $name);
        return preg_replace('/\s+/', ' ', $name);
    }
}
