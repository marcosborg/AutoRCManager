@php
    $savedDecision = $importProcess?->decision;
    $milestones = ['Decisão' => ['decision_at', 'import_decision_at']];
    if ($savedDecision === \App\Models\VehicleImportProcess::DECISION_LEGALIZE) {
        $milestones += [
            'Documentos enviados para agência' => ['agency_documents_sent_at', 'import_agency_documents_sent_at'],
            'Documentos recebidos' => ['documents_received_at', 'import_documents_received_at'],
            'Nova matrícula recebida' => ['new_license_received_at', 'import_new_license_received_at'],
        ];
    } elseif ($savedDecision === \App\Models\VehicleImportProcess::DECISION_SCRAP) {
        $milestones += ['Abate concluído' => ['scrapped_at', 'import_scrapped_at']];
    }
@endphp
<section class="panel panel-default" aria-label="Resumo da importação" id="import-progress-summary">
    <div class="panel-heading"><strong>Resumo da importação</strong></div>
    <div class="panel-body">
        <p>Dados guardados na ficha. Depois de alterar os campos, guarde para atualizar este resumo.</p>
        <p><strong>Destino:</strong> {{ ['legalize' => 'Legalizar', 'scrap' => 'Abater'][$savedDecision] ?? 'Por confirmar' }}</p>
        <p><strong>Prazo registado:</strong> {{ $importProcess?->deadline_at?->format('d/m/Y') ?? 'Por confirmar' }}. Prazo do acompanhamento existente.</p>
        <div class="table-responsive"><table class="table table-bordered">
            <thead><tr><th>Etapa</th><th>Registo</th><th>Consultar campo</th></tr></thead>
            <tbody>
            @foreach($milestones as $label => [$attribute, $field])
                <tr><td>{{ $label }}</td><td>{{ $importProcess?->{$attribute}?->format('d/m/Y H:i') ?? 'Por confirmar' }}</td><td><a href="#{{ $field }}" onclick="document.getElementById('{{ $field }}').focus(); return false;">Ver campo</a></td></tr>
            @endforeach
            </tbody>
        </table></div>
        @if($importProcess?->new_license_received_at && $importProcess?->new_license)
            <p><strong>Nova matrícula registada:</strong> {{ $importProcess->new_license }}</p>
        @endif
        @can('vehicle_documents_area_access')
            @php($identifiedDav = \App\Support\VehicleDocuments::count($vehicle, 'dav'))
            <p><strong>DAV:</strong> {{ $identifiedDav ? 'Ficheiro identificado: '.$identifiedDav : 'Por confirmar — sem ficheiro identificado' }}.</p>
            <p>A existência do ficheiro não confirma a data de apresentação da DAV nem o pagamento do ISV.</p>
        @endcan
    </div>
</section>
