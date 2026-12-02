<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Vehicle;
use App\Models\VehicleInvoiceRecipient;
use App\Support\VehicleDocuments;
use App\Support\WorkshopPrivacy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class VehicleInvoiceRecipientController extends Controller
{
    private function authorizeAccess(bool $edit = false): void
    {
        abort_if(WorkshopPrivacy::restricted(), 403);
        foreach (['vehicle_access', 'sale_access', 'vehicle_documents_area_access'] as $ability) {
            abort_unless(Gate::allows($ability), 403);
        }
        if ($edit) abort_unless(Gate::allows('vehicle_edit'), 403);
    }

    public function show(Request $request, Vehicle $vehicle)
    {
        $this->authorizeAccess();
        $recipient = VehicleInvoiceRecipient::with('client')->where('vehicle_id', $vehicle->id)->first();
        $clients = Gate::allows('vehicle_edit') ? Client::orderBy('name')->get(['id', 'name']) : collect();
        $files = VehicleDocuments::files($vehicle)->filter(fn ($file) => VehicleDocuments::matches($file, 'sale_invoice'));
        if ($request->is('api/v1/backoffice/*')) {
            return response()->json(['vehicle_id' => $vehicle->id, 'buyer' => $vehicle->client?->only(['id', 'name']),
                'recipient' => $recipient, 'clients' => $clients, 'invoice_files' => $files->map->only(['id', 'file_name'])->values()]);
        }
        return view('admin.vehicles.invoice-recipient', compact('vehicle', 'recipient', 'clients', 'files'));
    }

    public function store(Request $request, Vehicle $vehicle)
    {
        $this->authorizeAccess(true);
        // The form uses one choice so a selected client cannot conflict with buyer mode.
        // Existing API clients may continue sending mode and client_id.
        if ($request->has('recipient_choice')) {
            $choice = $request->validate([
                'recipient_choice' => ['required', 'string', 'regex:/\A(?:unconfirmed|buyer|client:[1-9][0-9]*)\z/'],
            ])['recipient_choice'];
            $request->merge([
                'mode' => str_starts_with($choice, 'client:') ? 'other' : $choice,
                'client_id' => str_starts_with($choice, 'client:') ? substr($choice, 7) : null,
            ]);
        }
        $data = $request->validate([
            'mode' => ['required', Rule::in(['buyer', 'other', 'unconfirmed'])],
            'client_id' => ['exclude_unless:mode,other', 'required', 'integer', Rule::exists('clients', 'id')->whereNull('deleted_at')],
        ]);
        DB::transaction(function () use ($vehicle, $data, $request) {
            $locked = Vehicle::whereKey($vehicle->id)->lockForUpdate()->firstOrFail();
            $id = match ($data['mode']) {
                'buyer' => $locked->client_id,
                'other' => (int) $data['client_id'],
                default => null,
            };
            $client = $id ? Client::find($id) : null;
            if ($data['mode'] !== 'unconfirmed' && !$client) {
                throw ValidationException::withMessages(['client_id' => 'Escolha um cliente ativo ou preencha primeiro o comprador da viatura.']);
            }
            $recipient = VehicleInvoiceRecipient::firstOrNew(['vehicle_id' => $locked->id]);
            if ((int) $recipient->client_id === (int) $id) return;
            $history = $recipient->history ?? [];
            $history[] = ['at' => now()->toDateTimeString(), 'user_id' => $request->user()->id,
                'user_name' => $request->user()->name, 'previous_client_id' => $recipient->client_id,
                'previous_name' => $recipient->client?->name, 'client_id' => $id,
                'name' => $client?->name, 'selection' => $data['mode']];
            $recipient->fill(['client_id' => $id, 'history' => $history])->save();
        });
        if ($request->is('api/v1/backoffice/*')) return response()->json(['saved' => true]);
        return redirect()->route('admin.vehicles.documents.invoice-recipient', $vehicle)->with('message', 'Destinatário da fatura guardado.');
    }
}
