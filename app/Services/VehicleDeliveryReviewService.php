<?php

namespace App\Services;

use App\Models\Vehicle;
use App\Models\VehicleInvoiceRecipient;
use App\Support\VehicleDocuments;

class VehicleDeliveryReviewService
{
    public function review(Vehicle $vehicle, bool $canViewApprovals): array
    {
        $vehicle->loadMissing(['client', 'general_state', 'active_suspended_sale']);
        $recipient = VehicleInvoiceRecipient::with('client')->where('vehicle_id', $vehicle->id)->first();
        $files = VehicleDocuments::files($vehicle)->filter(fn ($file) => VehicleDocuments::matches($file, 'sale_invoice'))->values();

        return [
            'recipient' => $recipient,
            'invoice_files' => $files,
            'payment_totals' => app(SaleClosureApprovalService::class)->snapshot($vehicle),
            'payment_count' => $vehicle->client_payments()->count(),
            'approval' => $canViewApprovals ? $vehicle->sale_closure_approvals()->with('approved_by')->orderByDesc('id')->first() : null,
            'can_view_approvals' => $canViewApprovals,
            'ownership_checks' => [
                ['label' => 'Documentos prontos', 'at' => $vehicle->ownership_documents_ready_at],
                ['label' => 'Pagamentos concluídos segundo a ficha', 'at' => $vehicle->ownership_payments_completed_at],
                ['label' => 'Autorização Rafael segundo a ficha', 'at' => $vehicle->ownership_rafael_authorized_at],
            ],
        ];
    }
}
