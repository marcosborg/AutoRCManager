@extends('layouts.admin')
@section('content')
<div class="panel panel-default">
    <div class="panel-heading"><h3>Destinatário da fatura — {{ $vehicle->license ?: $vehicle->foreign_license }}</h3></div>
    <div class="panel-body">
        <p><a href="{{ route('admin.sales.index', ['review' => 'invoice']) }}">← Voltar à conferência de faturação</a></p>
        @can('vehicle_edit')<p><a href="{{ route('admin.vehicles.edit', $vehicle) }}#vehicle-documents">Abrir documentos da viatura</a></p>@endcan
        <p><strong>Comprador da viatura:</strong> {{ $vehicle->client->name ?? 'Por identificar' }}</p>
        <p><strong>Destinatário da fatura:</strong> {{ $recipient?->client?->name ?? 'Por confirmar' }} @if($recipient?->client?->trashed()) (cliente arquivado) @endif</p>
        <p><strong>Faturado na ficha:</strong> {{ $vehicle->is_invoiced ? 'Sim' : 'Não' }}</p>
        <p>Esta escolha identifica a pessoa ou empresa indicada para a fatura. Não altera o comprador, os valores ou os pagamentos, nem emite uma fatura.</p>
        <h4>Fatura de venda identificada</h4>
        @forelse($files as $file)
            <p><a href="{{ $file->getUrl() }}" target="_blank" rel="noopener noreferrer">Abrir {{ $file->file_name }}</a></p>
        @empty
            <p>Sem fatura de venda identificada. Os anexos por identificar ou anulados não contam como fatura.</p>
        @endforelse
        @can('vehicle_edit')
        <hr>
        @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
        <form method="POST" action="{{ route('admin.vehicles.documents.invoice-recipient.store', $vehicle) }}">
            @csrf
            @php
                $choice = old('recipient_choice', $recipient?->client_id ? 'client:'.$recipient->client_id : 'unconfirmed');
            @endphp
            <div class="form-group">
                <label for="invoice-recipient-client">Destinatário da fatura</label>
                <select class="form-control select2" name="recipient_choice" id="invoice-recipient-client">
                    <option value="unconfirmed" {{ $choice === 'unconfirmed' ? 'selected' : '' }}>Por confirmar</option>
                    @if($vehicle->client && !$vehicle->client->trashed())
                        <option value="buyer" {{ $choice === 'buyer' ? 'selected' : '' }}>Usar comprador atual — {{ $vehicle->client->name }}</option>
                    @endif
                    <optgroup label="Escolher nos clientes">
                        @foreach($clients as $client)
                            <option value="client:{{ $client->id }}" {{ $choice === 'client:'.$client->id ? 'selected' : '' }}>{{ $client->name }}</option>
                        @endforeach
                    </optgroup>
                </select>
                @unless($vehicle->client && !$vehicle->client->trashed())
                    <p class="help-block">Esta viatura não tem comprador ativo identificado. Pode escolher diretamente o destinatário nos clientes.</p>
                @endunless
            </div>
            <p class="help-block">Confirmar o comprador guarda o cliente atual. Se o comprador mudar depois, o destinatário mantém-se até ser revisto aqui.</p>
            <button type="submit" class="btn btn-primary">Guardar destinatário</button>
        </form>
        @endcan
        <hr><h4>Histórico do destinatário</h4>
        @forelse(array_reverse($recipient?->history ?? []) as $entry)
            <p><strong>{{ $entry['at'] }} — {{ $entry['user_name'] }}</strong><br>
                {{ $entry['previous_name'] ?? 'Por confirmar' }} → {{ $entry['name'] ?? 'Por confirmar' }}
            </p>
        @empty
            <p>Sem alterações registadas. Os registos antigos não foram preenchidos automaticamente.</p>
        @endforelse
    </div>
</div>
@endsection
