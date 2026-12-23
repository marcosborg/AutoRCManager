<td colspan="2" style="min-width:240px">
    @if(!empty($part['id']))
        <input type="hidden" name="repair_parts[{{ $index }}][id]" value="{{ $part['id'] }}">
        @php($savedPart = $repair->parts->firstWhere('id', $part['id']))
        <strong>Peça recuperada</strong>
        @can('repair_access')
            @php($origin = $savedPart?->dismantledPart?->vehicle)
            <br>Origem · {{ $origin?->license ?: ($origin?->foreign_license ?: ($origin ? 'Ficha #'.$origin->id : 'Por confirmar')) }}
        @endcan
    @else
        <select class="form-control" data-recovered-part name="repair_parts[{{ $index }}][dismantled_part_id]" aria-label="Peça recuperada e viatura de origem" required>
            <option value="">Escolher peça e origem</option>
            @foreach($availableRecoveredParts as $item)
                <option value="{{ $item->id }}" data-description="{{ $item->description }}" @selected(($part['dismantled_part_id'] ?? null) == $item->id)>
                    #{{ $item->id }} · {{ $item->description }} {{ $item->reference }} — {{ $item->vehicle->license ?: ($item->vehicle->foreign_license ?: 'Ficha #'.$item->vehicle_id) }}
                </option>
            @endforeach
        </select>
    @endif
</td>
<td><input class="form-control" type="date" name="repair_parts[{{ $index }}][part_date]" value="{{ $part['part_date'] ?? '' }}" aria-label="Data de aplicação"></td>
<td><span data-recovered-name>{{ $savedPart->part_name ?? '' }}</span></td>
<td style="min-width:120px">
    <input class="form-control" type="number" step="0.01" min="0" max="9999999999.99" name="repair_parts[{{ $index }}][amount]" value="{{ $part['amount'] ?? '' }}" placeholder="Custo (€)" aria-label="Custo da peça recuperada em euros" required>
</td>
