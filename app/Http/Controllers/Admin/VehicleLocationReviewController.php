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
        $request->validate(['group' => ['nullable', 'string', 'regex:/^[a-f0-9]{64}$/'], 'export' => ['nullable', 'in:csv']]);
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
        if ($request->query('export') === 'csv') {
            return response()->streamDownload(function () use ($groups, $selected, $sources) {
                $out = fopen('php://output', 'w');fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, ['Origem da informação', 'Nome guardado', 'Ficha da viatura', 'Matrícula', 'Matrícula estrangeira', 'Modelo', 'Possível equivalência — por confirmar'], ';', '"', '');
                foreach ($selected ? [$selected] : $groups as $group) {
                    foreach ($group['vehicles'] ?: [null] as $vehicle) {
                        $row = [$sources[$group['source']], $group['name'], $vehicle['id'] ?? '',
                            $vehicle['license'] ?? '', $vehicle['foreign_license'] ?? '', $vehicle['model'] ?? '',
                            implode(' / ', $group['similar'])];
                        $row = array_map(function ($value) {
                            $value = (string) $value;
                            return preg_match('/^[\s\p{Z}\x{FEFF}]*[=+@-]/u', $value) ? "'".$value : $value;
                        }, $row);
                        fputcsv($out, $row, ';', '"', '');
                    }
                }
                fclose($out);
            }, 'conferencia-locais.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }
        return view('admin.vehicles.location-review', compact('groups', 'sources', 'selected'));
    }
}
