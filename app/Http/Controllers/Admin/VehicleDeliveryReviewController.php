<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use App\Services\VehicleDeliveryReviewService;
use App\Support\RolePreview;
use App\Support\WorkshopPrivacy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class VehicleDeliveryReviewController extends Controller
{
    public function show(Request $request, Vehicle $vehicle, VehicleDeliveryReviewService $service)
    {
        abort_if(WorkshopPrivacy::restricted(), 403);
        foreach (['vehicle_access', 'sale_access', 'vehicle_documents_area_access'] as $ability) {
            abort_unless(Gate::allows($ability), 403);
        }
        $review = $service->review($vehicle, RolePreview::hasAnyEffectiveRole($request->user(), ['Admin', 'Adm', 'Stand Adm']));
        if ($request->is('api/v1/backoffice/*')) {
            return response()->json([
                'vehicle_id' => $vehicle->id,
                'buyer' => $vehicle->client?->only(['id', 'name']),
                'recipient' => $review['recipient']?->client?->only(['id', 'name']),
                'invoice_file_ids' => $review['invoice_files']->pluck('id'),
                'is_invoiced_in_record' => (bool) $vehicle->is_invoiced,
                'checkout_date' => $vehicle->sele_chekout,
                'suspended' => (bool) $vehicle->active_suspended_sale,
                'payment_totals' => $review['payment_totals'],
                'payment_count' => $review['payment_count'],
                'can_view_approvals' => $review['can_view_approvals'],
                'approval' => $review['approval']?->only(['id', 'status', 'closed_at', 'approved_at', 'rejected_at']),
                'ownership_checks' => $review['ownership_checks'],
            ]);
        }
        return view('admin.vehicles.delivery-review', compact('vehicle', 'review'));
    }
}
