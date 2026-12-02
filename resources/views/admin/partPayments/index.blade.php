@extends('layouts.admin')
@section('content')
<div class="content">
    @can('part_payment_create')<p><a class="btn btn-success" href="{{ route('admin.part-payments.create') }}">Novo pagamento</a></p>@endcan
    <div class="panel panel-default"><div class="panel-heading">Pagamentos de Peças</div><div class="panel-body">
        <h4>Agenda de pagamentos</h4>
        <p>Consulte os vencimentos sem alterar os pagamentos. «Hoje» usa a data de Portugal; «Próximos 7 dias» começa amanhã.</p>
        <div class="btn-group" role="group" aria-label="Períodos da agenda" style="display:flex;flex-wrap:wrap;margin-bottom:10px;">
            @foreach($agendaLabels as $period => $label)
                <a class="btn {{ $agendaPeriod === $period ? 'btn-primary' : 'btn-default' }}" href="{{ route('admin.part-payments.index', array_merge(request()->except(['page', 'export', 'agenda', 'overdue']), ['agenda' => $period])) }}" @if($agendaPeriod === $period) aria-current="page" @endif>{{ $label }} ({{ $agendaCounts[$period] }})</a>
            @endforeach
        </div>
        <p class="help-block">Os períodos excluem pagos e cancelados. «Todos os pagamentos» mantém todos os estados. As contagens respeitam os filtros abaixo. Os valores são os registados; num pagamento parcial, não representam necessariamente o que falta pagar.</p>
        <form method="GET" class="row" style="margin-bottom:15px;">
            <div class="col-md-3"><label for="amount_min">Valor mínimo (€)</label><input class="form-control" id="amount_min" name="amount_min" inputmode="decimal" value="{{ request('amount_min') }}" placeholder="Sem mínimo"></div>
            <div class="col-md-3"><label for="amount_max">Valor máximo (€)</label><input class="form-control" id="amount_max" name="amount_max" inputmode="decimal" value="{{ request('amount_max') }}" placeholder="Sem máximo"></div>
            <div class="col-md-3"><select class="form-control" name="payment_status"><option value="">Estado</option>@foreach(App\Models\PartPayment::STATUS_SELECT as $key => $label)<option value="{{ $key }}" {{ request('payment_status') === $key ? 'selected' : '' }}>{{ $label }}</option>@endforeach</select></div>
            <div class="col-md-4"><select class="form-control select2" name="suplier_id"><option value="">Fornecedor</option>@foreach($supliers as $id => $label)<option value="{{ $id }}" {{ (string) request('suplier_id') === (string) $id ? 'selected' : '' }}>{{ $label }}</option>@endforeach</select></div>
            <div class="col-md-3"><label for="agenda-period">Período</label><select class="form-control" name="agenda" id="agenda-period">@foreach($agendaLabels as $period => $label)<option value="{{ $period }}" {{ $agendaPeriod === $period ? 'selected' : '' }}>{{ $label }}</option>@endforeach</select></div>
            <div class="col-md-2"><button class="btn btn-default" type="submit">Filtrar</button></div>
            <div class="col-md-12" style="margin-top:10px;"><button class="btn btn-default" type="submit" name="export" value="csv">Exportar todos os resultados (CSV)</button></div>
        </form>
        <table class="table table-bordered table-striped"><thead><tr><th>ID</th><th>Encomenda</th><th>Fornecedor</th><th>Valor registado</th><th>Vencimento</th><th>Estado</th><th></th></tr></thead><tbody>
        @forelse($partPayments as $payment)<tr><td>#{{ $payment->id }}</td><td>#{{ $payment->part_order_id }}</td><td>{{ $payment->suplier->name ?? '-' }}</td><td>{{ $payment->amount === null ? 'Por confirmar' : number_format((float) $payment->amount, 2, ',', '.') }}</td><td>{{ optional($payment->due_date)->format('Y-m-d') ?: '-' }}</td><td>@include('admin.partOrders.partials.badge', ['value' => $payment->payment_status, 'label' => App\Models\PartPayment::STATUS_SELECT[$payment->payment_status] ?? $payment->payment_status])</td><td>@can('part_payment_show')<a class="btn btn-xs btn-primary" href="{{ route('admin.part-payments.show', $payment) }}">{{ trans('global.view') }}</a>@endcan @can('part_payment_edit')<a class="btn btn-xs btn-info" href="{{ route('admin.part-payments.edit', $payment) }}">{{ trans('global.edit') }}</a>@endcan</td></tr>@empty<tr><td colspan="7">Sem pagamentos para este período e filtros.</td></tr>@endforelse
        </tbody></table>{{ $partPayments->links() }}
    </div></div>
</div>
@endsection
