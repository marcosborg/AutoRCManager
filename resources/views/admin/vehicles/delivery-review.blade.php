@extends('layouts.admin')
@section('content')
<div class="panel panel-default">
    <div class="panel-heading"><h3>Conferência antes da entrega — {{ $vehicle->license ?: $vehicle->foreign_license }}</h3></div>
    <div class="panel-body">
        <p>Resumo dos registos existentes para conferência. Esta consulta não autoriza a entrega nem altera estados, pagamentos ou documentos.</p>
        @can('vehicle_edit')<p><a href="{{ route('admin.vehicles.edit', $vehicle) }}#vehicle-preparation-sale">Abrir venda na ficha</a> · <a href="{{ route('admin.vehicles.edit', $vehicle) }}#vehicle-ownership-transfer">Abrir transferência de propriedade</a></p>@endcan
        <h4>Venda e saída</h4>
        <p><strong>Estado na ficha:</strong> {{ $vehicle->general_state?->name ?? 'Por identificar' }}</p>
        <p><strong>Comprador:</strong> {{ $vehicle->client?->name ?? 'Por identificar' }}</p>
        <p><strong>Data de venda:</strong> {{ $vehicle->sale_date ?: 'Por confirmar' }}</p>
        <p><strong>Data de saída:</strong> {{ $vehicle->sele_chekout ?: 'Por confirmar' }}</p>
        <p><strong>Venda suspensa:</strong> {{ $vehicle->active_suspended_sale ? 'Existe uma suspensão ativa — conferir na ficha' : 'Sem suspensão ativa registada' }}</p>
        <h4>Fatura e destinatário</h4>
        <p><strong>Destinatário confirmado:</strong> {{ $review['recipient']?->client?->name ?? 'Por confirmar' }} @if($review['recipient']?->client?->trashed()) (cliente arquivado — rever) @endif</p>
        <p><strong>Faturado segundo a ficha:</strong> {{ $vehicle->is_invoiced ? 'Sim' : 'Não' }}</p>
        @forelse($review['invoice_files'] as $file)
            <p><a href="{{ $file->getUrl() }}" target="_blank" rel="noopener noreferrer">Abrir {{ $file->file_name }}</a></p>
        @empty
            <p>Fatura de venda identificada: por confirmar. Não existe anexo classificado e não anulado.</p>
        @endforelse
        <p>A indicação na ficha e a existência de um anexo são verificações distintas. A regra atual exige fatura identificada para registar a saída.</p>
        <p><a href="{{ route('admin.vehicles.documents.invoice-recipient', $vehicle) }}">Conferir destinatário e fatura</a></p>
        <h4>Valores registados</h4>
        <table class="table table-bordered"><tbody>
            @foreach(['sales_total' => 'Total de venda segundo o cálculo atual', 'client_payments_total' => 'Pagamentos de cliente registados', 'trade_ins_total' => 'Retomas verificadas no cálculo atual', 'outstanding_amount' => 'Diferença segundo o cálculo atual'] as $key => $label)
                <tr><th>{{ $label }}</th><td>{{ number_format($review['payment_totals'][$key], 2, ',', '.') }} €</td></tr>
            @endforeach
        </tbody></table>
        <p>{{ $review['payment_count'] }} registo(s) de pagamento. Estes valores não substituem a confirmação de recebimento nem constituem autorização de entrega, mesmo quando a diferença é zero.</p>
        <h4>Validação do fecho</h4>
        @if(!$review['can_view_approvals'])
            <p>A consulta da validação do fecho está reservada aos perfis autorizados.</p>
        @elseif($review['approval'])
            <p>Último pedido: <strong>{{ \App\Models\SaleClosureApproval::STATUS_SELECT[$review['approval']->status] ?? 'Por confirmar' }}</strong>, criado em {{ $review['approval']->closed_at?->format('d/m/Y H:i') ?? 'data não indicada' }}.</p>
            <p>Esta validação refere-se ao pedido registado nessa data; não é uma nova conferência dos valores atuais.</p>
            <p><a href="{{ route('admin.sale-closure-approvals.index', ['status' => $review['approval']->status]) }}">Abrir lista de validações neste estado</a></p>
        @else
            <p>Sem pedido de validação de fecho registado.</p>
        @endif
        <h4>Confirmações manuais da transferência de propriedade</h4>
        <ul>@foreach($review['ownership_checks'] as $check)
            <li><strong>{{ $check['label'] }}:</strong> {{ $check['at'] ? 'Assinalado na ficha em '.$check['at']->format('d/m/Y H:i') : 'Por confirmar' }}</li>
        @endforeach</ul>
        <p>Estas indicações reproduzem as confirmações preenchidas na ficha. Não são inferidas dos pagamentos, anexos ou validações de fecho.</p>
    </div>
</div>
@endsection
