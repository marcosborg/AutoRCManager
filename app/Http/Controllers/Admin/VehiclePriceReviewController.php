<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use App\Support\AmountRange;
use App\Support\WorkshopPrivacy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class VehiclePriceReviewController extends Controller
{
    public static function canView(): bool
    {
        return !WorkshopPrivacy::restricted() && Gate::allows('vehicle_access')
            && Gate::any(['vehicle_edit', 'vehicle_show']);
    }

    public function index(Request $request)
    {
        abort_unless(self::canView(), 403);
        $companies = Vehicle::DESTINATION_COMPANIES + ['unassigned' => 'Sem empresa definida'];
        $filters = $request->validate([
            'license' => ['nullable', 'string', 'max:50'],
            'company' => ['nullable', Rule::in(array_keys($companies))],
        ]);

        $stock = Vehicle::inStock()->select(['id', 'license', 'foreign_license', 'model', 'destination_company'])
            ->selectRaw(AmountRange::decimalExpression('minimum_price').' as minimum_amount')
            ->selectRaw(AmountRange::decimalExpression('pvp').' as advertised_amount')
            ->selectRaw("CASE WHEN minimum_price IS NULL OR TRIM(minimum_price) = '' THEN 1 ELSE 0 END as blank_minimum");
        if ($request->filled('license')) {
            $stock->searchByLicense($filters['license']);
        }
        if ($request->filled('company')) {
            $stock->forDestinationCompany($filters['company']);
        }

        $vehicles = DB::query()->fromSub($stock->toBase(), 'stock')
            ->where('blank_minimum', 1)->orWhere('minimum_amount', 0)
            ->orWhereColumn('advertised_amount', '<', 'minimum_amount')
            ->orderByRaw('CASE WHEN advertised_amount < minimum_amount THEN 0 ELSE 1 END')
            ->orderBy('license')->orderBy('id')->paginate(30)->appends($filters);

        if ($request->is('api/v1/backoffice/*')) {
            return response()->json($vehicles);
        }

        return view('admin.vehicles.price-review', compact('vehicles', 'companies', 'filters'));
    }
}
