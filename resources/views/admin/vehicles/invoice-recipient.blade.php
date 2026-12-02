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
            <div class="form-group">
                <label for="recipient-mode">Indicar destinatário</label>
                <select class="form-control" id="recipient-mode" name="mode">
                    @foreach(['unconfirmed' => 'Por confirmar', 'buyer' => 'Confirmar o comprador atual como destinatário', 'other' => 'Escolher nos clientes'] as $value => $label)
                        <option value="{{ $value }}" {{ old('mode', $recipient?->client_id ? 'other' : 'unconfirmed') === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label for="invoice-recipient-client">Cliente destinatário (ao escolher nos clientes)</label>
                <select class="form-control select2" name="client_id" id="invoice-recipient-client">
                    <option value="">Escolher cliente</option>
                    @foreach($clients as $client)<option value="{{ $client->id }}" {{ (string) old('client_id', $recipient?->client_id) === (string) $client->id ? 'selected' : '' }}>{{ $client->name }}</option>@endforeach
                </select>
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
