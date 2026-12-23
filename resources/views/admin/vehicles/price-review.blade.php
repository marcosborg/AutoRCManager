@extends('layouts.admin')
@section('content')
<div class="content">
    <h1>Conferir preços</h1>
    <p>Viaturas em stock com preço mínimo em branco ou a 0 €, ou com PVP abaixo do mínimo. A comparação usa o PVP registado na ficha.</p>
    <div class="panel panel-default">
        <div class="panel-body">
            @if($errors->any())<div class="alert alert-danger" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
            <form method="get" class="form-inline" action="{{ route('admin.vehicles.prices.review') }}">
                <label for="license">Matrícula</label>
                <input class="form-control" id="license" name="license" maxlength="50" value="{{ $filters['license'] ?? '' }}">
                <label for="company">Empresa de destino</label>
                <select class="form-control" id="company" name="company">
                    <option value="">Todas</option>
                    @foreach($companies as $key => $name)
                        <option value="{{ $key }}" @selected(($filters['company'] ?? '') === $key)>{{ $name }}</option>
                    @endforeach
                </select>
                <label for="amount_min">PVP mínimo (€)</label>
                <input class="form-control" id="amount_min" name="amount_min" inputmode="decimal" value="{{ $filters['amount_min'] ?? '' }}">
                <label for="amount_max">PVP máximo (€)</label>
                <input class="form-control" id="amount_max" name="amount_max" inputmode="decimal" value="{{ $filters['amount_max'] ?? '' }}">
                <button class="btn btn-primary">Filtrar</button>
                <a class="btn btn-default" href="{{ route('admin.vehicles.prices.review') }}">Limpar</a>
            </form>
            <p class="help-block">Os limites incluem o valor indicado. Quando preenche um limite, as viaturas sem PVP definido ficam de fora.</p>
            <p style="margin-top:10px"><a class="btn btn-default" href="{{ route('admin.vehicles.prices.review', array_merge($filters, ['export' => 'csv'])) }}">Exportar todos os resultados</a> O ficheiro inclui todas as viaturas dos filtros atuais, não apenas esta página.</p>
        </div>
        <div class="panel-heading"><strong>Viaturas a conferir ({{ $vehicles->total() }})</strong></div>
        <div class="table-responsive">
            <table class="table table-striped">
                <thead><tr><th>Matrícula</th><th>Modelo</th><th>Empresa de destino</th><th>Preço mínimo</th><th>PVP</th><th>Motivo</th><th>Ficha</th></tr></thead>
                <tbody>
                @forelse($vehicles as $vehicle)
                    @php($missing = $vehicle->blank_minimum || (float) $vehicle->minimum_amount === 0.0)
                    <tr>
                        <td>{{ $vehicle->license ?: ($vehicle->foreign_license ?: 'Sem matrícula') }}</td>
                        <td>{{ $vehicle->model }}</td>
                        <td>{{ $companies[$vehicle->destination_company] ?? $companies['unassigned'] }}</td>
                        <td>{{ $missing ? '—' : number_format($vehicle->minimum_amount, 2, ',', ' ').' €' }}</td>
                        <td>{{ $vehicle->advertised_amount === null ? '—' : number_format($vehicle->advertised_amount, 2, ',', ' ').' €' }}</td>
                        <td>{{ $missing ? 'Mínimo por preencher' : 'PVP abaixo do mínimo' }}</td>
                        <td>
                            @can('vehicle_edit')
                                <a href="{{ route('admin.vehicles.edit', $vehicle->id) }}#vehicle-preparation-sale">Abrir ficha</a>
                            @else
                                <a href="{{ route('admin.vehicles.show', $vehicle->id) }}">Abrir ficha</a>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7">Não há viaturas a conferir com estes filtros.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    {{ $vehicles->links('pagination::bootstrap-4') }}
</div>
@endsection
