<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\VehicleLocationReviewService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class VehicleLocationReviewController extends Controller
{
    public function index(Request $request, VehicleLocationReviewService $service)
    {
        abort_unless(Gate::allows('vehicle_access'), 403);
        $request->validate(['group' => ['nullable', 'string', 'regex:/^[a-f0-9]{64}$/']]);
        $canConsign = Gate::allows('vehicle_consignment_access');
        $groups = $service->build($canConsign);
        $selected = $request->filled('group') ? ($groups[$request->string('group')->toString()] ?? null) : null;
        abort_if($request->filled('group') && ! $selected, 404);
        $sources = ['unit' => 'Unidades — localização registada atual', 'storage' => 'Local de armazenamento — texto da ficha'];
        if ($canConsign) {
            $sources += ['consignment_unit' => 'Consignações em curso — unidade cadastrada', 'consignment_manual' => 'Consignações em curso — destino escrito manualmente'];
        }
        if ($request->is('api/v1/backoffice/*')) {
            return response()->json(['sources' => $sources, 'groups' => array_values($groups), 'selected' => $selected]);
        }
        return view('admin.vehicles.location-review', compact('groups', 'sources', 'selected'));
    }
}
