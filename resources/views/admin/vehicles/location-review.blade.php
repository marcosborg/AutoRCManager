@extends('layouts.admin')
@section('content')
<div class="content">
    <h1>Conferir nomes dos locais</h1>
    <p>Consulta dos nomes existentes. Nenhum nome é corrigido ou agrupado automaticamente.</p>
    <p>Inclui viaturas não eliminadas, mesmo vendidas. Unidades e consignações consideram apenas os períodos em curso. O campo «Local de armazenamento» indica o local de levantamento, conforme confirmado pela equipa; não representa necessariamente a localização atual da viatura.</p>
    <p>As contagens são de viaturas distintas por nome. A mesma viatura pode aparecer em várias secções; não some estas contagens.</p>
    <p><a class="btn btn-default" href="{{ route('admin.vehicles.locations.review', ['export' => 'csv']) }}">Exportar todos os locais e viaturas</a></p>
    <p class="help-block">O ficheiro mantém separadas as origens da informação. A mesma viatura pode aparecer em locais de secções diferentes; não conte as linhas como viaturas distintas.</p>
    @if($selected)
    <section class="panel panel-default" aria-label="Viaturas associadas">
        <div class="panel-heading"><strong>{{ $sources[$selected['source']] }}: {{ trim($selected['name']) === '' ? 'Sem nome preenchido' : $selected['name'] }}</strong></div>
        <div class="panel-body">
            <p>{{ $selected['count'] }} viatura(s) associada(s). <a href="{{ route('admin.vehicles.locations.review') }}">Fechar lista</a></p>
            <p><a class="btn btn-default" href="{{ route('admin.vehicles.locations.review', ['group' => $selected['id'], 'export' => 'csv']) }}">Exportar apenas este local</a></p>
            <ul>@forelse($selected['vehicles'] as $vehicle)
                <li>
                    @can('vehicle_edit')<a href="{{ route('admin.vehicles.edit', $vehicle['id']) }}">{{ $vehicle['license'] ?: ($vehicle['foreign_license'] ?: 'Sem matrícula') }} — {{ $vehicle['model'] }}</a>
                    @elsecan('vehicle_show')<a href="{{ route('admin.vehicles.show', $vehicle['id']) }}">{{ $vehicle['license'] ?: ($vehicle['foreign_license'] ?: 'Sem matrícula') }} — {{ $vehicle['model'] }}</a>
                    @else {{ $vehicle['license'] ?: ($vehicle['foreign_license'] ?: 'Sem matrícula') }} — {{ $vehicle['model'] }} @endcan
                </li>
            @empty<li>Sem viaturas associadas neste momento.</li>@endforelse</ul>
        </div>
    </section>
    @endif
    @foreach($sources as $source => $label)
    <section class="panel panel-default" aria-label="{{ $label }}">
        <div class="panel-heading"><strong>{{ $label }}</strong></div>
        <div class="table-responsive"><table class="table table-bordered">
            <thead><tr><th>Nome guardado</th><th>Viaturas</th><th>A conferir</th></tr></thead>
            <tbody>@forelse(collect($groups)->where('source', $source) as $group)
                <tr><td style="white-space:pre-wrap">{{ trim($group['name']) === '' ? 'Sem nome preenchido' : $group['name'] }}</td>
                    <td><a href="{{ route('admin.vehicles.locations.review', ['group' => $group['id']]) }}">{{ $group['count'] }} — Ver viaturas</a></td>
                    <td>@if($group['similar']) Possível equivalência — por confirmar: {{ implode(' / ', $group['similar']) }}. Os registos continuam separados. @else — @endif</td></tr>
            @empty<tr><td colspan="3">Sem registos nesta secção.</td></tr>@endforelse</tbody>
        </table></div>
    </section>
    @endforeach
</div>
@endsection
