@extends('layouts.admin')
@section('styles')
<style>
    .floating-save-btn {
        position: fixed;
        right: 24px;
        bottom: 24px;
        z-index: 1100;
        padding: 12px 18px;
        border-radius: 999px;
        box-shadow: 0 6px 18px rgba(0, 0, 0, 0.25);
    }

    @media (max-width: 767px) {
        .floating-save-btn {
            right: 14px;
            bottom: 14px;
            width: calc(100% - 28px);
            border-radius: 8px;
        }
    }

    .floating-save-btn.is-loading {
        opacity: 0.7;
        pointer-events: none;
    }

    #photos-dropzone .dz-preview {
        cursor: grab;
        position: relative;
    }

    #photos-dropzone .dz-preview:active {
        cursor: grabbing;
    }

    #photos-dropzone .dz-preview.is-cover-photo::before {
        content: 'Capa';
        position: absolute;
        top: 6px;
        left: 6px;
        z-index: 10;
        padding: 2px 7px;
        border-radius: 3px;
        background: rgba(0, 0, 0, 0.72);
        color: #fff;
        font-size: 11px;
        font-weight: 600;
        line-height: 1.4;
    }

    #photos-dropzone .sortable-ghost {
        opacity: 0.45;
    }

    .vehicle-summary-panel .panel-heading {
        padding: 0;
    }

    .vehicle-summary-toggle {
        align-items: center;
        color: inherit;
        display: flex;
        justify-content: space-between;
        padding: 10px 15px;
        text-decoration: none;
    }

    .vehicle-summary-toggle:hover,
    .vehicle-summary-toggle:focus {
        color: inherit;
        text-decoration: none;
    }

    .vehicle-summary-toggle .fa-chevron-up {
        transition: transform 0.2s ease;
    }

    .vehicle-summary-toggle.collapsed .fa-chevron-up {
        transform: rotate(180deg);
    }

    .vehicle-area-tabs {
        margin-bottom: 20px;
    }

    .vehicle-area-tabs > li > a {
        font-weight: 600;
    }

    .vehicle-area-tab-content {
        padding-top: 20px;
    }

    @media (max-width: 767px) {
        .vehicle-area-tabs > li {
            float: none;
        }
    }
</style>
@endsection
@section('content')
@can('repair_access')
<p><a class="btn btn-default" href="{{ route('admin.dismantled-parts.index',['vehicle_id'=>$vehicle->id]) }}">Peças desta viatura</a></p>
@endcan
<div class="content">

    <div class="row">
        <div class="col-lg-12">
            <div class="panel panel-default">
                <div class="panel-heading">
                    {{ trans('global.edit') }} {{ trans('cruds.vehicle.title_singular') }}
                </div>
                <div class="panel-body">
                    @unless($vehicle->trashed())
                        <p><a class="btn btn-default" href="{{ route('admin.vehicles.notes.index', $vehicle) }}" target="_blank" rel="noopener"><i class="fa fa-comments" aria-hidden="true"></i> Notas internas <small>(abre noutro separador)</small></a></p>
                    @endunless
                    @if($vehicle->trashed())
                        <div class="alert alert-warning">
                            <strong>Viatura eliminada.</strong> Pode editar os dados sem recuperar a viatura.
                            <a class="btn btn-default btn-xs pull-right" href="{{ route('admin.vehicles.deleted') }}">Voltar às viaturas eliminadas</a>
                        </div>
                    @endif
                    @if(session('failed_vehicle_photos'))
                        <div class="alert alert-warning" role="alert">
                            <strong>A viatura foi criada. Algumas fotografias não ficaram guardadas.</strong>
                            <p>As restantes fotografias mantêm-se. Adicione apenas as seguintes no respetivo grupo e grave a ficha:</p>
                            <ul>
                                @foreach(session('failed_vehicle_photos') as $photo)
                                    <li>{{ $photo['group'] }}: {{ $photo['name'] }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    @include('admin.vehicles.partials.stateLocationSummary')
                    @include('admin.vehicles.partials.lotFinancialStatus')
                    <form id="vehicle-trade-in-create-form" method="POST" action="{{ route('admin.vehicles.trade-ins.store', $vehicle) }}" enctype="multipart/form-data">
                        @csrf
                    </form>
                    <form id="vehicle-send-to-workshop-form" method="POST" action="{{ route('admin.vehicles.send-to-workshop', $vehicle) }}">
                        @csrf
                    </form>
                    <form id="vehicle-suspended-sale-form" method="POST" action="{{ route('admin.vehicles.suspended-sale.store', $vehicle) }}">
                        @csrf
                    </form>
                    <form id="vehicle-suspended-sale-cancel-form" method="POST" action="{{ route('admin.vehicles.suspended-sale.destroy', $vehicle) }}">
                        @csrf
                        @method('DELETE')
                    </form>
                    <form id="vehicle-edit-form" method="POST" action="{{ $vehicle->trashed() ? route('admin.vehicles.deleted.update', $vehicle->id) : route('admin.vehicles.update', $vehicle->id) }}" enctype="multipart/form-data">
                        @method('PUT')
                        @csrf
                        <div class="panel panel-default vehicle-summary-panel">
                            <div class="panel-heading">
                                <a
                                    class="vehicle-summary-toggle"
                                    href="#vehicle-summary"
                                    data-toggle="collapse"
                                    aria-expanded="true"
                                    aria-controls="vehicle-summary"
                                >
                                    <span>Informação geral da viatura</span>
                                    <i class="fa fa-chevron-up" aria-hidden="true"></i>
                                </a>
                            </div>
                            <div id="vehicle-summary" class="panel-collapse collapse in">
                                <div class="panel-body">
                                    <div class="row">
                            <div class="col-md-3">
                                <div class="form-group {{ $errors->has('general_state') ? 'has-error' : '' }}">
                                    <label class="required" for="general_state_id">{{ trans('cruds.vehicle.fields.general_state') }}</label>
                                    <select class="form-control select2" name="general_state_id" id="general_state_id" required>
                                        @foreach($general_states as $id => $entry)
                                        <option value="{{ $id }}" {{ (old('general_state_id') ? old('general_state_id') : $vehicle->general_state->id ?? '') == $id ? 'selected' : '' }}>{{ $entry }}</option>
                                        @endforeach
                                    </select>
                                    @if($errors->has('general_state'))
                                    <span class="help-block" role="alert">{{ $errors->first('general_state') }}</span>
                                    @endif
                                    <span class="help-block">{{ trans('cruds.vehicle.fields.general_state_helper') }}</span>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group {{ $errors->has('license') ? 'has-error' : '' }}">
                                    <label for="license">{{ trans('cruds.vehicle.fields.license') }}</label>
                                    <input class="form-control" type="text" name="license" id="license" value="{{ old('license', $vehicle->license) }}">
                                    @if($errors->has('license'))
                                        <span class="help-block" role="alert">{{ $errors->first('license') }}</span>
                                    @endif
                                    <span class="help-block">{{ trans('cruds.vehicle.fields.license_helper') }}</span>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group {{ $errors->has('foreign_license') ? 'has-error' : '' }}">
                                    <label for="foreign_license">{{ trans('cruds.vehicle.fields.foreign_license') }}</label>
                                    <input class="form-control" type="text" name="foreign_license" id="foreign_license" value="{{ old('foreign_license', $vehicle->foreign_license) }}">
                                    @if($errors->has('foreign_license'))
                                        <span class="help-block" role="alert">{{ $errors->first('foreign_license') }}</span>
                                    @endif
                                <span class="help-block">{{ trans('cruds.vehicle.fields.foreign_license_helper') }}</span>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group {{ $errors->has('brand') ? 'has-error' : '' }}">
                                    <label for="brand_id">{{ trans('cruds.vehicle.fields.brand') }}</label>
                                    <select class="form-control select2" name="brand_id" id="brand_id">
                                        @foreach($brands as $id => $entry)
                                        <option value="{{ $id }}" {{ (old('brand_id') ? old('brand_id') : $vehicle->brand->id ?? '') == $id ? 'selected' : '' }}>{{ $entry }}</option>
                                        @endforeach
                                    </select>
                                    @if($errors->has('brand'))
                                        <span class="help-block" role="alert">{{ $errors->first('brand') }}</span>
                                    @endif
                                    <span class="help-block">{{ trans('cruds.vehicle.fields.brand_helper') }}</span>
                                </div>
                            </div>
                            <div class="col-md-3">
                                @include('admin.vehicles.partials.purchasingCompanyField')
                            </div>
                            <div class="col-md-3">
                                <div class="form-group {{ $errors->has('model') ? 'has-error' : '' }}">
                                    <label for="model">{{ trans('cruds.vehicle.fields.model') }}</label>
                                    <input class="form-control" type="text" name="model" id="model" value="{{ old('model', $vehicle->model) }}">
                                    @if($errors->has('model'))
                                        <span class="help-block" role="alert">{{ $errors->first('model') }}</span>
                                    @endif
                                    <span class="help-block">{{ trans('cruds.vehicle.fields.model_helper') }}</span>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group {{ $errors->has('version') ? 'has-error' : '' }}">
                                    <label for="version">{{ trans('cruds.vehicle.fields.version') }}</label>
                                    <input class="form-control" type="text" name="version" id="version" value="{{ old('version', $vehicle->version) }}">
                                    @if($errors->has('version'))
                                        <span class="help-block" role="alert">{{ $errors->first('version') }}</span>
                                    @endif
                                    <span class="help-block">{{ trans('cruds.vehicle.fields.version_helper') }}</span>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group {{ $errors->has('transmission') ? 'has-error' : '' }}">
                                    <label>{{ trans('cruds.vehicle.fields.transmission') }}</label>
                                    <select class="form-control" name="transmission" id="transmission">
                                        <option value disabled {{ old('transmission', null) === null ? 'selected' : '' }}>{{ trans('global.pleaseSelect') }}</option>
                                        @foreach(App\Models\Vehicle::TRANSMISSION_SELECT as $key => $label)
                                            <option value="{{ $key }}" {{ old('transmission', $vehicle->transmission) === (string) $key ? 'selected' : '' }}>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    @if($errors->has('transmission'))
                                        <span class="help-block" role="alert">{{ $errors->first('transmission') }}</span>
                                    @endif
                                    <span class="help-block">{{ trans('cruds.vehicle.fields.transmission_helper') }}</span>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group {{ $errors->has('engine_displacement') ? 'has-error' : '' }}">
                                    <label for="engine_displacement">{{ trans('cruds.vehicle.fields.engine_displacement') }}</label>
                                    <input class="form-control" type="text" name="engine_displacement" id="engine_displacement" value="{{ old('engine_displacement', $vehicle->engine_displacement) }}">
                                    @if($errors->has('engine_displacement'))
                                        <span class="help-block" role="alert">{{ $errors->first('engine_displacement') }}</span>
                                    @endif
                                    <span class="help-block">{{ trans('cruds.vehicle.fields.engine_displacement_helper') }}</span>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group {{ $errors->has('year') ? 'has-error' : '' }}">
                                    <label for="year">{{ trans('cruds.vehicle.fields.year') }}</label>
                                    <input class="form-control" type="number" name="year" id="year" value="{{ old('year', $vehicle->year) }}" step="1">
                                    @if($errors->has('year'))
                                        <span class="help-block" role="alert">{{ $errors->first('year') }}</span>
                                    @endif
                                    <span class="help-block">{{ trans('cruds.vehicle.fields.year_helper') }}</span>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group {{ $errors->has('month') ? 'has-error' : '' }}">
                                    <label for="month">{{ trans('cruds.vehicle.fields.month') }}</label>
                                    <input class="form-control" type="text" name="month" id="month" value="{{ old('month', $vehicle->month) }}">
                                    @if($errors->has('month'))
                                        <span class="help-block" role="alert">{{ $errors->first('month') }}</span>
                                    @endif
                                    <span class="help-block">{{ trans('cruds.vehicle.fields.month_helper') }}</span>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group {{ $errors->has('license_date') ? 'has-error' : '' }}">
                                    <label for="license_date">{{ trans('cruds.vehicle.fields.license_date') }}</label>
                                    <input class="form-control date" type="text" name="license_date" id="license_date" value="{{ old('license_date', $vehicle->license_date) }}">
                                    @if($errors->has('license_date'))
                                        <span class="help-block" role="alert">{{ $errors->first('license_date') }}</span>
                                    @endif
                                    <span class="help-block">{{ trans('cruds.vehicle.fields.license_date_helper') }}</span>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group {{ $errors->has('color') ? 'has-error' : '' }}">
                                    <label for="color">{{ trans('cruds.vehicle.fields.color') }}</label>
                                    <input class="form-control" type="text" name="color" id="color" value="{{ old('color', $vehicle->color) }}">
                                    @if($errors->has('color'))
                                        <span class="help-block" role="alert">{{ $errors->first('color') }}</span>
                                    @endif
                                    <span class="help-block">{{ trans('cruds.vehicle.fields.color_helper') }}</span>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group {{ $errors->has('fuel') ? 'has-error' : '' }}">
                                    <label for="fuel">{{ trans('cruds.vehicle.fields.fuel') }}</label>
                                    <input class="form-control" type="text" name="fuel" id="fuel" value="{{ old('fuel', $vehicle->fuel) }}">
                                    @if($errors->has('fuel'))
                                        <span class="help-block" role="alert">{{ $errors->first('fuel') }}</span>
                                    @endif
                                    <span class="help-block">{{ trans('cruds.vehicle.fields.fuel_helper') }}</span>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group {{ $errors->has('kilometers') ? 'has-error' : '' }}">
                                    <label for="kilometers">{{ trans('cruds.vehicle.fields.kilometers') }}</label>
                                    <input class="form-control" type="number" name="kilometers" id="kilometers" value="{{ old('kilometers', $vehicle->kilometers) }}" step="1">
                                    @if($errors->has('kilometers'))
                                        <span class="help-block" role="alert">{{ $errors->first('kilometers') }}</span>
                                    @endif
                                    <span class="help-block">{{ trans('cruds.vehicle.fields.kilometers_helper') }}</span>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group {{ $errors->has('inspec_b') ? 'has-error' : '' }}">
                                    <label for="inspec_b">{{ trans('cruds.vehicle.fields.inspec_b') }}</label>
                                    <input class="form-control" type="text" name="inspec_b" id="inspec_b" value="{{ old('inspec_b', $vehicle->inspec_b) }}">
                                    @if($errors->has('inspec_b'))
                                        <span class="help-block" role="alert">{{ $errors->first('inspec_b') }}</span>
                                    @endif
                                    <span class="help-block">{{ trans('cruds.vehicle.fields.inspec_b_helper') }}</span>
                                </div>
                            </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <ul class="nav nav-tabs vehicle-area-tabs" role="tablist">
                            <li role="presentation" class="active">
                                <a href="#vehicle-acquisition" aria-controls="vehicle-acquisition" role="tab" data-toggle="tab">Aquisição da viatura</a>
                            </li>
                            <li role="presentation">
                                <a href="#vehicle-withdrawal" aria-controls="vehicle-withdrawal" role="tab" data-toggle="tab">Levantamento da viatura</a>
                            </li>
                            <li role="presentation">
                                <a href="#vehicle-documents" aria-controls="vehicle-documents" role="tab" data-toggle="tab">Documentos da viatura</a>
                            </li>
                            <li role="presentation">
                                <a href="#vehicle-others" aria-controls="vehicle-others" role="tab" data-toggle="tab">Acessórios</a>
                            </li>
                            <li role="presentation">
                                <a href="#vehicle-preparation-sale" aria-controls="vehicle-preparation-sale" role="tab" data-toggle="tab">Preparação e venda da viatura</a>
                            </li>
                            @if($showImportProcessTab)
                                <li role="presentation">
                                    <a href="#vehicle-import-adjudication" aria-controls="vehicle-import-adjudication" role="tab" data-toggle="tab">Importação / Adjudicação</a>
                                </li>
                            @endif
                            <li role="presentation">
                                <a href="#vehicle-ownership-transfer" aria-controls="vehicle-ownership-transfer" role="tab" data-toggle="tab">Transferência de Propriedade</a>
                            </li>
                        </ul>

                        <div class="tab-content vehicle-area-tab-content">
                            <div role="tabpanel" class="tab-pane active" id="vehicle-acquisition">

                        @if(
                            auth()->user()->can('financial_sensitive_access')
                            || auth()->user()->can('suplier_access')
                            || auth()->user()->can('suplier_show')
                            || auth()->user()->can('suplier_edit')
                        )
                            <h4>Aquisição da viatura</h4>
                            <hr>
                        @endif
                        @if(Gate::allows('vehicle_documents_area_access') && Gate::allows('vehicle_edit') && Gate::allows('aquisition_of_the_vehicle'))
                            <p><a class="btn btn-default" href="{{ route('admin.vehicles.documents.purchase.edit', $vehicle) }}">Preparar impresso de compra de viatura</a></p>
                        @endif
                        <div class="row">
                            @can('financial_sensitive_access')
                            <div class="col-md-4">
                                @if($canManageSupplierPayments)
                                <div class="form-group {{ $errors->has('purchase_price') ? 'has-error' : '' }}">
                                    <label for="purchase_price">{{ trans('cruds.vehicle.fields.purchase_price') }}</label>
                                    <input class="form-control" type="number" name="purchase_price" id="purchase_price" value="{{ old('purchase_price', $vehicle->purchase_price) }}" step="0.01">
                                    @if($errors->has('purchase_price'))
                                        <span class="help-block" role="alert">{{ $errors->first('purchase_price') }}</span>
                                    @endif
                                    <span class="help-block">{{ trans('cruds.vehicle.fields.purchase_price_helper') }}</span>
                                </div>
                                @if($vehicle->purchase_price_histories->count())
                                    <div class="table-responsive" style="margin-bottom: 15px;">
                                        <table class="table table-bordered table-condensed">
                                            <thead>
                                                <tr>
                                                    <th colspan="4">Historico preco de compra</th>
                                                </tr>
                                                <tr>
                                                    <th>Data</th>
                                                    <th>Anterior</th>
                                                    <th>Novo</th>
                                                    <th>Utilizador</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($vehicle->purchase_price_histories->sortByDesc('created_at') as $history)
                                                    <tr>
                                                        <td>{{ optional($history->created_at)->format('Y-m-d H:i') }}</td>
                                                        <td>{{ number_format((float) $history->previous_purchase_price, 2, ',', '.') }} EUR</td>
                                                        <td>{{ number_format((float) $history->new_purchase_price, 2, ',', '.') }} EUR</td>
                                                        <td>{{ $history->changed_by->name ?? '-' }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @endif
                                <div class="form-group {{ $errors->has('purchase_has_vat') ? 'has-error' : '' }}">
                                    <div class="checkbox">
                                        <label for="purchase_has_vat" class="required">
                                            <input type="hidden" name="purchase_has_vat" value="0">
                                            <input type="checkbox" name="purchase_has_vat" id="purchase_has_vat" value="1" {{ old('purchase_has_vat', $vehicle->purchase_has_vat) ? 'checked' : '' }}>
                                            {{ trans('cruds.vehicle.fields.purchase_has_vat') }}
                                        </label>
                                    </div>
                                    @if($errors->has('purchase_has_vat'))
                                        <span class="help-block" role="alert">{{ $errors->first('purchase_has_vat') }}</span>
                                    @endif
                                    <span class="help-block">{{ trans('cruds.vehicle.fields.purchase_has_vat_helper') }}</span>
                                </div>
                                <div class="form-group {{ $errors->has('purchase_vat_value') ? 'has-error' : '' }}">
                                    <label for="purchase_vat_value">{{ trans('cruds.vehicle.fields.purchase_vat_value') }}</label>
                                    <input class="form-control" type="number" name="purchase_vat_value" id="purchase_vat_value" value="{{ old('purchase_vat_value', $vehicle->purchase_vat_value) }}" step="0.01">
                                    @if($errors->has('purchase_vat_value'))
                                        <span class="help-block" role="alert">{{ $errors->first('purchase_vat_value') }}</span>
                                    @endif
                                    <span class="help-block">{{ trans('cruds.vehicle.fields.purchase_vat_value_helper') }}</span>
                                </div>
                                @endif
                                <div class="form-group {{ $errors->has('iuc_price') ? 'has-error' : '' }}">
                                    <label for="iuc_price">{{ trans('cruds.vehicle.fields.iuc_price') }}</label>
                                    <input class="form-control" type="number" name="iuc_price" id="iuc_price" value="{{ old('iuc_price', $vehicle->iuc_price) }}" step="0.01">
                                    @if($errors->has('iuc_price'))
                                        <span class="help-block" role="alert">{{ $errors->first('iuc_price') }}</span>
                                    @endif
                                    <span class="help-block">{{ trans('cruds.vehicle.fields.iuc_price_helper') }}</span>
                                </div>
                                <div class="form-group {{ $errors->has('commission') ? 'has-error' : '' }}">
                                    <label for="commission">{{ trans('cruds.vehicle.fields.commission') }}</label>
                                    <input class="form-control" type="number" name="commission" id="commission" value="{{ old('commission', $vehicle->commission) }}" step="0.01">
                                    @if($errors->has('commission'))
                                        <span class="help-block" role="alert">{{ $errors->first('commission') }}</span>
                                    @endif
                                    <span class="help-block">{{ trans('cruds.vehicle.fields.commission_helper') }}</span>
                                </div>
                                <div class="form-group {{ $errors->has('tow_price') ? 'has-error' : '' }}">
                                    <label for="tow_price">{{ trans('cruds.vehicle.fields.tow_price') }}</label>
                                    <input class="form-control" type="number" name="tow_price" id="tow_price" value="{{ old('tow_price', $vehicle->tow_price) }}" step="0.01">
                                    @if($errors->has('tow_price'))
                                        <span class="help-block" role="alert">{{ $errors->first('tow_price') }}</span>
                                    @endif
                                    <span class="help-block">{{ trans('cruds.vehicle.fields.tow_price_helper') }}</span>
                                </div>
                                <div class="form-group {{ $errors->has('acquisition_notes') ? 'has-error' : '' }}">
                                    <label for="acquisition_notes">Notas da aquisicao</label>
                                    <textarea class="form-control" name="acquisition_notes" id="acquisition_notes">{{ old('acquisition_notes', $vehicle->acquisition_notes) }}</textarea>
                                    @if($errors->has('acquisition_notes'))
                                        <span class="help-block" role="alert">{{ $errors->first('acquisition_notes') }}</span>
                                    @endif
                                    <span class="help-block">Notas internas da aquisicao.</span>
                                </div>
                                <div class="panel panel-default" id="acquisition-expenses-panel">
                                    <div class="panel-body" style="padding: 10px;">
                                        <strong>Total despesas aquisicao:</strong>
                                        <span id="acquisition-expenses-total" data-base-total="{{ (float) ($acquisitionExpensesTotal ?? 0) }}">
                                            {{ number_format((float) ($acquisitionExpensesTotal ?? 0), 2, ',', '.') }}
                                        </span>
                                        EUR
                                        <div class="text-muted" style="margin-top: 6px;">
                                            Inclui compra, IVA da compra, IUC, comissoes, reboque e despesas livres registadas.
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group {{ $errors->has('suplier') ? 'has-error' : '' }}">
                                    <label for="suplier_id">{{ trans('cruds.vehicle.fields.suplier') }}</label>
                                    <select class="form-control select2" name="suplier_id" id="suplier_id">
                                        @foreach($supliers as $id => $entry)
                                        <option value="{{ $id }}" {{ (old('suplier_id') ? old('suplier_id') : $vehicle->suplier->id ?? '') == $id ? 'selected' : '' }}>{{ $entry }}</option>
                                        @endforeach
                                    </select>
                                    @if($errors->has('suplier'))
                                        <span class="help-block" role="alert">{{ $errors->first('suplier') }}</span>
                                    @endif
                                    <span class="help-block">{{ trans('cruds.vehicle.fields.suplier_helper') }}</span>
                                </div>
                                <div class="form-group {{ $errors->has('payment_status') ? 'has-error' : '' }}">
                                    <label for="payment_status_id">{{ trans('cruds.vehicle.fields.payment_status') }}</label>
                                    <select class="form-control select2" name="payment_status_id" id="payment_status_id">
                                        @foreach($payment_statuses as $id => $entry)
                                        <option value="{{ $id }}" {{ (old('payment_status_id') ? old('payment_status_id') : $vehicle->payment_status->id ?? '') == $id ? 'selected' : '' }}>{{ $entry }}</option>
                                        @endforeach
                                    </select>
                                    @if($errors->has('payment_status'))
                                        <span class="help-block" role="alert">{{ $errors->first('payment_status') }}</span>
                                    @endif
                                    <span class="help-block">{{ trans('cruds.vehicle.fields.payment_status_helper') }}</span>
                                </div>
                                <div class="form-group {{ $errors->has('payment_date') ? 'has-error' : '' }}">
                                    <label for="payment_date">{{ trans('cruds.vehicle.fields.payment_date') }}</label>
                                    <input class="form-control date" type="text" name="payment_date" id="payment_date" value="{{ old('payment_date', $vehicle->payment_date) }}">
                                    @if($errors->has('payment_date'))
                                        <span class="help-block" role="alert">{{ $errors->first('payment_date') }}</span>
                                    @endif
                                    <span class="help-block">{{ trans('cruds.vehicle.fields.payment_date_helper') }}</span>
                                </div>
                                @if($canManageSupplierPayments)
                                <div class="form-group {{ $errors->has('supplier_payment_date') ? 'has-error' : '' }}">
                                    <label for="supplier_payment_date">Data pagamento fornecedor</label>
                                    <input class="form-control date" type="text" name="supplier_payment_date" id="supplier_payment_date" value="{{ old('supplier_payment_date') }}">
                                    @if($errors->has('supplier_payment_date'))
                                        <span class="help-block" role="alert">{{ $errors->first('supplier_payment_date') }}</span>
                                    @endif
                                </div>
                                <div class="form-group {{ $errors->has('supplier_payment_amount') ? 'has-error' : '' }}">
                                    <label for="supplier_payment_amount">Valor pagamento fornecedor</label>
                                    <input class="form-control" type="number" name="supplier_payment_amount" id="supplier_payment_amount" value="{{ old('supplier_payment_amount') }}" step="0.01" min="0.01">
                                    @if($errors->has('supplier_payment_amount'))
                                        <span class="help-block" role="alert">{{ $errors->first('supplier_payment_amount') }}</span>
                                    @endif
                                </div>
                                <div class="form-group {{ $errors->has('supplier_payment_method_id') ? 'has-error' : '' }}">
                                    <label for="supplier_payment_method_id">Meio de pagamento fornecedor</label>
                                    <select class="form-control select2" name="supplier_payment_method_id" id="supplier_payment_method_id">
                                        @foreach($payment_methods as $id => $entry)
                                            <option value="{{ $id }}" {{ old('supplier_payment_method_id') == $id ? 'selected' : '' }}>{{ $entry }}</option>
                                        @endforeach
                                    </select>
                                    @if($errors->has('supplier_payment_method_id'))
                                        <span class="help-block" role="alert">{{ $errors->first('supplier_payment_method_id') }}</span>
                                    @endif
                                </div>
                                <div class="form-group {{ $errors->has('supplier_payment_proof') ? 'has-error' : '' }}">
                                    <label for="supplier_payment_proof">Comprovativo pagamento fornecedor</label>
                                    <input class="form-control" type="file" name="supplier_payment_proof" id="supplier_payment_proof">
                                    @if($errors->has('supplier_payment_proof'))
                                        <span class="help-block" role="alert">{{ $errors->first('supplier_payment_proof') }}</span>
                                    @endif
                                </div>
                                <div class="panel panel-default" id="supplier-payments-panel">
                                    <div class="panel-heading">Pagamentos ao fornecedor</div>
                                    <div class="panel-body" style="padding: 10px;">
                                        <div style="margin-bottom: 8px;">
                                            <strong>Compra:</strong> {{ number_format((float) ($vehicle->purchase_price ?? 0), 2, ',', '.') }} EUR
                                            <br>
                                            <strong>Total pago:</strong>
                                            <span id="supplier-payments-total" data-base-total="{{ (float) ($supplierPaymentsTotal ?? 0) }}">
                                                {{ number_format((float) ($supplierPaymentsTotal ?? 0), 2, ',', '.') }}
                                            </span>
                                            EUR
                                            <br>
                                            <strong>Em divida:</strong> {{ number_format((float) ($supplierPaymentsOutstanding ?? 0), 2, ',', '.') }} EUR
                                        </div>
                                        <div class="table-responsive">
                                            <table class="table table-bordered table-striped table-condensed">
                                                <thead>
                                                    <tr>
                                                        <th>Data</th>
                                                        <th>Valor</th>
                                                        <th>Meio</th>
                                                        <th>Comprovativo</th>
                                                        <th>Ações</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @forelse(($supplierPayments ?? collect()) as $supplierPayment)
                                                        <tr>
                                                            <td>{{ $supplierPayment->paid_at }}</td>
                                                            <td>{{ number_format((float) $supplierPayment->amount, 2, ',', '.') }} EUR</td>
                                                            <td>{{ $supplierPayment->payment_method->name ?? '-' }}</td>
                                                            <td>
                                                                @php
                                                                    $supplierProof = $supplierPayment->proof_file->first();
                                                                @endphp
                                                                @if($supplierProof)
                                                                    <a href="{{ $supplierProof->getUrl() }}" target="_blank" rel="noopener">Abrir</a>
                                                                @else
                                                                    -
                                                                @endif
                                                            </td>
                                                            <td>
                                                                <button
                                                                    type="button"
                                                                    class="btn btn-xs btn-danger js-delete-payment"
                                                                    data-delete-url="{{ route('admin.vehicles.supplier-payments.destroy', [$vehicle->id, $supplierPayment->id]) }}"
                                                                >
                                                                    Eliminar
                                                                </button>
                                                            </td>
                                                        </tr>
                                                    @empty
                                                        <tr>
                                                            <td colspan="5">Sem pagamentos registados.</td>
                                                        </tr>
                                                    @endforelse
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                                @endif
                            </div>
                            <div class="col-md-4">
                                <div class="form-group {{ $errors->has('inicial') ? 'has-error' : '' }}">
                                    <label for="inicial">{{ trans('cruds.vehicle.fields.inicial') }}</label>
                                    <div class="needsclick dropzone" id="inicial-dropzone">
                                    </div>
                                    <span class="help-block">Se um envio falhar, use “Tentar novamente” nessa foto. No fim, grave a ficha.</span>
                                    @if($errors->has('inicial'))
                                        <span class="help-block" role="alert">{{ $errors->first('inicial') }}</span>
                                    @endif
                                    <span class="help-block">{{ trans('cruds.vehicle.fields.inicial_helper') }}</span>
                                </div>
                                <div class="form-group {{ $errors->has('generic_payment_expense_label') ? 'has-error' : '' }}">
                                    <label for="generic_payment_expense_label">Despesa (livre)</label>
                                    <input class="form-control" type="text" name="generic_payment_expense_label" id="generic_payment_expense_label" value="{{ old('generic_payment_expense_label') }}">
                                    @if($errors->has('generic_payment_expense_label'))
                                        <span class="help-block" role="alert">{{ $errors->first('generic_payment_expense_label') }}</span>
                                    @endif
                                </div>
                                <div class="form-group {{ $errors->has('generic_payment_date') ? 'has-error' : '' }}">
                                    <label for="generic_payment_date">Data pagamento</label>
                                    <input class="form-control date" type="text" name="generic_payment_date" id="generic_payment_date" value="{{ old('generic_payment_date') }}">
                                    @if($errors->has('generic_payment_date'))
                                        <span class="help-block" role="alert">{{ $errors->first('generic_payment_date') }}</span>
                                    @endif
                                </div>
                                <div class="form-group {{ $errors->has('generic_payment_amount') ? 'has-error' : '' }}">
                                    <label for="generic_payment_amount">Valor despesa</label>
                                    <input class="form-control" type="number" name="generic_payment_amount" id="generic_payment_amount" value="{{ old('generic_payment_amount') }}" step="0.01" min="0.01">
                                    @if($errors->has('generic_payment_amount'))
                                        <span class="help-block" role="alert">{{ $errors->first('generic_payment_amount') }}</span>
                                    @endif
                                </div>
                                <div class="form-group {{ $errors->has('generic_payment_method_id') ? 'has-error' : '' }}">
                                    <label for="generic_payment_method_id">Meio de pagamento</label>
                                    <select class="form-control select2" name="generic_payment_method_id" id="generic_payment_method_id">
                                        @foreach($payment_methods as $id => $entry)
                                            <option value="{{ $id }}" {{ old('generic_payment_method_id') == $id ? 'selected' : '' }}>{{ $entry }}</option>
                                        @endforeach
                                    </select>
                                    @if($errors->has('generic_payment_method_id'))
                                        <span class="help-block" role="alert">{{ $errors->first('generic_payment_method_id') }}</span>
                                    @endif
                                </div>
                                <div class="form-group {{ $errors->has('generic_payment_proof') ? 'has-error' : '' }}">
                                    <label for="generic_payment_proof">Comprovativo pagamento</label>
                                    <input class="form-control" type="file" name="generic_payment_proof" id="generic_payment_proof">
                                    @if($errors->has('generic_payment_proof'))
                                        <span class="help-block" role="alert">{{ $errors->first('generic_payment_proof') }}</span>
                                    @endif
                                </div>
                                <div class="panel panel-default" id="generic-payments-panel">
                                    <div class="panel-heading">Pagamentos genericos da viatura</div>
                                    <div class="panel-body" style="padding: 10px;">
                                        <div style="margin-bottom: 8px;">
                                            <strong>Total acumulado:</strong>
                                            <span id="generic-payments-total" data-base-total="{{ (float) ($genericPaymentsTotal ?? 0) }}">
                                                {{ number_format((float) ($genericPaymentsTotal ?? 0), 2, ',', '.') }}
                                            </span>
                                            EUR
                                        </div>
                                        <div class="table-responsive">
                                            <table class="table table-bordered table-striped table-condensed">
                                                <thead>
                                                    <tr>
                                                        <th>Despesa</th>
                                                        <th>Data</th>
                                                        <th>Valor</th>
                                                        <th>Meio</th>
                                                        <th>Comprovativo</th>
                                                        <th>Ações</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @forelse(($genericPayments ?? collect()) as $genericPayment)
                                                        <tr>
                                                            <td>{{ $genericPayment->expense_label }}</td>
                                                            <td>{{ $genericPayment->paid_at }}</td>
                                                            <td>{{ number_format((float) $genericPayment->amount, 2, ',', '.') }} EUR</td>
                                                            <td>{{ $genericPayment->payment_method->name ?? '-' }}</td>
                                                            <td>
                                                                @php
                                                                    $genericProof = $genericPayment->proof_file->first();
                                                                @endphp
                                                                @if($genericProof)
                                                                    <a href="{{ $genericProof->getUrl() }}" target="_blank" rel="noopener">Abrir</a>
                                                                @else
                                                                    -
                                                                @endif
                                                            </td>
                                                            <td>
                                                                <button
                                                                    type="button"
                                                                    class="btn btn-xs btn-danger js-delete-payment"
                                                                    data-delete-url="{{ route('admin.vehicles.generic-payments.destroy', [$vehicle->id, $genericPayment->id]) }}"
                                                                >
                                                                    Eliminar
                                                                </button>
                                                            </td>
                                                        </tr>
                                                    @empty
                                                        <tr>
                                                            <td colspan="6">Sem pagamentos genericos registados.</td>
                                                        </tr>
                                                    @endforelse
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
@endcan
                            @if($canManageSupplierPayments)
                            @include('admin.vehicles.partials.cost-review')
                            @php
                                $rvMoney = function ($value) {
                                    return number_format((float) $value, 2, ',', '.') . ' EUR';
                                };
                            @endphp
                            <div class="col-md-12">
                                <div class="panel panel-default">
                                    <div class="panel-heading">Registo central</div>
                                    <div class="panel-body">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <table class="table table-bordered table-condensed">
                                                    <tbody>
                                                        <tr>
                                                            <th style="width: 55%;">Matricula</th>
                                                            <td>{{ $rafaelVision['vehicle_label'] }}</td>
                                                        </tr>
                                                        <tr>
                                                            <th>Compra Salvados</th>
                                                            <td>{{ $rvMoney($rafaelVision['origin_purchase']) }}</td>
                                                        </tr>
                                                        <tr>
                                                            <th>Venda a Oficina</th>
                                                            <td>{{ $rvMoney($rafaelVision['workshop_transfer']) }}</td>
                                                        </tr>
                                                        <tr>
                                                            <th>Custos Oficina</th>
                                                            <td>{{ $rvMoney($rafaelVision['workshop_costs']) }}</td>
                                                        </tr>
                                                        <tr>
                                                            <th class="text-muted">- Pecas / reparacoes</th>
                                                            <td class="text-muted">{{ $rvMoney($rafaelVision['workshop_parts']) }}</td>
                                                        </tr>
                                                        <tr>
                                                            <th class="text-muted">- Serviços externos</th>
                                                            <td class="text-muted">{{ $rvMoney($rafaelVision['workshop_external_services']) }}</td>
                                                        </tr>
                                                        <tr>
                                                            <th class="text-muted">- Movimentos caixa Oficina</th>
                                                            <td class="text-muted">{{ $rvMoney($rafaelVision['workshop_operations']) }}</td>
                                                        </tr>
                                                        <tr>
                                                            <th>Entrada Stand</th>
                                                            <td>{{ $rvMoney($rafaelVision['stand_entry']) }}</td>
                                                        </tr>
                                                        <tr>
                                                            <th>Custos Stand</th>
                                                            <td>{{ $rvMoney($rafaelVision['stand_costs']) }}</td>
                                                        </tr>
                                                        <tr>
                                                            <th class="text-muted">- Despesas da viatura</th>
                                                            <td class="text-muted">{{ $rvMoney($rafaelVision['stand_generic_costs']) }}</td>
                                                        </tr>
                                                        <tr>
                                                            <th class="text-muted">- Movimentos caixa Stand</th>
                                                            <td class="text-muted">{{ $rvMoney($rafaelVision['stand_operations']) }}</td>
                                                        </tr>
                                                        <tr>
                                                            <th>Venda Cliente</th>
                                                            <td>{{ $rvMoney($rafaelVision['final_sale']) }}</td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </div>
                                            <div class="col-md-6">
                                                <table class="table table-bordered table-condensed">
                                                    <tbody>
                                                        <tr>
                                                            <th style="width: 55%;">Compra Salvados</th>
                                                            <td>{{ $rvMoney($rafaelVision['origin_purchase']) }}</td>
                                                        </tr>
                                                        <tr>
                                                            <th>Reparacao</th>
                                                            <td>{{ $rvMoney($rafaelVision['workshop_costs']) }}</td>
                                                        </tr>
                                                        <tr>
                                                            <th>Custos Stand</th>
                                                            <td>{{ $rvMoney($rafaelVision['stand_costs']) }}</td>
                                                        </tr>
                                                        <tr>
                                                            <th>Custo Total</th>
                                                            <td><strong>{{ $rvMoney($rafaelVision['global_cost']) }}</strong></td>
                                                        </tr>
                                                        <tr>
                                                            <th>Venda</th>
                                                            <td><strong>{{ $rvMoney($rafaelVision['final_sale']) }}</strong></td>
                                                        </tr>
                                                        <tr>
                                                            <th>Margem Global</th>
                                                            <td><strong>{{ $rvMoney($rafaelVision['global_margin']) }}</strong></td>
                                                        </tr>
                                                        <tr>
                                                            <th>Margem Salvados</th>
                                                            <td>{{ $rvMoney($rafaelVision['salvage_margin']) }}</td>
                                                        </tr>
                                                        <tr>
                                                            <th>Margem Oficina</th>
                                                            <td>{{ $rvMoney($rafaelVision['workshop_margin']) }}</td>
                                                        </tr>
                                                        <tr>
                                                            <th>Margem Stand</th>
                                                            <td>{{ $rvMoney($rafaelVision['stand_margin']) }}</td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                                <p class="text-muted" style="margin-bottom: 0;">
                                                    As transferencias internas medem valor por unidade; no custo global entram compra origem, custos Oficina e custos Stand.
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            @endif
                            @cannot('financial_sensitive_access')
                                @canany(['suplier_access', 'suplier_show', 'suplier_edit'])
                                    <div class="col-md-3">
                                        <div class="form-group {{ $errors->has('suplier') ? 'has-error' : '' }}">
                                            <label for="suplier_id">{{ trans('cruds.vehicle.fields.suplier') }}</label>
                                            <select class="form-control select2" name="suplier_id" id="suplier_id">
                                                @foreach($supliers as $id => $entry)
                                                    <option value="{{ $id }}" {{ (old('suplier_id') ? old('suplier_id') : $vehicle->suplier->id ?? '') == $id ? 'selected' : '' }}>{{ $entry }}</option>
                                                @endforeach
                                            </select>
                                            @if($errors->has('suplier'))
                                                <span class="help-block" role="alert">{{ $errors->first('suplier') }}</span>
                                            @endif
                                            <span class="help-block">{{ trans('cruds.vehicle.fields.suplier_helper') }}</span>
                                        </div>
                                    </div>
                                @endcanany
                            @endcannot
                            @cannot('financial_sensitive_access')
                            <div class="col-md-12">
                                <div class="form-group {{ $errors->has('inicial') ? 'has-error' : '' }}">
                                    <label for="inicial">{{ trans('cruds.vehicle.fields.inicial') }}</label>
                                    <div class="needsclick dropzone" id="inicial-dropzone">
                                    </div>
                                    <span class="help-block">Se um envio falhar, use “Tentar novamente” nessa foto. No fim, grave a ficha.</span>
                                    @if($errors->has('inicial'))
                                        <span class="help-block" role="alert">{{ $errors->first('inicial') }}</span>
                                    @endif
                                    <span class="help-block">{{ trans('cruds.vehicle.fields.inicial_helper') }}</span>
                                </div>
                            </div>
                            @endcannot
                            @can('financial_sensitive_access')
                            <div class="col-md-6">
                                <div class="form-group {{ $errors->has('invoice') ? 'has-error' : '' }}">
                                    <label for="invoice">{{ trans('cruds.vehicle.fields.invoice') }}</label>
                                    <div class="needsclick dropzone" id="invoice-dropzone">
                                    </div>
                                    @if($errors->has('invoice'))
                                        <span class="help-block" role="alert">{{ $errors->first('invoice') }}</span>
                                    @endif
                                    <span class="help-block">{{ trans('cruds.vehicle.fields.invoice_helper') }}</span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group {{ $errors->has('pdfs') ? 'has-error' : '' }}">
                                    <label for="pdfs">{{ trans('cruds.vehicle.fields.pdfs') }}</label>
                                    <div class="needsclick dropzone" id="pdfs-dropzone">
                                    </div>
                                    @if($errors->has('pdfs'))
                                        <span class="help-block" role="alert">{{ $errors->first('pdfs') }}</span>
                                    @endif
                                    <span class="help-block">{{ trans('cruds.vehicle.fields.pdfs_helper') }}</span>
                                </div>
                            </div>
                            @endcan
                        </div>

                            </div>
                            <div role="tabpanel" class="tab-pane" id="vehicle-documents">
                        @php
                            $hasAllDocuments = (int) ($vehicle->purchase_and_sale_agreement ?? 0) === 1
                                && (int) ($vehicle->copy_of_the_citizen_card ?? 0) === 1
                                && (int) ($vehicle->tax_identification_card ?? 0) === 1
                                && (int) ($vehicle->copy_of_the_stamp_duty_receipt ?? 0) === 1
                                && (int) ($vehicle->vehicle_ownership_title ?? 0) === 1
                                && (int) ($vehicle->release_of_reservation_or_mortgage ?? 0) === 1
                                && (int) ($vehicle->leasing_agreement ?? 0) === 1;
                        @endphp

                        @can('vehicle_documents_area_access')
                            <h4>Documentos da viatura</h4>
                            <hr>
                            @include('admin.vehicles.partials.document-summary')
                            @include('admin.vehicles.partials.document-classification')
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="checkbox" style="margin-top: 0;">
                                        <label for="has_all_documents_toggle" style="font-weight: 600;">
                                            <input type="checkbox" id="has_all_documents_toggle" {{ $hasAllDocuments ? 'checked' : '' }}>
                                            Possui todos os documentos
                                        </label>
                                    </div>
                                </div>
                            </div>
                            <p class="help-block">A ação coletiva mantém as confirmações dos documentos marcados como “Não se aplica”. Estes não são marcados como recebidos.</p>
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="form-group {{ $errors->has('purchase_and_sale_agreement') ? 'has-error' : '' }}">
                                        <div>
                                            <input type="hidden" name="purchase_and_sale_agreement" value="0">
                                            <input type="checkbox" name="purchase_and_sale_agreement" id="purchase_and_sale_agreement" value="1" {{ $vehicle->purchase_and_sale_agreement || old('purchase_and_sale_agreement', 0) == 1 ? 'checked' : '' }}>
                                            <label for="purchase_and_sale_agreement" style="font-weight: 400">{{ trans('cruds.vehicle.fields.purchase_and_sale_agreement') }}</label>
                                        </div>
                                    </div>
                                    <div class="form-group {{ $errors->has('copy_of_the_citizen_card') ? 'has-error' : '' }}">
                                        <div>
                                            <input type="hidden" name="copy_of_the_citizen_card" value="0">
                                            <input type="checkbox" name="copy_of_the_citizen_card" id="copy_of_the_citizen_card" value="1" {{ $vehicle->copy_of_the_citizen_card || old('copy_of_the_citizen_card', 0) == 1 ? 'checked' : '' }}>
                                            <label for="copy_of_the_citizen_card" style="font-weight: 400">{{ trans('cruds.vehicle.fields.copy_of_the_citizen_card') }}</label>
                                        </div>
                                    </div>
                                    <div class="form-group {{ $errors->has('tax_identification_card') ? 'has-error' : '' }}">
                                        <div>
                                            <input type="hidden" name="tax_identification_card" value="0">
                                            <input type="checkbox" name="tax_identification_card" id="tax_identification_card" value="1" {{ $vehicle->tax_identification_card || old('tax_identification_card', 0) == 1 ? 'checked' : '' }}>
                                            <label for="tax_identification_card" style="font-weight: 400">{{ trans('cruds.vehicle.fields.tax_identification_card') }}</label>
                                        </div>
                                    </div>
                                    <div class="form-group {{ $errors->has('copy_of_the_stamp_duty_receipt') ? 'has-error' : '' }}">
                                        <div>
                                            <input type="hidden" name="copy_of_the_stamp_duty_receipt" value="0">
                                            <input type="checkbox" name="copy_of_the_stamp_duty_receipt" id="copy_of_the_stamp_duty_receipt" value="1" {{ $vehicle->copy_of_the_stamp_duty_receipt || old('copy_of_the_stamp_duty_receipt', 0) == 1 ? 'checked' : '' }}>
                                            <label for="copy_of_the_stamp_duty_receipt" style="font-weight: 400">{{ trans('cruds.vehicle.fields.copy_of_the_stamp_duty_receipt') }}</label>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group {{ $errors->has('vehicle_ownership_title') ? 'has-error' : '' }}">
                                        <div>
                                            <input type="hidden" name="vehicle_ownership_title" value="0">
                                            <input type="checkbox" name="vehicle_ownership_title" id="vehicle_ownership_title" value="1" {{ $vehicle->vehicle_ownership_title || old('vehicle_ownership_title', 0) == 1 ? 'checked' : '' }}>
                                            <label for="vehicle_ownership_title" style="font-weight: 400">DUA</label>
                                        </div>
                                    </div>
                                    <div class="form-group {{ $errors->has('release_of_reservation_or_mortgage') ? 'has-error' : '' }}">
                                        <div>
                                            <input type="hidden" name="release_of_reservation_or_mortgage" value="0">
                                            <input type="checkbox" name="release_of_reservation_or_mortgage" id="release_of_reservation_or_mortgage" value="1" {{ $vehicle->release_of_reservation_or_mortgage || old('release_of_reservation_or_mortgage', 0) == 1 ? 'checked' : '' }}>
                                            <label for="release_of_reservation_or_mortgage" style="font-weight: 400">Extinção Reserva / Hipotéca</label>
                                        </div>
                                    </div>
                                    <div class="form-group {{ $errors->has('leasing_agreement') ? 'has-error' : '' }}">
                                        <div>
                                            <input type="hidden" name="leasing_agreement" value="0">
                                            <input type="checkbox" name="leasing_agreement" id="leasing_agreement" value="1" {{ $vehicle->leasing_agreement || old('leasing_agreement', 0) == 1 ? 'checked' : '' }}>
                                            <label for="leasing_agreement" style="font-weight: 400">{{ trans('cruds.vehicle.fields.leasing_agreement') }}</label>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group {{ $errors->has('dav') ? 'has-error' : '' }}">
                                        <label for="dav-dropzone">DAV</label>
                                        <div class="needsclick dropzone" id="dav-dropzone"></div>
                                        @if($vehicle->dav_created_at)
                                            <span class="help-block">DAV criada em {{ $vehicle->dav_created_at->format('d/m/Y H:i') }}. O alerta permanece no dashboard durante 7 dias.</span>
                                        @endif
                                        @if($errors->has('dav'))
                                            <span class="help-block" role="alert">{{ $errors->first('dav') }}</span>
                                        @endif
                                    </div>
                                    <div class="form-group {{ $errors->has('documents') ? 'has-error' : '' }}">
                                        <label for="documents">DUA / Inspeção</label>
                                        <div class="needsclick dropzone" id="documents-dropzone"></div>
                                    </div>
                                    <div class="form-group {{ $errors->has('additional_documents') ? 'has-error' : '' }}">
                                        <label for="additional_documents-dropzone">Outros documentos</label>
                                        <div class="needsclick dropzone" id="additional_documents-dropzone"></div>
                                        @if($errors->has('additional_documents'))
                                            <span class="help-block" role="alert">{{ $errors->first('additional_documents') }}</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endcan

                            </div>
                            <div role="tabpanel" class="tab-pane" id="vehicle-others">
                        @can('vehicle_others_area_access')
                            <h4>Acessórios</h4>
                            <hr>
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="form-group {{ $errors->has('elements_with_vehicle') ? 'has-error' : '' }}">
                                        <div>
                                            <input type="hidden" name="elements_with_vehicle" value="0">
                                            <input type="checkbox" name="elements_with_vehicle" id="elements_with_vehicle" value="1" {{ (string) old('elements_with_vehicle', $vehicle->elements_with_vehicle) === '1' ? 'checked' : '' }}>
                                            <label for="elements_with_vehicle" style="font-weight: 400">Acessórios</label>
                                        </div>
                                    </div>
                                    <div class="form-group {{ $errors->has('first_key') ? 'has-error' : '' }}">
                                        <div>
                                            <input type="hidden" name="first_key" value="0">
                                            <input type="checkbox" name="first_key" id="first_key" value="1" {{ (string) old('first_key', $vehicle->first_key) === '1' ? 'checked' : '' }}>
                                            <label for="first_key" style="font-weight: 400">1.ª chave</label>
                                        </div>
                                    </div>
                                    <div class="form-group {{ $errors->has('key') ? 'has-error' : '' }}">
                                        <div>
                                            <input type="hidden" name="key" value="0">
                                            <input type="checkbox" name="key" id="key" value="1" {{ (string) old('key', $vehicle->key) === '1' ? 'checked' : '' }}>
                                            <label for="key" style="font-weight: 400">2.ª chave</label>
                                        </div>
                                    </div>
                                    <div class="form-group {{ $errors->has('vehicle_manuals') ? 'has-error' : '' }}">
                                        <div>
                                            <input type="hidden" name="vehicle_manuals" value="0">
                                            <input type="checkbox" name="vehicle_manuals" id="vehicle_manuals" value="1" {{ $vehicle->vehicle_manuals || old('vehicle_manuals', 0) == 1 ? 'checked' : '' }}>
                                            <label for="vehicle_manuals" style="font-weight: 400">Manuais do veículo</label>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group {{ $errors->has('cables') ? 'has-error' : '' }}">
                                        <div>
                                            <input type="hidden" name="cables" value="0">
                                            <input type="checkbox" name="cables" id="cables" value="1" {{ $vehicle->cables || old('cables', 0) == 1 ? 'checked' : '' }}>
                                            <label for="cables" style="font-weight: 400">{{ trans('cruds.vehicle.fields.cables') }}</label>
                                        </div>
                                    </div>
                                    <div class="form-group {{ $errors->has('cables_2') ? 'has-error' : '' }}">
                                        <div>
                                            <input type="hidden" name="cables_2" value="0">
                                            <input type="checkbox" name="cables_2" id="cables_2" value="1" {{ $vehicle->cables_2 || old('cables_2', 0) == 1 ? 'checked' : '' }}>
                                            <label for="cables_2" style="font-weight: 400">{{ trans('cruds.vehicle.fields.cables_2') }}</label>
                                        </div>
                                    </div>
                                    <div class="form-group {{ $errors->has('scuts') ? 'has-error' : '' }}">
                                        <div>
                                            <input type="hidden" name="scuts" value="0">
                                            <input type="checkbox" name="scuts" id="scuts" value="1" {{ (string) old('scuts', $vehicle->scuts) === '1' ? 'checked' : '' }}>
                                            <label for="scuts" style="font-weight: 400">Alerta Portagens</label>
                                        </div>
                                    </div>
                                    <div class="form-group {{ $errors->has('date') ? 'has-error' : '' }}">
                                        <label for="date">{{ trans('cruds.vehicle.fields.date') }}</label>
                                        <input class="form-control date" type="text" name="date" id="date" value="{{ old('date', $vehicle->date) }}">
                                    </div>
                                    <div class="form-group {{ $errors->has('chekout_date') ? 'has-error' : '' }}">
                                        <label for="chekout_date">{{ trans('cruds.vehicle.fields.chekout_date') }}</label>
                                        <input class="form-control date" type="text" name="chekout_date" id="chekout_date" value="{{ old('chekout_date', $vehicle->chekout_date) }}">
                                        @if($errors->has('chekout_date'))
                                            <span class="help-block" role="alert">{{ $errors->first('chekout_date') }}</span>
                                        @endif
                                        <span class="help-block">{{ trans('cruds.vehicle.fields.chekout_date_helper') }}</span>
                                    </div>
                                </div>
                            </div>
                        @endcan

                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group {{ $errors->has('pending') ? 'has-error' : '' }}">
                                    <label for="pending">{{ trans('cruds.vehicle.fields.pending') }}</label>
                                    <textarea class="form-control ckeditor" name="pending" id="pending">{!! old('pending', $vehicle->pending) !!}</textarea>
                                    @if($errors->has('pending'))
                                        <span class="help-block" role="alert">{{ $errors->first('pending') }}</span>
                                    @endif
                                    <span class="help-block">{{ trans('cruds.vehicle.fields.pending_helper') }}</span>
                                </div>
                            </div>
                        </div>

                            </div>
                            <div role="tabpanel" class="tab-pane" id="vehicle-withdrawal">
                        @unless(\App\Support\RolePreview::hasAnyEffectiveRole(auth()->user(), ['Stand']))
                            <h4>Levantamento da viatura</h4>
                            <hr>
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="form-group {{ $errors->has('carrier') ? 'has-error' : '' }}">
                                        <label for="carrier_id">{{ trans('cruds.vehicle.fields.carrier') }}</label>
                                        <select class="form-control select2" name="carrier_id" id="carrier_id">
                                            @foreach($carriers as $id => $entry)
                                            <option value="{{ $id }}" {{ (old('carrier_id') ? old('carrier_id') : $vehicle->carrier->id ?? '') == $id ? 'selected' : '' }}>{{ $entry }}</option>
                                            @endforeach
                                        </select>
                                        @if($errors->has('carrier'))
                                            <span class="help-block" role="alert">{{ $errors->first('carrier') }}</span>
                                        @endif
                                        <span class="help-block">{{ trans('cruds.vehicle.fields.carrier_helper') }}</span>
                                    </div>
                                    <div class="form-group {{ $errors->has('storage_location') ? 'has-error' : '' }}">
                                        <label for="storage_location">{{ trans('cruds.vehicle.fields.storage_location') }}</label>
                                        <input class="form-control" type="text" name="storage_location" id="storage_location" value="{{ old('storage_location', $vehicle->storage_location) }}">
                                        @if($errors->has('storage_location'))
                                            <span class="help-block" role="alert">{{ $errors->first('storage_location') }}</span>
                                        @endif
                                        <span class="help-block">{{ trans('cruds.vehicle.fields.storage_location_helper') }}</span>
                                    </div>
                                    <div class="form-group {{ $errors->has('withdrawal_authorization') ? 'has-error' : '' }}">
                                        <label for="withdrawal_authorization">{{ trans('cruds.vehicle.fields.withdrawal_authorization') }}</label>
                                        <input class="form-control" type="text" name="withdrawal_authorization" id="withdrawal_authorization" value="{{ old('withdrawal_authorization', $vehicle->withdrawal_authorization) }}">
                                        @if($errors->has('withdrawal_authorization'))
                                            <span class="help-block" role="alert">{{ $errors->first('withdrawal_authorization') }}</span>
                                        @endif
                                        <span class="help-block">{{ trans('cruds.vehicle.fields.withdrawal_authorization_helper') }}</span>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group {{ $errors->has('withdrawal_authorization_date') ? 'has-error' : '' }}">
                                        <label for="withdrawal_authorization_date">{{ trans('cruds.vehicle.fields.withdrawal_authorization_date') }}</label>
                                        <input class="form-control date" type="text" name="withdrawal_authorization_date" id="withdrawal_authorization_date" value="{{ old('withdrawal_authorization_date', $vehicle->withdrawal_authorization_date) }}">
                                        @if($errors->has('withdrawal_authorization_date'))
                                            <span class="help-block" role="alert">{{ $errors->first('withdrawal_authorization_date') }}</span>
                                        @endif
                                        <span class="help-block">{{ trans('cruds.vehicle.fields.withdrawal_authorization_date_helper') }}</span>
                                    </div>
                                    <div class="form-group {{ $errors->has('pickup_state') ? 'has-error' : '' }}">
                                        <label for="pickup_state_id">{{ trans('cruds.vehicle.fields.pickup_state') }}</label>
                                        <select class="form-control select2" name="pickup_state_id" id="pickup_state_id">
                                            @foreach($pickup_states as $id => $entry)
                                            <option value="{{ $id }}" {{ (old('pickup_state_id') ? old('pickup_state_id') : $vehicle->pickup_state->id ?? '') == $id ? 'selected' : '' }}>{{ $entry }}</option>
                                            @endforeach
                                        </select>
                                        @if($errors->has('pickup_state'))
                                            <span class="help-block" role="alert">{{ $errors->first('pickup_state') }}</span>
                                        @endif
                                        <span class="help-block">{{ trans('cruds.vehicle.fields.pickup_state_helper') }}</span>
                                    </div>
                                    <div class="form-group {{ $errors->has('pickup_state_date') ? 'has-error' : '' }}">
                                        <label for="pickup_state_date">{{ trans('cruds.vehicle.fields.pickup_state_date') }}</label>
                                        <input class="form-control date" type="text" name="pickup_state_date" id="pickup_state_date" value="{{ old('pickup_state_date', $vehicle->pickup_state_date) }}">
                                        @if($errors->has('pickup_state_date'))
                                            <span class="help-block" role="alert">{{ $errors->first('pickup_state_date') }}</span>
                                        @endif
                                        <span class="help-block">{{ trans('cruds.vehicle.fields.pickup_state_date_helper') }}</span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group {{ $errors->has('withdrawal_authorization_file') ? 'has-error' : '' }}">
                                        <label for="withdrawal_authorization_file">{{ trans('cruds.vehicle.fields.withdrawal_authorization_file') }}</label>
                                        <div class="needsclick dropzone" id="withdrawal_authorization_file-dropzone">
                                        </div>
                                        @if($errors->has('withdrawal_authorization_file'))
                                            <span class="help-block" role="alert">{{ $errors->first('withdrawal_authorization_file') }}</span>
                                        @endif
                                        <span class="help-block">{{ trans('cruds.vehicle.fields.withdrawal_authorization_file_helper') }}</span>
                                    </div>
                                </div>
                            </div>
                        @endunless
                            </div>
                            <div role="tabpanel" class="tab-pane" id="vehicle-preparation-sale">
                        @php
                            $pvp = (float) ($vehicle->pvp ?? 0);
                            $sales_iuc = (float) ($vehicle->sales_iuc ?? 0);
                            $sales_tow = (float) ($vehicle->sales_tow ?? 0);
                            $sales_transfer = (float) ($vehicle->sales_transfer ?? 0);
                            $sales_others = (float) ($vehicle->sales_others ?? 0);
                            $final_total = $pvp + $sales_iuc + $sales_tow + $sales_transfer + $sales_others;
                        @endphp
                        <h4>Preparação e venda da viatura</h4>
                        @if(!\App\Support\WorkshopPrivacy::restricted() && Gate::allows('vehicle_documents_area_access') && Gate::allows('vehicle_edit') && Gate::allows('vehicle_others_area_access'))
                            <p><a class="btn btn-default" href="{{ route('admin.vehicles.documents.sale.edit', $vehicle) }}">Preparar declaração de venda</a></p>
                            <p><a class="btn btn-default" href="{{ route('admin.vehicles.documents.warranty.edit', $vehicle) }}">Preparar declaração de garantia</a></p>
                            <p><a class="btn btn-default" href="{{ route('admin.vehicles.documents.circulation.edit', $vehicle) }}">Preparar declaração de circulação</a></p>
                            <p><a class="btn btn-default" href="{{ route('admin.vehicles.documents.responsibility.edit', $vehicle) }}">Preparar termo de responsabilidade</a></p>
                            @include('admin.vehicleTradeIns.delivery-sale-links')
                        @endif
                        <hr>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group {{ $errors->has('total_price') ? 'has-error' : '' }}">
                                    <label for="total_price">{{ trans('cruds.vehicle.fields.total_price') }}</label>
                                    <input class="form-control" type="number" name="total_price" id="total_price" value="{{ old('total_price', $vehicle->total_price) }}" step="0.01">
                                    @if($errors->has('total_price'))
                                        <span class="help-block" role="alert">{{ $errors->first('total_price') }}</span>
                                    @endif
                                    <span class="help-block">{{ trans('cruds.vehicle.fields.total_price_helper') }}</span>
                                </div>
                                <div class="form-group {{ $errors->has('minimum_price') ? 'has-error' : '' }}">
                                    <label for="minimum_price">{{ trans('cruds.vehicle.fields.minimum_price') }}</label>
                                    <input class="form-control" type="number" name="minimum_price" id="minimum_price" value="{{ old('minimum_price', $vehicle->minimum_price) }}" step="0.01">
                                    @if($errors->has('minimum_price'))
                                        <span class="help-block" role="alert">{{ $errors->first('minimum_price') }}</span>
                                    @endif
                                    <span class="help-block">{{ trans('cruds.vehicle.fields.minimum_price_helper') }}</span>
                                </div>
                                <div class="form-group {{ $errors->has('pvp') ? 'has-error' : '' }}">
                                    <label for="pvp">{{ trans('cruds.vehicle.fields.pvp') }}</label>
                                    <input class="form-control" type="number" name="pvp" id="pvp" value="{{ old('pvp', $vehicle->pvp) }}" step="0.01">
                                    @if($errors->has('pvp'))
                                        <span class="help-block" role="alert">{{ $errors->first('pvp') }}</span>
                                    @endif
                                    <span class="help-block">{{ trans('cruds.vehicle.fields.pvp_helper') }}</span>
                                </div>
                                <div class="form-group {{ $errors->has('is_invoiced') ? 'has-error' : '' }}">
                                    <div class="checkbox">
                                        <label>
                                            <input type="checkbox" name="is_invoiced" id="is_invoiced" value="1" {{ old('is_invoiced', $vehicle->is_invoiced) ? 'checked' : '' }}>
                                            Faturado
                                        </label>
                                    </div>
                                    @if($errors->has('is_invoiced'))
                                        <span class="help-block" role="alert">{{ $errors->first('is_invoiced') }}</span>
                                    @endif
                                </div>
                                <div class="form-group">
                                    <label for="final_total">Total final</label>
                                    <input class="form-control" type="text" name="final_total" id="final_total"
                                        value="{{ number_format((float)$final_total, 2, ',', '.') }} €" readonly>
                                </div>
                                <div class="form-group {{ $errors->has('sales_iuc') ? 'has-error' : '' }}">
                                    <label for="sales_iuc">{{ trans('cruds.vehicle.fields.sales_iuc') }}</label>
                                    <input class="form-control" type="number" name="sales_iuc" id="sales_iuc" value="{{ old('sales_iuc', $vehicle->sales_iuc) }}" step="0.01">
                                    @if($errors->has('sales_iuc'))
                                        <span class="help-block" role="alert">{{ $errors->first('sales_iuc') }}</span>
                                    @endif
                                    <span class="help-block">{{ trans('cruds.vehicle.fields.sales_iuc_helper') }}</span>
                                </div>
                                <div class="form-group {{ $errors->has('mes_iuc') ? 'has-error' : '' }}">
                                    <label class="{{ $iucMonthRequired ? 'required' : '' }}" for="mes_iuc">{{ trans('cruds.vehicle.fields.mes_iuc') }}</label>
                                    @if($iucMonthRequired && !$vehicle->mes_iuc)
                                        <div class="alert alert-warning" style="padding: 8px 10px;">
                                            Selecione o Mês do IUC para poder gravar alterações, incluindo mudanças de estado.
                                        </div>
                                    @endif
                                    <select class="form-control" name="mes_iuc" id="mes_iuc" {{ $iucMonthRequired ? 'required' : '' }}>
                                        <option value></option>
                                        @foreach([
                                            'Janeiro',
                                            'Fevereiro',
                                            'Marco',
                                            'Abril',
                                            'Maio',
                                            'Junho',
                                            'Julho',
                                            'Agosto',
                                            'Setembro',
                                            'Outubro',
                                            'Novembro',
                                            'Dezembro',
                                        ] as $month)
                                            <option value="{{ $month }}" {{ old('mes_iuc', $vehicle->mes_iuc) === $month ? 'selected' : '' }}>{{ $month }}</option>
                                        @endforeach
                                    </select>
                                    @if($errors->has('mes_iuc'))
                                        <span class="help-block" role="alert">{{ $errors->first('mes_iuc') }}</span>
                                    @endif
                                    <span class="help-block">{{ trans('cruds.vehicle.fields.mes_iuc_helper') }}</span>
                                </div>
                                <div class="form-group {{ $errors->has('sales_tow') ? 'has-error' : '' }}">
                                    <label for="sales_tow">{{ trans('cruds.vehicle.fields.sales_tow') }}</label>
                                    <input class="form-control" type="number" name="sales_tow" id="sales_tow" value="{{ old('sales_tow', $vehicle->sales_tow) }}" step="0.01">
                                    @if($errors->has('sales_tow'))
                                        <span class="help-block" role="alert">{{ $errors->first('sales_tow') }}</span>
                                    @endif
                                    <span class="help-block">{{ trans('cruds.vehicle.fields.sales_tow_helper') }}</span>
                                </div>
                                <div class="form-group {{ $errors->has('sales_transfer') ? 'has-error' : '' }}">
                                    <label for="sales_transfer">{{ trans('cruds.vehicle.fields.sales_transfer') }}</label>
                                    <input class="form-control" type="number" name="sales_transfer" id="sales_transfer" value="{{ old('sales_transfer', $vehicle->sales_transfer) }}" step="0.01">
                                    @if($errors->has('sales_transfer'))
                                        <span class="help-block" role="alert">{{ $errors->first('sales_transfer') }}</span>
                                    @endif
                                    <span class="help-block">{{ trans('cruds.vehicle.fields.sales_transfer_helper') }}</span>
                                </div>
                                <div class="form-group {{ $errors->has('sales_others') ? 'has-error' : '' }}">
                                    <label for="sales_others">{{ trans('cruds.vehicle.fields.sales_others') }}</label>
                                    <input class="form-control" type="number" name="sales_others" id="sales_others" value="{{ old('sales_others', $vehicle->sales_others) }}" step="0.01">
                                    @if($errors->has('sales_others'))
                                        <span class="help-block" role="alert">{{ $errors->first('sales_others') }}</span>
                                    @endif
                                    <span class="help-block">{{ trans('cruds.vehicle.fields.sales_others_helper') }}</span>
                                </div>
                                <div class="form-group {{ $errors->has('client') ? 'has-error' : '' }}">
                                    <label for="client_id">{{ trans('cruds.vehicle.fields.client') }}</label>
                                    <div class="input-group">
                                        <select class="form-control select2" name="client_id" id="client_id">
                                            @foreach($clients as $id => $entry)
                                            <option value="{{ $id }}" {{ (old('client_id') ? old('client_id') : $vehicle->client->id ?? '') == $id ? 'selected' : '' }}>{{ $entry }}</option>
                                            @endforeach
                                        </select>
                                        @can('client_create')
                                            <span class="input-group-btn">
                                                <button class="btn btn-default" type="button" data-toggle="modal" data-target="#quick-client-modal">
                                                    Novo
                                                </button>
                                            </span>
                                        @endcan
                                    </div>
                                    @if($errors->has('client'))
                                        <span class="help-block" role="alert">{{ $errors->first('client') }}</span>
                                    @endif
                                    <span class="help-block">{{ trans('cruds.vehicle.fields.client_helper') }}</span>
                                </div>
                                <div class="panel panel-default" id="vehicle-suspended-sale-panel">
                                    <div class="panel-heading">Venda Suspensa</div>
                                    <div class="panel-body" style="padding: 10px;">
                                        @if($errors->has('suspended_sale'))
                                            <div class="alert alert-danger">{{ $errors->first('suspended_sale') }}</div>
                                        @endif

                                        @if($activeSuspendedSale)
                                            <p>
                                                <strong>Cliente:</strong> {{ $activeSuspendedSale->client->name ?? '-' }}<br>
                                                <strong>Suspensa em:</strong> {{ optional($activeSuspendedSale->suspended_at)->format('Y-m-d H:i') }}<br>
                                                <strong>Estado anterior:</strong> {{ $activeSuspendedSale->previous_general_state->name ?? '-' }}
                                            </p>
                                            @if($activeSuspendedSale->notes)
                                                <p><strong>Notas:</strong><br>{{ $activeSuspendedSale->notes }}</p>
                                            @endif
                                            <button
                                                type="submit"
                                                form="vehicle-suspended-sale-cancel-form"
                                                class="btn btn-warning btn-sm"
                                                onclick="return confirm('Cancelar esta venda suspensa e libertar a viatura?')"
                                            >
                                                Cancelar venda suspensa
                                            </button>
                                        @else
                                            <div class="form-group {{ $errors->has('client_id') ? 'has-error' : '' }}">
                                                <label for="suspended_sale_client_id">Cliente</label>
                                                <select class="form-control select2" form="vehicle-suspended-sale-form" name="client_id" id="suspended_sale_client_id" style="width: 100%;">
                                                    @foreach($clients as $id => $entry)
                                                        <option value="{{ $id }}" {{ (string) old('client_id', $vehicle->client_id) === (string) $id ? 'selected' : '' }}>{{ $entry }}</option>
                                                    @endforeach
                                                </select>
                                                @if($errors->has('client_id'))
                                                    <span class="help-block" role="alert">{{ $errors->first('client_id') }}</span>
                                                @endif
                                            </div>
                                            <div class="form-group {{ $errors->has('notes') ? 'has-error' : '' }}">
                                                <label for="suspended_sale_notes">Notas</label>
                                                <textarea class="form-control" form="vehicle-suspended-sale-form" name="notes" id="suspended_sale_notes" rows="3">{{ old('notes') }}</textarea>
                                                @if($errors->has('notes'))
                                                    <span class="help-block" role="alert">{{ $errors->first('notes') }}</span>
                                                @endif
                                            </div>
                                            <button type="submit" form="vehicle-suspended-sale-form" class="btn btn-primary btn-sm">
                                                Criar venda suspensa
                                            </button>
                                        @endif
                                    </div>
                                </div>
                                <div class="form-group {{ $errors->has('client_payment_date') ? 'has-error' : '' }}">
                                    <label for="client_payment_date">Data pagamento cliente</label>
                                    <input class="form-control date" type="text" name="client_payment_date" id="client_payment_date" value="{{ old('client_payment_date') }}">
                                    @if($errors->has('client_payment_date'))
                                        <span class="help-block" role="alert">{{ $errors->first('client_payment_date') }}</span>
                                    @endif
                                </div>
                                <div class="form-group {{ $errors->has('client_payment_amount') ? 'has-error' : '' }}">
                                    <label for="client_payment_amount">Valor pagamento cliente</label>
                                    <input class="form-control" type="number" name="client_payment_amount" id="client_payment_amount" value="{{ old('client_payment_amount') }}" step="0.01" min="0.01">
                                    @if($errors->has('client_payment_amount'))
                                        <span class="help-block" role="alert">{{ $errors->first('client_payment_amount') }}</span>
                                    @endif
                                </div>
                                <div class="form-group {{ $errors->has('client_payment_method_id') ? 'has-error' : '' }}">
                                    <label for="client_payment_method_id">Meio de pagamento cliente</label>
                                    <select class="form-control select2" name="client_payment_method_id" id="client_payment_method_id">
                                        @foreach($payment_methods as $id => $entry)
                                            <option value="{{ $id }}" {{ old('client_payment_method_id') == $id ? 'selected' : '' }}>{{ $entry }}</option>
                                        @endforeach
                                    </select>
                                    @if($errors->has('client_payment_method_id'))
                                        <span class="help-block" role="alert">{{ $errors->first('client_payment_method_id') }}</span>
                                    @endif
                                </div>
                                <div class="form-group {{ $errors->has('client_payment_proof') ? 'has-error' : '' }}">
                                    <label for="client_payment_proof">Comprovativo pagamento cliente</label>
                                    <input class="form-control" type="file" name="client_payment_proof" id="client_payment_proof">
                                    @if($errors->has('client_payment_proof'))
                                        <span class="help-block" role="alert">{{ $errors->first('client_payment_proof') }}</span>
                                    @endif
                                </div>
                                <div class="form-group {{ $errors->has('financial_institution_id') ? 'has-error' : '' }}">
                                    <label for="financial_institution_id">Financeira</label>
                                    <div class="input-group">
                                        <select class="form-control select2" name="financial_institution_id" id="financial_institution_id">
                                            @foreach($financial_institutions as $id => $entry)
                                                <option value="{{ $id }}" {{ (string) old('financial_institution_id', $vehicle->financial_institution_id) === (string) $id ? 'selected' : '' }}>{{ $entry }}</option>
                                            @endforeach
                                        </select>
                                        <span class="input-group-btn">
                                            <button class="btn btn-default" type="button" id="create-financial-institution">
                                                Nova
                                            </button>
                                        </span>
                                    </div>
                                    @if($errors->has('financial_institution_id'))
                                        <span class="help-block" role="alert">{{ $errors->first('financial_institution_id') }}</span>
                                    @endif
                                    <span class="help-block">Informativo. Nao cria pagamento.</span>
                                </div>
                                <div class="form-group {{ $errors->has('client_payment_method_info_id') ? 'has-error' : '' }}">
                                    <label for="client_payment_method_info_id">Meio de pagamento cliente informativo</label>
                                    <select class="form-control select2" name="client_payment_method_info_id" id="client_payment_method_info_id">
                                        @foreach($payment_methods as $id => $entry)
                                            <option value="{{ $id }}" {{ (string) old('client_payment_method_info_id', $vehicle->client_payment_method_info_id) === (string) $id ? 'selected' : '' }}>{{ $entry }}</option>
                                        @endforeach
                                    </select>
                                    @if($errors->has('client_payment_method_info_id'))
                                        <span class="help-block" role="alert">{{ $errors->first('client_payment_method_info_id') }}</span>
                                    @endif
                                    <span class="help-block">Informativo. Nao cria pagamento.</span>
                                </div>
                                <div class="form-group {{ $errors->has('client_financed_amount') ? 'has-error' : '' }}">
                                    <label for="client_financed_amount">Montante financiado</label>
                                    <input class="form-control" type="number" name="client_financed_amount" id="client_financed_amount" value="{{ old('client_financed_amount', $vehicle->client_financed_amount) }}" step="0.01" min="0">
                                    @if($errors->has('client_financed_amount'))
                                        <span class="help-block" role="alert">{{ $errors->first('client_financed_amount') }}</span>
                                    @endif
                                    <span class="help-block">Informativo. Nao entra no total recebido.</span>
                                </div>
                                <div class="form-group {{ $errors->has('client_financing_rate') ? 'has-error' : '' }}">
                                    <label for="client_financing_rate">Taxa de financiamento (%)</label>
                                    <input class="form-control" type="number" name="client_financing_rate" id="client_financing_rate" value="{{ old('client_financing_rate', $vehicle->client_financing_rate) }}" step="0.01" min="0" max="100">
                                    @if($errors->has('client_financing_rate'))
                                        <span class="help-block" role="alert">{{ $errors->first('client_financing_rate') }}</span>
                                    @endif
                                    <span class="help-block">Informativo. Nao entra no total recebido.</span>
                                </div>
                                <div class="panel panel-default" id="client-payments-panel">
                                    <div class="panel-heading">Pagamentos do cliente final</div>
                                    <div class="panel-body" style="padding: 10px;">
                                        <div style="margin-bottom: 8px;">
                                            <strong>Total final:</strong> {{ number_format((float) ($salesFinalTotal ?? 0), 2, ',', '.') }} EUR
                                            <br>
                                            <strong>Total recebido:</strong> {{ number_format((float) ($clientPaymentsTotal ?? 0), 2, ',', '.') }} EUR
                                            <br>
                                            <strong>Retomas convertidas:</strong> {{ number_format((float) ($tradeInsConvertedTotal ?? 0), 2, ',', '.') }} EUR
                                        </div>
                                        <div class="form-group" style="margin-bottom: 10px;">
                                            <label for="balance-3">Em dívida</label>
                                            <input class="form-control" type="text" id="balance-3" value="{{ number_format((float) ($clientPaymentsOutstanding ?? 0), 2, ',', '.') }} €" readonly>
                                        </div>
                                        <div class="table-responsive">
                                            <table id="table-department-3" class="table table-bordered table-striped table-condensed">
                                                <thead>
                                                    <tr>
                                                        <th>Data</th>
                                                        <th>Meio</th>
                                                        <th>Valor</th>
                                                        <th>Comprovativo</th>
                                                        <th>Ações</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @forelse(($clientPayments ?? collect()) as $clientPayment)
                                                        <tr data-total-raw="{{ (float) $clientPayment->amount }}">
                                                            <td>{{ $clientPayment->paid_at }}</td>
                                                            <td>{{ $clientPayment->payment_method->name ?? '-' }}</td>
                                                            <td>{{ number_format((float) $clientPayment->amount, 2, ',', '.') }} EUR</td>
                                                            <td>
                                                                @php
                                                                    $clientProof = $clientPayment->proof_file->first();
                                                                @endphp
                                                                @if($clientProof)
                                                                    <a href="{{ $clientProof->getUrl() }}" target="_blank" rel="noopener">Abrir</a>
                                                                @else
                                                                    -
                                                                @endif
                                                            </td>
                                                            <td>
                                                                <button
                                                                    type="button"
                                                                    class="btn btn-xs btn-danger js-delete-payment"
                                                                    data-delete-url="{{ route('admin.vehicles.client-payments.destroy', [$vehicle->id, $clientPayment->id]) }}"
                                                                >
                                                                    Eliminar
                                                                </button>
                                                            </td>
                                                        </tr>
                                                    @empty
                                                        <tr>
                                                            <td colspan="5">Sem pagamentos de cliente registados.</td>
                                                        </tr>
                                                    @endforelse
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                                <div class="form-group {{ $errors->has('payment_comprovant') ? 'has-error' : '' }}">
                                    <label for="payment_comprovant">{{ trans('cruds.vehicle.fields.payment_comprovant') }}</label>
                                    <div class="needsclick dropzone" id="payment_comprovant-dropzone">
                                    </div>
                                    @if($errors->has('payment_comprovant'))
                                        <span class="help-block" role="alert">{{ $errors->first('payment_comprovant') }}</span>
                                    @endif
                                    <span class="help-block">{{ trans('cruds.vehicle.fields.payment_comprovant_helper') }}</span>
                                </div>
                                <div class="form-group {{ $errors->has('payment_notes') ? 'has-error' : '' }}">
                                    <label for="payment_notes">{{ trans('cruds.vehicle.fields.payment_notes') }}</label>
                                    <textarea class="form-control ckeditor" name="payment_notes" id="payment_notes">{!! old('payment_notes', $vehicle->payment_notes) !!}</textarea>
                                    @if($errors->has('payment_notes'))
                                        <span class="help-block" role="alert">{{ $errors->first('payment_notes') }}</span>
                                    @endif
                                    <span class="help-block">{{ trans('cruds.vehicle.fields.payment_notes_helper') }}</span>
                                </div>
                                <div class="form-group {{ $errors->has('client_registration') ? 'has-error' : '' }}">
                                    <label for="client_registration">{{ trans('cruds.vehicle.fields.client_registration') }}</label>
                                    <input class="form-control" type="text" name="client_registration" id="client_registration" value="{{ old('client_registration', $vehicle->client_registration) }}">
                                    @if($errors->has('client_registration'))
                                        <span class="help-block" role="alert">{{ $errors->first('client_registration') }}</span>
                                    @endif
                                    <span class="help-block">{{ trans('cruds.vehicle.fields.client_registration_helper') }}</span>
                                </div>
                                <div class="form-group {{ $errors->has('chekin_date') ? 'has-error' : '' }}">
                                    <label for="chekin_date">{{ trans('cruds.vehicle.fields.chekin_date') }}</label>
                                    <input class="form-control date" type="text" name="chekin_date" id="chekin_date" value="{{ old('chekin_date', $vehicle->chekin_date) }}">
                                    @if($errors->has('chekin_date'))
                                        <span class="help-block" role="alert">{{ $errors->first('chekin_date') }}</span>
                                    @endif
                                    <span class="help-block">{{ trans('cruds.vehicle.fields.chekin_date_helper') }}</span>
                                </div>
                                <div class="form-group {{ $errors->has('sale_date') ? 'has-error' : '' }}">
                                    <label for="sale_date">{{ trans('cruds.vehicle.fields.sale_date') }}</label>
                                    <input class="form-control date" type="text" name="sale_date" id="sale_date" value="{{ old('sale_date', $vehicle->sale_date) }}">
                                    @if($errors->has('sale_date'))
                                        <span class="help-block" role="alert">{{ $errors->first('sale_date') }}</span>
                                    @endif
                                    <span class="help-block">{{ trans('cruds.vehicle.fields.sale_date_helper') }}</span>
                                </div>
                                <div class="form-group {{ $errors->has('sele_chekout') ? 'has-error' : '' }}">
                                    <label for="sele_chekout">{{ trans('cruds.vehicle.fields.sele_chekout') }}</label>
                                    <input class="form-control date" type="text" name="sele_chekout" id="sele_chekout" value="{{ old('sele_chekout', $vehicle->sele_chekout) }}">
                                    <p class="help-block">Antes de registar a saída, anexe a fatura de venda nos documentos da viatura e escolha o tipo «Fatura de venda».</p>
                                    @if($errors->has('sele_chekout'))
                                        <span class="help-block" role="alert">{{ $errors->first('sele_chekout') }}</span>
                                    @endif
                                    <span class="help-block">{{ trans('cruds.vehicle.fields.sele_chekout_helper') }}</span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group {{ $errors->has('photos') ? 'has-error' : '' }}">
                                    <label for="photos">{{ trans('cruds.vehicle.fields.photos') }}</label>
                                    <div class="needsclick dropzone" id="photos-dropzone">
                                    </div>
                                    <span class="help-block">Se um envio falhar, use “Tentar novamente” nessa foto. No fim, grave a ficha.</span>
                                    @if($errors->has('photos'))
                                        <span class="help-block" role="alert">{{ $errors->first('photos') }}</span>
                                    @endif
                                    <span class="help-block">{{ trans('cruds.vehicle.fields.photos_helper') }}</span>
                                </div>
                                <div class="form-group {{ $errors->has('sale_notes') ? 'has-error' : '' }}">
                                    <label for="sale_notes">{{ trans('cruds.vehicle.fields.sale_notes') }}</label>
                                    <textarea class="form-control" name="sale_notes" id="sale_notes">{{ old('sale_notes', $vehicle->sale_notes) }}</textarea>
                                    @if($errors->has('sale_notes'))
                                        <span class="help-block" role="alert">{{ $errors->first('sale_notes') }}</span>
                                    @endif
                                    <span class="help-block">{{ trans('cruds.vehicle.fields.sale_notes_helper') }}</span>
                                </div>
                                @include('admin.vehicles.partials.sendToWorkshop')
                                @include('admin.vehicles.partials.tradeIns')
                            </div>
                        </div>
                            </div>
                            @if($showImportProcessTab)
                                <div role="tabpanel" class="tab-pane" id="vehicle-import-adjudication">
                                    <h4>Gestão de Importados / Adjudicações</h4>
                                    <hr>
                                    @include('admin.vehicles.partials.importAdjudication')
                                </div>
                            @endif
                            <div role="tabpanel" class="tab-pane" id="vehicle-ownership-transfer">
                                @if(!\App\Support\WorkshopPrivacy::restricted() && Gate::allows('vehicle_access') && Gate::allows('sale_access') && Gate::allows('vehicle_documents_area_access'))
                                    <p><a class="btn btn-default" href="{{ route('admin.vehicles.delivery-review', $vehicle) }}">Conferir antes da entrega</a></p>
                                @endif

                                <h4>Transferência de Propriedade</h4>
                                <hr>
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="form-group {{ $errors->has('ownership_documents_ready_at') ? 'has-error' : '' }}">
                                            <input type="hidden" name="ownership_documents_ready" value="0">
                                            <div class="checkbox">
                                                <label for="ownership_documents_ready">
                                                    <input
                                                        type="checkbox"
                                                        name="ownership_documents_ready"
                                                        id="ownership_documents_ready"
                                                        value="1"
                                                        data-timestamp-target="ownership_documents_ready_at"
                                                        {{ old('ownership_documents_ready', $vehicle->ownership_documents_ready_at ? 1 : 0) ? 'checked' : '' }}
                                                    >
                                                    Documentação pronta
                                                </label>
                                            </div>
                                            <label for="ownership_documents_ready_at">Data</label>
                                            <input
                                                class="form-control"
                                                type="datetime-local"
                                                name="ownership_documents_ready_at"
                                                id="ownership_documents_ready_at"
                                                value="{{ old('ownership_documents_ready_at', optional($vehicle->ownership_documents_ready_at)->format('Y-m-d\TH:i')) }}"
                                            >
                                            @if($errors->has('ownership_documents_ready_at'))
                                                <span class="help-block" role="alert">{{ $errors->first('ownership_documents_ready_at') }}</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group {{ $errors->has('ownership_payments_completed_at') ? 'has-error' : '' }}">
                                            <input type="hidden" name="ownership_payments_completed" value="0">
                                            <div class="checkbox">
                                                <label for="ownership_payments_completed">
                                                    <input
                                                        type="checkbox"
                                                        name="ownership_payments_completed"
                                                        id="ownership_payments_completed"
                                                        value="1"
                                                        data-timestamp-target="ownership_payments_completed_at"
                                                        {{ old('ownership_payments_completed', $vehicle->ownership_payments_completed_at ? 1 : 0) ? 'checked' : '' }}
                                                    >
                                                    Pagamentos efetuados
                                                </label>
                                            </div>
                                            <label for="ownership_payments_completed_at">Data</label>
                                            <input
                                                class="form-control"
                                                type="datetime-local"
                                                name="ownership_payments_completed_at"
                                                id="ownership_payments_completed_at"
                                                value="{{ old('ownership_payments_completed_at', optional($vehicle->ownership_payments_completed_at)->format('Y-m-d\TH:i')) }}"
                                            >
                                            @if($errors->has('ownership_payments_completed_at'))
                                                <span class="help-block" role="alert">{{ $errors->first('ownership_payments_completed_at') }}</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group {{ $errors->has('ownership_rafael_authorized_at') ? 'has-error' : '' }}">
                                            <input type="hidden" name="ownership_rafael_authorized" value="0">
                                            <div class="checkbox">
                                                <label for="ownership_rafael_authorized">
                                                    <input
                                                        type="checkbox"
                                                        name="ownership_rafael_authorized"
                                                        id="ownership_rafael_authorized"
                                                        value="1"
                                                        data-timestamp-target="ownership_rafael_authorized_at"
                                                        {{ old('ownership_rafael_authorized', $vehicle->ownership_rafael_authorized_at ? 1 : 0) ? 'checked' : '' }}
                                                    >
                                                    Autorização do Rafael
                                                </label>
                                            </div>
                                            <label for="ownership_rafael_authorized_at">Data</label>
                                            <input
                                                class="form-control"
                                                type="datetime-local"
                                                name="ownership_rafael_authorized_at"
                                                id="ownership_rafael_authorized_at"
                                                value="{{ old('ownership_rafael_authorized_at', optional($vehicle->ownership_rafael_authorized_at)->format('Y-m-d\TH:i')) }}"
                                            >
                                            @if($errors->has('ownership_rafael_authorized_at'))
                                                <span class="help-block" role="alert">{{ $errors->first('ownership_rafael_authorized_at') }}</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group {{ $errors->has('ownership_transfer_proof') ? 'has-error' : '' }}">
                                            <label for="ownership_transfer_proof-dropzone">Comprovativo da transferência</label>
                                            <div class="needsclick dropzone" id="ownership_transfer_proof-dropzone"></div>
                                            @if($errors->has('ownership_transfer_proof'))
                                                <span class="help-block" role="alert">{{ $errors->first('ownership_transfer_proof') }}</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group {{ $errors->has('ownership_rafael_authorization_proof') ? 'has-error' : '' }}">
                                            <label for="ownership_rafael_authorization_proof-dropzone">Comprovativo da autorização do Rafael</label>
                                            <div class="needsclick dropzone" id="ownership_rafael_authorization_proof-dropzone"></div>
                                            @if($errors->has('ownership_rafael_authorization_proof'))
                                                <span class="help-block" role="alert">{{ $errors->first('ownership_rafael_authorization_proof') }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>

                    @if($showWorkshopSection)
                        <div class="panel panel-default">
                            <div class="panel-heading">
                                Oficina
                            </div>
                            <div class="panel-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <h5><strong>Checklist</strong></h5>
                                        <div class="checkbox">
                                            <label style="font-weight: 400">
                                                <input type="checkbox" disabled {{ $vehicle->vehicle_manuals ? 'checked' : '' }}>
                                                {{ trans('cruds.vehicle.fields.vehicle_manuals') }}
                                            </label>
                                        </div>
                                        <div class="checkbox">
                                            <label style="font-weight: 400">
                                                <input type="checkbox" disabled {{ $vehicle->cables ? 'checked' : '' }}>
                                                {{ trans('cruds.vehicle.fields.cables') }}
                                            </label>
                                        </div>
                                        <div class="checkbox">
                                            <label style="font-weight: 400">
                                                <input type="checkbox" disabled {{ $vehicle->cables_2 ? 'checked' : '' }}>
                                                {{ trans('cruds.vehicle.fields.cables_2') }}
                                            </label>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <h5><strong>Documentos</strong></h5>
                                        <div class="checkbox">
                                            <label style="font-weight: 400">
                                                <input type="checkbox" disabled {{ $vehicle->vehicle_ownership_title ? 'checked' : '' }}>
                                                DUA
                                            </label>
                                        </div>
                                        <div class="checkbox">
                                            <label style="font-weight: 400">
                                                <input type="checkbox" disabled {{ $vehicle->tax_identification_card ? 'checked' : '' }}>
                                                {{ trans('cruds.vehicle.fields.tax_identification_card') }}
                                            </label>
                                        </div>
                                        <div class="checkbox">
                                            <label style="font-weight: 400">
                                                <input type="checkbox" disabled {{ $vehicle->copy_of_the_citizen_card ? 'checked' : '' }}>
                                                {{ trans('cruds.vehicle.fields.copy_of_the_citizen_card') }}
                                            </label>
                                        </div>
                                        <div class="checkbox">
                                            <label style="font-weight: 400">
                                                <input type="checkbox" disabled {{ $vehicle->copy_of_the_stamp_duty_receipt ? 'checked' : '' }}>
                                                {{ trans('cruds.vehicle.fields.copy_of_the_stamp_duty_receipt') }}
                                            </label>
                                        </div>
                                        <div class="checkbox">
                                            <label style="font-weight: 400">
                                                <input type="checkbox" disabled {{ $vehicle->release_of_reservation_or_mortgage ? 'checked' : '' }}>
                                                Extinção Reserva / Hipotéca
                                            </label>
                                        </div>
                                        <div class="checkbox">
                                            <label style="font-weight: 400">
                                                <input type="checkbox" disabled {{ $vehicle->leasing_agreement ? 'checked' : '' }}>
                                                {{ trans('cruds.vehicle.fields.leasing_agreement') }}
                                            </label>
                                        </div>
                                        <div style="margin-top: 10px;">
                                            @foreach($vehicle->documents as $media)
                                                <a href="{{ $media->getUrl() }}" target="_blank">{{ trans('global.view_file') }}</a>
                                            @endforeach
                                        </div>
                                        <div style="margin-top: 5px;">
                                            @foreach($vehicle->additional_documents as $media)
                                                <a href="{{ $media->getUrl() }}" target="_blank">{{ trans('global.view_file') }}</a>
                                            @endforeach
                                        </div>
                                        <div style="margin-top: 5px;">
                                            @foreach($vehicle->pdfs as $media)
                                                <a href="{{ $media->getUrl() }}" target="_blank">{{ trans('global.view_file') }}</a>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                                <hr>
                                <h5><strong>Fotos a chegada</strong></h5>
                                <div>
                                    @foreach($vehicle->inicial as $media)
                                        <a href="{{ $media->getUrl() }}" data-lightbox="vehicle-inicial-gallery" style="display: inline-block; margin-right: 5px;">
                                            <img src="{{ $media->getUrl('thumb') }}" alt="Foto inicial da viatura">
                                        </a>
                                    @endforeach
                                </div>
                                <hr>
                                <h5><strong>Notas de venda</strong></h5>
                                <div>
                                    {!! $vehicle->sale_notes !!}
                                </div>
                            </div>
                        </div>
                    @endif
                    <button type="button" id="vehicle-floating-save-button" class="btn btn-danger floating-save-btn">
                        {{ trans('global.save') }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
@can('client_create')
    <div class="modal fade" id="quick-client-modal" tabindex="-1" role="dialog" aria-labelledby="quick-client-modal-title">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <form id="quick-client-form" method="POST" action="{{ route('admin.clients.store') }}">
                    @csrf
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">
                            <span aria-hidden="true">&times;</span>
                        </button>
                        <h4 class="modal-title" id="quick-client-modal-title">Novo cliente</h4>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-danger" id="quick-client-errors" style="display:none;"></div>
                        <div class="form-group">
                            <label class="required" for="quick_client_name">Nome</label>
                            <input class="form-control" type="text" name="name" id="quick_client_name" required>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="quick_client_vat">NIF</label>
                                    <input class="form-control" type="text" name="vat" id="quick_client_vat">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="quick_client_phone">Telefone</label>
                                    <input class="form-control" type="text" name="phone" id="quick_client_phone">
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="quick_client_email">Email</label>
                            <input class="form-control" type="email" name="email" id="quick_client_email">
                        </div>
                        <div class="form-group">
                            <label class="required" for="quick_client_provenience_id">Proveniência</label>
                            <div class="input-group">
                                <select class="form-control select2" name="provenience_id" id="quick_client_provenience_id" required>
                                    @foreach($proveniences as $id => $entry)
                                        <option value="{{ $id }}">{{ $entry }}</option>
                                    @endforeach
                                </select>
                                <span class="input-group-btn">
                                    <button class="btn btn-default js-create-provenience" type="button" data-target="#quick_client_provenience_id">
                                        Nova
                                    </button>
                                </span>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="quick_client_address">Morada</label>
                            <input class="form-control" type="text" name="address" id="quick_client_address">
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="quick_client_location">Localidade</label>
                                    <input class="form-control" type="text" name="location" id="quick_client_location">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="quick_client_zip">Codigo postal</label>
                                    <input class="form-control" type="text" name="zip" id="quick_client_zip">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary" id="quick-client-submit">Criar cliente</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endcan
@include('admin.clients.partials.provenienceModal')
@can('vehicle_documents_area_access')
<div class="modal fade" id="document-applicability-modal" tabindex="-1" role="dialog" aria-labelledby="document-applicability-title" data-backdrop="static" data-keyboard="false">
    <div class="modal-dialog" role="document"><div class="modal-content">
        <div class="modal-header"><h4 class="modal-title" id="document-applicability-title">Aplicabilidade do documento</h4></div>
        <div class="modal-body">
            <p id="document-applicability-choice"></p>
            <label for="document-applicability-reason">Motivo (obrigatório)</label>
            <textarea id="document-applicability-reason" class="form-control" maxlength="500" rows="3"></textarea>
            <p class="help-block">A decisão fica guardada com o seu nome e a data. Não altera a receção nem os ficheiros.</p>
            <p id="document-applicability-error" class="text-danger" role="alert"></p>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
            <button type="button" class="btn btn-primary" id="save-document-applicability">Guardar decisão</button>
        </div>
    </div></div>
</div>
@endcan
@endsection

@section('scripts')
@include('admin.vehicles.partials.photoUploadRecovery')

@can('client_create')
<script>
    $(function () {
        var $quickClientForm = $('#quick-client-form');
        var $quickClientErrors = $('#quick-client-errors');
        var $quickClientSubmit = $('#quick-client-submit');
        var $clientSelect = $('#client_id');

        $quickClientForm.on('submit', function (event) {
            event.preventDefault();

            $quickClientErrors.hide().empty();
            $quickClientSubmit.prop('disabled', true);

            $.ajax({
                method: 'POST',
                url: $quickClientForm.attr('action'),
                data: $quickClientForm.serialize(),
                headers: {
                    'Accept': 'application/json'
                }
            }).done(function (client) {
                var option = new Option(client.name, client.id, true, true);
                $clientSelect.append(option).trigger('change');
                $quickClientForm[0].reset();
                $('#quick-client-modal').modal('hide');
            }).fail(function (xhr) {
                var errors = xhr.responseJSON && xhr.responseJSON.errors ? xhr.responseJSON.errors : null;
                var messages = [];

                if (errors) {
                    Object.keys(errors).forEach(function (field) {
                        messages = messages.concat(errors[field]);
                    });
                } else {
                    messages.push('Nao foi possivel criar o cliente.');
                }

                $quickClientErrors.html(messages.join('<br>')).show();
            }).always(function () {
                $quickClientSubmit.prop('disabled', false);
            });
        });

        $('#quick-client-modal').on('hidden.bs.modal', function () {
            $quickClientErrors.hide().empty();
        });

    });
</script>
@endcan

@stack('scripts')

<script>
    $(function () {
        $('#vehicle-floating-save-button').on('click', function (event) {
            event.preventDefault();
            event.stopPropagation();

            var form = document.getElementById('vehicle-edit-form');
            if (!form) {
                return;
            }

            if (form.checkValidity && !form.checkValidity()) {
                var invalidField = form.querySelector(':invalid');
                if (invalidField) {
                    var tabPane = invalidField.closest('.tab-pane');
                    if (tabPane && tabPane.id) {
                        var tabLink = document.querySelector('a[data-toggle="tab"][href="#' + tabPane.id + '"]');
                        if (tabLink && window.jQuery) {
                            $(tabLink).tab('show');
                        }
                    }

                    var collapsedPanel = invalidField.closest('.panel-collapse.collapse');
                    if (collapsedPanel && window.jQuery) {
                        $(collapsedPanel).collapse('show');
                    }

                    window.setTimeout(function () {
                        invalidField.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        invalidField.focus();
                        if (invalidField.reportValidity) {
                            invalidField.reportValidity();
                        }
                    }, 200);

                    if (window.showVehicleAjaxAlert) {
                        var label = form.querySelector('label[for="' + invalidField.id + '"]');
                        var fieldName = label ? label.textContent.trim() : 'um campo obrigatório';
                        window.showVehicleAjaxAlert('warning', 'Preencha ' + fieldName + ' antes de gravar.');
                    }
                }
                return;
            }

            var submitEvent = new Event('submit', {
                bubbles: true,
                cancelable: true
            });

            if (form.dispatchEvent(submitEvent)) {
                HTMLFormElement.prototype.submit.call(form);
            }
        });

        $('#create-trade-in-button').on('click', function () {
            if (!confirm('Criar retoma e criar uma nova viatura em stock?')) {
                return;
            }

            var form = document.getElementById('vehicle-trade-in-create-form');

            if (!form) {
                return;
            }

            $('#create_trade_in_confirmed').val('1');

            if (form.reportValidity && !form.reportValidity()) {
                $('#create_trade_in_confirmed').val('0');
                return;
            }

            if (form.requestSubmit) {
                form.requestSubmit();
            } else {
                form.submit();
            }
        });

        $('#vehicle-trade-in-create-form').on('submit', function () {
            setTimeout(function () {
                $('#create_trade_in_confirmed').val('0');
            }, 0);
        });
    });
</script>

<script>
    $(function () {
        $('#create-financial-institution').on('click', function () {
            var name = window.prompt('Nome da financeira');

            if (!name) {
                return;
            }

            $.ajax({
                method: 'POST',
                url: '{{ route('admin.financial-institutions.store') }}',
                data: {
                    _token: '{{ csrf_token() }}',
                    name: name
                },
                headers: {
                    'Accept': 'application/json'
                }
            }).done(function (financialInstitution) {
                var option = new Option(financialInstitution.name, financialInstitution.id, true, true);
                $('#financial_institution_id').append(option).trigger('change');
            }).fail(function (xhr) {
                var errors = xhr.responseJSON && xhr.responseJSON.errors ? xhr.responseJSON.errors : null;
                alert(errors && errors.name ? errors.name[0] : 'Nao foi possivel criar a financeira.');
            });
        });
    });
</script>

<script>
    var uploadedDocumentsMap = {}
    Dropzone.options.documentsDropzone = {
        url: '{{ route('admin.vehicles.storeMedia') }}',
        maxFilesize: 10, // MB
        addRemoveLinks: true,
        headers: { 'X-CSRF-TOKEN': "{{ csrf_token() }}" },
        params: { size: 10 },
        success: function (file, response) {
            $('#vehicle-edit-form').append('<input type="hidden" name="documents[]" value="' + response.name + '">')
            uploadedDocumentsMap[file.name] = response.name
        },
        removedfile: function (file) {
            file.previewElement.remove()
            var name = (typeof file.file_name !== 'undefined') ? file.file_name : uploadedDocumentsMap[file.name]
            $('#vehicle-edit-form').find('input[name="documents[]"][value="' + name + '"]').remove()
        },
        init: function () {
            @if(isset($vehicle) && $vehicle->documents)
                var files = {!! json_encode($vehicle->documents) !!}
                for (var i in files) {
                    const currentFile = files[i]
                    this.options.addedfile.call(this, currentFile)
                    currentFile.previewElement.classList.add('dz-complete')
                    currentFile.previewElement.style.cursor = 'pointer'
                    currentFile.previewElement.addEventListener('click', function (e) {
                        if (e.target && e.target.classList && e.target.classList.contains('dz-remove')) {
                            return
                        }
                        window.open(currentFile.original_url, '_blank')
                    })
                    $('#vehicle-edit-form').append('<input type="hidden" name="documents[]" value="' + currentFile.file_name + '">')
                }
            @endif
        },
        error: function (file, response) {
            var message = $.type(response) === 'string' ? response : response.errors.file
            file.previewElement.classList.add('dz-error')
            var nodes = file.previewElement.querySelectorAll('[data-dz-errormessage]')
            for (var i = 0; i < nodes.length; i++) { nodes[i].textContent = message }
        }
    }
</script>

<script>
    var uploadedDavMap = {}
    Dropzone.options.davDropzone = {
        url: '{{ route('admin.vehicles.storeMedia') }}',
        maxFilesize: 10,
        maxFiles: 1,
        addRemoveLinks: true,
        headers: { 'X-CSRF-TOKEN': "{{ csrf_token() }}" },
        params: { size: 10 },
        success: function (file, response) {
            $('#vehicle-edit-form').find('input[name="dav[]"]').remove()
            $('#vehicle-edit-form').append('<input type="hidden" name="dav[]" value="' + response.name + '">')
            uploadedDavMap[file.name] = response.name
        },
        removedfile: function (file) {
            file.previewElement.remove()
            var name = (typeof file.file_name !== 'undefined') ? file.file_name : uploadedDavMap[file.name]
            $('#vehicle-edit-form').find('input[name="dav[]"][value="' + name + '"]').remove()
        },
        init: function () {
            @if(isset($vehicle) && $vehicle->dav)
                var files = {!! json_encode($vehicle->dav) !!}
                for (var i in files) {
                    const currentFile = files[i]
                    this.options.addedfile.call(this, currentFile)
                    currentFile.previewElement.classList.add('dz-complete')
                    currentFile.previewElement.style.cursor = 'pointer'
                    currentFile.previewElement.addEventListener('click', function (e) {
                        if (e.target && e.target.classList && e.target.classList.contains('dz-remove')) return
                        window.open(currentFile.original_url, '_blank')
                    })
                    $('#vehicle-edit-form').append('<input type="hidden" name="dav[]" value="' + currentFile.file_name + '">')
                }
            @endif
        },
        error: function (file, response) {
            var message = $.type(response) === 'string' ? response : response.errors.file
            file.previewElement.classList.add('dz-error')
            var nodes = file.previewElement.querySelectorAll('[data-dz-errormessage]')
            for (var i = 0; i < nodes.length; i++) nodes[i].textContent = message
        }
    }
</script>

<script>
    var uploadedAdditionalDocumentsMap = {}
    Dropzone.options.additionalDocumentsDropzone = {
        url: '{{ route('admin.vehicles.storeMedia') }}',
        maxFilesize: 10, // MB
        addRemoveLinks: true,
        headers: { 'X-CSRF-TOKEN': "{{ csrf_token() }}" },
        params: { size: 10 },
        success: function (file, response) {
            $('#vehicle-edit-form').append('<input type="hidden" name="additional_documents[]" value="' + response.name + '">')
            uploadedAdditionalDocumentsMap[file.name] = response.name
        },
        removedfile: function (file) {
            file.previewElement.remove()
            var name = (typeof file.file_name !== 'undefined') ? file.file_name : uploadedAdditionalDocumentsMap[file.name]
            $('#vehicle-edit-form').find('input[name="additional_documents[]"][value="' + name + '"]').remove()
        },
        init: function () {
            @if(isset($vehicle) && $vehicle->additional_documents)
                var files = {!! json_encode($vehicle->additional_documents) !!}
                for (var i in files) {
                    const currentFile = files[i]
                    this.options.addedfile.call(this, currentFile)
                    currentFile.previewElement.classList.add('dz-complete')
                    currentFile.previewElement.style.cursor = 'pointer'
                    currentFile.previewElement.addEventListener('click', function (e) {
                        if (e.target && e.target.classList && e.target.classList.contains('dz-remove')) {
                            return
                        }
                        window.open(currentFile.original_url, '_blank')
                    })
                    $('#vehicle-edit-form').append('<input type="hidden" name="additional_documents[]" value="' + currentFile.file_name + '">')
                }
            @endif
        },
        error: function (file, response) {
            var message = $.type(response) === 'string' ? response : response.errors.file
            file.previewElement.classList.add('dz-error')
            var nodes = file.previewElement.querySelectorAll('[data-dz-errormessage]')
            for (var i = 0; i < nodes.length; i++) { nodes[i].textContent = message }
        }
    }
</script>

<script>
    (function () {
        const masterCheckbox = document.getElementById('has_all_documents_toggle');
        if (!masterCheckbox) return;

        const documentFieldIds = [
            'purchase_and_sale_agreement',
            'copy_of_the_citizen_card',
            'tax_identification_card',
            'copy_of_the_stamp_duty_receipt',
            'vehicle_ownership_title',
            'release_of_reservation_or_mortgage',
            'leasing_agreement'
        ];

        const documentCheckboxes = documentFieldIds
            .map(function (id) { return document.getElementById(id); })
            .filter(function (el) { return !!el; });

        function syncMasterFromDocuments() {
            if (documentCheckboxes.length === 0) return;
            masterCheckbox.checked = documentCheckboxes.every(function (checkbox) { return checkbox.checked; });
        }

        masterCheckbox.addEventListener('change', function () {
            documentCheckboxes.forEach(function (checkbox) {
                const decision = document.querySelector('[data-applicability="' + checkbox.id + '"]');
                if (!decision || decision.dataset.dispensed !== '1') checkbox.checked = masterCheckbox.checked;
            });
            syncMasterFromDocuments();
        });

        documentCheckboxes.forEach(function (checkbox) {
            checkbox.addEventListener('change', syncMasterFromDocuments);
        });

        syncMasterFromDocuments();
    })();
</script>

<script>
    window.vehicleEditCkEditors = window.vehicleEditCkEditors || [];
    $(document).ready(function () {
        function SimpleUploadAdapter(editor) {
            editor.plugins.get('FileRepository').createUploadAdapter = function(loader) {
                return {
                    upload: function() {
                        return loader.file.then(function (file) {
                            return new Promise(function(resolve, reject) {
                                var xhr = new XMLHttpRequest();
                                xhr.open('POST', '{{ route('admin.vehicles.storeCKEditorImages') }}', true);
                                xhr.setRequestHeader('x-csrf-token', window._token);
                                xhr.setRequestHeader('Accept', 'application/json');
                                xhr.responseType = 'json';

                                var genericErrorText = `Couldn't upload file: ${ file.name }.`;
                                xhr.addEventListener('error', function() { reject(genericErrorText) });
                                xhr.addEventListener('abort', function() { reject() });
                                xhr.addEventListener('load', function() {
                                    var response = xhr.response;
                                    if (!response || xhr.status !== 201) {
                                        return reject(response && response.message
                                            ? `${genericErrorText}\n${xhr.status} ${response.message}`
                                            : `${genericErrorText}\n ${xhr.status} ${xhr.statusText}`);
                                    }
                                    $('#vehicle-edit-form').append('<input type="hidden" name="ck-media[]" value="' + response.id + '">');
                                    resolve({ default: response.url });
                                });

                                if (xhr.upload) {
                                    xhr.upload.addEventListener('progress', function(e) {
                                        if (e.lengthComputable) {
                                            loader.uploadTotal = e.total;
                                            loader.uploaded = e.loaded;
                                        }
                                    });
                                }

                                var data = new FormData();
                                data.append('upload', file);
                                data.append('crud_id', '{{ $vehicle->id ?? 0 }}');
                                xhr.send(data);
                            });
                        })
                    }
                };
            }
        }

        var allEditors = document.querySelectorAll('.ckeditor');
        for (var i = 0; i < allEditors.length; ++i) {
            ClassicEditor
                .create(allEditors[i], { extraPlugins: [SimpleUploadAdapter] })
                .then(function (editor) {
                    window.vehicleEditCkEditors.push(editor);
                });
        }
    });
</script>

<link href="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.4/css/lightbox.min.css" rel="stylesheet">
<script src="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.4/js/lightbox.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/Sortable/1.15.2/Sortable.min.js"></script>

<script>
    var photosSortable = null

    function getPhotoFileName(file) {
        return (typeof file.file_name !== 'undefined') ? file.file_name : file.uploadedPhotoName
    }

    function refreshCoverPhotoBadge() {
        $('#photos-dropzone .dz-preview').removeClass('is-cover-photo')
        $('#photos-dropzone .dz-preview[data-photo-name]').first().addClass('is-cover-photo')
    }

    function syncPhotoInputsOrder() {
        $('#vehicle-edit-form').find('input[name="photos[]"]').remove()

        $('#photos-dropzone .dz-preview[data-photo-name]').each(function () {
            $('#vehicle-edit-form').append('<input type="hidden" name="photos[]" value="' + this.dataset.photoName + '">')
        })

        refreshCoverPhotoBadge()
    }

    function setupPhotosSorting() {
        var dropzone = document.getElementById('photos-dropzone')
        if (!dropzone || typeof Sortable === 'undefined' || photosSortable) {
            return
        }

        photosSortable = Sortable.create(dropzone, {
            draggable: '.dz-preview',
            filter: '.dz-remove',
            ghostClass: 'sortable-ghost',
            onEnd: syncPhotoInputsOrder
        })
    }

    Dropzone.options.photosDropzone = {
        url: '{{ route('admin.vehicles.storeMedia') }}',
        maxFilesize: 10,
        acceptedFiles: '.jpeg,.jpg,.png,.gif',
        addRemoveLinks: true,
        headers: { 'X-CSRF-TOKEN': "{{ csrf_token() }}" },
        params: { size: 10, width: 4096, height: 4096 },
        success: function (file, response) {
            if (!VehiclePhotoUploads.validResponse(this, file, response)) return
            file.uploadedPhotoName = response.name
            if (file.previewElement) {
                file.previewElement.dataset.photoName = response.name
            }
            setupPhotosSorting()
            syncPhotoInputsOrder()
        },
        removedfile: function (file) {
            file.previewElement.remove()
            syncPhotoInputsOrder()
        },
        init: function () {
            VehiclePhotoUploads.attach(this)
            setupPhotosSorting()

            @if(isset($vehicle) && $vehicle->photos)
                var files = {!! json_encode($vehicle->photos) !!}
                for (var i in files) {
                    var file = files[i];
                    this.options.addedfile.call(this, file)
                    this.options.thumbnail.call(this, file, file.preview ?? file.preview_url)
                    file.previewElement.classList.add('dz-complete')
                    file.previewElement.dataset.photoName = file.file_name
                    const img = file.previewElement.querySelector("img");
                    if (img) {
                        img.style.cursor = "pointer";
                        const a = document.createElement('a');
                        a.href = file.original_url;
                        a.setAttribute('data-lightbox', 'gallery');
                        img.parentNode.insertBefore(a, img);
                        a.appendChild(img);
                        file.previewElement.style.cursor = "pointer";
                        file.previewElement.addEventListener('click', function (e) {
                            if (e.target && e.target.classList && e.target.classList.contains('dz-remove')) {
                                return;
                            }
                            a.click();
                        });
                    }
                }
            @endif

            syncPhotoInputsOrder()
            this.on('addedfile', function (file) {
                setupPhotosSorting()
                var fileName = getPhotoFileName(file)
                if (fileName && file.previewElement) {
                    file.previewElement.dataset.photoName = fileName
                    syncPhotoInputsOrder()
                }
            })
        },
        error: function (file, response, xhr) {
            var message = VehiclePhotoUploads.errorMessage(response, xhr)
            file.previewElement.classList.add('dz-error')
            var nodes = file.previewElement.querySelectorAll('[data-dz-errormessage]')
            for (var i = 0; i < nodes.length; i++) { nodes[i].textContent = message }
        }
    }
</script>

<script>
    var uploadedInvoiceMap = {}
    Dropzone.options.invoiceDropzone = {
        url: '{{ route('admin.vehicles.storeMedia') }}',
        maxFilesize: 10,
        addRemoveLinks: true,
        headers: { 'X-CSRF-TOKEN': "{{ csrf_token() }}" },
        params: { size: 10 },
        success: function (file, response) {
            $('#vehicle-edit-form').append('<input type="hidden" name="invoice[]" value="' + response.name + '">')
            uploadedInvoiceMap[file.name] = response.name
        },
        removedfile: function (file) {
            file.previewElement.remove()
            var name = (typeof file.file_name !== 'undefined') ? file.file_name : uploadedInvoiceMap[file.name]
            $('#vehicle-edit-form').find('input[name="invoice[]"][value="' + name + '"]').remove()
        },
        init: function () {
            @if(isset($vehicle) && $vehicle->invoice)
                var files = {!! json_encode($vehicle->invoice) !!}
                for (var i in files) {
                    const currentFile = files[i]
                    this.options.addedfile.call(this, currentFile)
                    currentFile.previewElement.classList.add('dz-complete')
                    currentFile.previewElement.style.cursor = 'pointer'
                    currentFile.previewElement.addEventListener('click', function (e) {
                        if (e.target && e.target.classList && e.target.classList.contains('dz-remove')) {
                            return
                        }
                        window.open(currentFile.original_url, '_blank')
                    })
                    $('#vehicle-edit-form').append('<input type="hidden" name="invoice[]" value="' + currentFile.file_name + '">')
                }
            @endif
        },
        error: function (file, response) {
            var message = $.type(response) === 'string' ? response : response.errors.file
            file.previewElement.classList.add('dz-error')
            var nodes = file.previewElement.querySelectorAll('[data-dz-errormessage]')
            for (var i = 0; i < nodes.length; i++) { nodes[i].textContent = message }
        }
    }
</script>

<script>
    var uploadedPdfsMap = {}
    Dropzone.options.pdfsDropzone = {
        url: '{{ route('admin.vehicles.storeMedia') }}',
        maxFilesize: 10,
        addRemoveLinks: true,
        headers: { 'X-CSRF-TOKEN': "{{ csrf_token() }}" },
        params: { size: 10 },
        success: function (file, response) {
            $('#vehicle-edit-form').append('<input type="hidden" name="pdfs[]" value="' + response.name + '">')
            uploadedPdfsMap[file.name] = response.name
        },
        removedfile: function (file) {
            file.previewElement.remove()
            var name = (typeof file.file_name !== 'undefined') ? file.file_name : uploadedPdfsMap[file.name]
            $('#vehicle-edit-form').find('input[name="pdfs[]"][value="' + name + '"]').remove()
        },
        init: function () {
            @if(isset($vehicle) && $vehicle->pdfs)
                var files = {!! json_encode($vehicle->pdfs) !!}
                for (var i in files) {
                    const currentFile = files[i]
                    this.options.addedfile.call(this, currentFile)
                    currentFile.previewElement.classList.add('dz-complete')
                    currentFile.previewElement.style.cursor = 'pointer'
                    currentFile.previewElement.addEventListener('click', function (e) {
                        if (e.target && e.target.classList && e.target.classList.contains('dz-remove')) {
                            return
                        }
                        window.open(currentFile.original_url, '_blank')
                    })
                    $('#vehicle-edit-form').append('<input type="hidden" name="pdfs[]" value="' + currentFile.file_name + '">')
                }
            @endif
        },
        error: function (file, response) {
            var message = $.type(response) === 'string' ? response : response.errors.file
            file.previewElement.classList.add('dz-error')
            var nodes = file.previewElement.querySelectorAll('[data-dz-errormessage]')
            for (var i = 0; i < nodes.length; i++) { nodes[i].textContent = message }
        }
    }
</script>

<script>
    Dropzone.options.inicialDropzone = {
        url: '{{ route('admin.vehicles.storeMedia') }}',
        maxFilesize: 10,
        acceptedFiles: '.jpeg,.jpg,.png,.gif',
        addRemoveLinks: true,
        headers: { 'X-CSRF-TOKEN': "{{ csrf_token() }}" },
        params: { size: 10, width: 4096, height: 4096 },
        success: function (file, response) {
            if (!VehiclePhotoUploads.validResponse(this, file, response)) return
            $('#vehicle-edit-form').append('<input type="hidden" name="inicial[]" value="' + response.name + '">')
            file.uploadedPhotoName = response.name
        },
        removedfile: function (file) {
            file.previewElement.remove()
            var name = (typeof file.file_name !== 'undefined') ? file.file_name : file.uploadedPhotoName
            $('#vehicle-edit-form').find('input[name="inicial[]"][value="' + name + '"]').remove()
        },
        init: function () {
            VehiclePhotoUploads.attach(this)
            @if(isset($vehicle) && $vehicle->inicial)
                var files = {!! json_encode($vehicle->inicial) !!}
                for (var i in files) {
                    var file = files[i]
                    this.options.addedfile.call(this, file)
                    this.options.thumbnail.call(this, file, file.preview ?? file.preview_url)
                    file.previewElement.classList.add('dz-complete')
                    $('#vehicle-edit-form').append('<input type="hidden" name="inicial[]" value="' + file.file_name + '">')
                    const img = file.previewElement.querySelector("img");
                    if (img) {
                        img.style.cursor = "pointer";
                        const a = document.createElement('a');
                        a.href = file.original_url;
                        a.setAttribute('data-lightbox', 'gallery');
                        img.parentNode.insertBefore(a, img);
                        a.appendChild(img);
                        file.previewElement.style.cursor = "pointer";
                        file.previewElement.addEventListener('click', function (e) {
                            if (e.target && e.target.classList && e.target.classList.contains('dz-remove')) {
                                return;
                            }
                            a.click();
                        });
                    }
                }
            @endif
        },
        error: function (file, response, xhr) {
            var message = VehiclePhotoUploads.errorMessage(response, xhr)
            file.previewElement.classList.add('dz-error')
            var nodes = file.previewElement.querySelectorAll('[data-dz-errormessage]')
            for (var i = 0; i < nodes.length; i++) { nodes[i].textContent = message }
        }
    }
</script>

<script>
    var uploadedWithdrawalAuthorizationFileMap = {}
    Dropzone.options.withdrawalAuthorizationFileDropzone = {
        url: '{{ route('admin.vehicles.storeMedia') }}',
        maxFilesize: 10,
        addRemoveLinks: true,
        headers: { 'X-CSRF-TOKEN': "{{ csrf_token() }}" },
        params: { size: 10 },
        success: function (file, response) {
            $('#vehicle-edit-form').append('<input type="hidden" name="withdrawal_authorization_file[]" value="' + response.name + '">')
            uploadedWithdrawalAuthorizationFileMap[file.name] = response.name
        },
        removedfile: function (file) {
            file.previewElement.remove()
            var name = (typeof file.file_name !== 'undefined') ? file.file_name : uploadedWithdrawalAuthorizationFileMap[file.name]
            $('#vehicle-edit-form').find('input[name="withdrawal_authorization_file[]"][value="' + name + '"]').remove()
        },
        init: function () {
            @if(isset($vehicle) && $vehicle->withdrawal_authorization_file)
                var files = {!! json_encode($vehicle->withdrawal_authorization_file) !!}
                for (var i in files) {
                    const currentFile = files[i]
                    this.options.addedfile.call(this, currentFile)
                    currentFile.previewElement.classList.add('dz-complete')
                    currentFile.previewElement.style.cursor = 'pointer'
                    currentFile.previewElement.addEventListener('click', function (e) {
                        if (e.target && e.target.classList && e.target.classList.contains('dz-remove')) {
                            return
                        }
                        window.open(currentFile.original_url, '_blank')
                    })
                    $('#vehicle-edit-form').append('<input type="hidden" name="withdrawal_authorization_file[]" value="' + currentFile.file_name + '">')
                }
            @endif
        },
        error: function (file, response) {
            var message = $.type(response) === 'string' ? response : response.errors.file
            file.previewElement.classList.add('dz-error')
            var nodes = file.previewElement.querySelectorAll('[data-dz-errormessage]')
            for (var i = 0; i < nodes.length; i++) { nodes[i].textContent = message }
        }
    }
</script>

{{-- *********************
     TOTAL FINAL & SALDO (parser robusto)
     ********************* --}}
<script>
    /**
     * Converte strings com vírgula/ponto e separadores de milhar numa float correta.
     * Exemplos aceites: "5.250", "5,250", "5 250", "5.250,75", "5,250.75", "100,00", "100.00", "10000"
     */
    function toFloatSafe(input) {
        if (input == null) return 0;
        let s = String(input).trim();

        if (s === '') return 0;

        // remove espaços e símbolos (mantém dígitos, vírgula e ponto)
        s = s.replace(/[^\d.,-]/g, '');

        const hasDot = s.indexOf('.') !== -1;
        const hasComma = s.indexOf(',') !== -1;

        if (hasDot && hasComma) {
            // se tem os dois, o separador decimal é o que aparece por último
            const lastDot = s.lastIndexOf('.');
            const lastComma = s.lastIndexOf(',');
            if (lastComma > lastDot) {
                // vírgula como decimal -> remove pontos (milhar), troca vírgula por ponto
                s = s.replace(/\./g, '').replace(',', '.');
            } else {
                // ponto como decimal -> remove vírgulas (milhar)
                s = s.replace(/,/g, '');
            }
        } else if (hasComma && !hasDot) {
            // só vírgula -> se houver 1-2 dígitos após a vírgula, tratamos como decimal
            const parts = s.split(',');
            if (parts.length === 2 && parts[1].length <= 2) {
                s = parts[0].replace(/\./g, '') + '.' + parts[1];
            } else {
                // caso "5,250" (milhar com vírgula) -> remove vírgulas
                s = s.replace(/,/g, '');
            }
        } else {
            // só ponto ou nenhum -> remove separadores de milhar estilo "10.000"
            // mas mantém o último ponto como decimal (caso "100.50")
            const matches = s.match(/\./g);
            if (matches && matches.length > 1) {
                const last = s.lastIndexOf('.');
                s = s.replace(/\./g, '');
                // reintroduz o ponto decimal na última posição
                s = s.slice(0, last - (matches.length - 1)) + '.' + s.slice(last - (matches.length - 1));
            }
        }

        const n = parseFloat(s);
        return isNaN(n) ? 0 : n;
    }

    function fmtEUR(num) {
        return (Number(num) || 0).toLocaleString('pt-PT', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function getFinalTotalFromInputs() {
        const pvp            = toFloatSafe(document.getElementById('pvp')?.value);
        const sales_iuc      = toFloatSafe(document.getElementById('sales_iuc')?.value);
        const sales_tow      = toFloatSafe(document.getElementById('sales_tow')?.value);
        const sales_transfer = toFloatSafe(document.getElementById('sales_transfer')?.value);
        const sales_others   = toFloatSafe(document.getElementById('sales_others')?.value);
        return pvp + sales_iuc + sales_tow + sales_transfer + sales_others;
    }

    function calcTotalPaidFromClientTable() {
        // 1) preferimos linhas com data-total-raw
        let rows = document.querySelectorAll('#table-department-3 tbody tr[data-total-raw]');
        if (rows.length > 0) {
            let sum = 0;
            rows.forEach(tr => sum += toFloatSafe(tr.getAttribute('data-total-raw')));
            return sum;
        }
        // 2) fallback: 3ª coluna com "1.234,56 €"
        rows = document.querySelectorAll('#table-department-3 tbody tr');
        let total = 0;
        rows.forEach(tr => {
            const td = tr.querySelector('td:nth-child(3)');
            if (td) total += toFloatSafe(td.textContent);
        });
        return total;
    }

    function setFinalTotalAndBalance() {
        const finalTotal = getFinalTotalFromInputs();

        const finalTotalInput = document.getElementById('final_total');
        if (finalTotalInput) {
            finalTotalInput.value = fmtEUR(finalTotal) + ' €';
        }

        const totalPaid = calcTotalPaidFromClientTable();
        const balanceInput = document.getElementById('balance-3');
        if (balanceInput) {
            const balance = finalTotal - totalPaid;
            balanceInput.value = fmtEUR(balance) + ' €';
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        ['pvp','sales_iuc','sales_tow','sales_transfer','sales_others'].forEach(id => {
            const el = document.getElementById(id);
            if (el) {
                el.addEventListener('input', setFinalTotalAndBalance);
                el.addEventListener('change', setFinalTotalAndBalance);
            }
        });
        setFinalTotalAndBalance();
    });
</script>

{{-- *********************
     PAGAMENTOS (CRUD) — sem alterações, mas recalcula saldo no fim
     ********************* --}}
<script>
    (function () {
        const form = document.getElementById('vehicle-edit-form');
        if (!form) return;

        if (['#vehicle-documents', '#vehicle-preparation-sale', '#vehicle-ownership-transfer'].includes(window.location.hash)) {
            $('a[href="' + window.location.hash + '"][data-toggle="tab"]').tab('show');
        }

        const submitButtons = Array.from(document.querySelectorAll('button[type="submit"][form="vehicle-edit-form"], #vehicle-edit-form button[type="submit"], #vehicle-floating-save-button'));
        let isSubmitting = false;

        function parseLocaleNumber(value) {
            if (value === null || typeof value === 'undefined') return 0;
            let normalized = String(value).trim().replace(/[^\d,.\-]/g, '');
            if (normalized === '') return 0;

            const hasComma = normalized.includes(',');
            const hasDot = normalized.includes('.');

            if (hasComma && hasDot) {
                if (normalized.lastIndexOf(',') > normalized.lastIndexOf('.')) {
                    normalized = normalized.replace(/\./g, '').replace(',', '.');
                } else {
                    normalized = normalized.replace(/,/g, '');
                }
            } else if (hasComma) {
                normalized = normalized.replace(/\./g, '').replace(',', '.');
            } else if (hasDot) {
                const matches = normalized.match(/\./g);
                if (matches && matches.length > 1) {
                    const lastDotIndex = normalized.lastIndexOf('.');
                    const digits = normalized.replace(/\./g, '');
                    const decimalDigits = normalized.length - lastDotIndex - 1;
                    normalized = digits.slice(0, digits.length - decimalDigits) + '.' + digits.slice(digits.length - decimalDigits);
                }
            }

            const parsed = parseFloat(normalized);
            return Number.isFinite(parsed) ? parsed : 0;
        }

        function formatLocaleNumber(value) {
            return new Intl.NumberFormat('pt-PT', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }).format(value || 0);
        }

        function getBaseTotal(elementId) {
            const el = document.getElementById(elementId);
            if (!el) return 0;

            if (el.dataset.baseTotal) {
                return parseLocaleNumber(el.dataset.baseTotal);
            }

            return parseLocaleNumber(el.textContent);
        }

        function refreshAcquisitionExpensesTotal() {
            const purchasePrice = parseLocaleNumber(document.getElementById('purchase_price')?.value);
            const purchaseVatValue = parseLocaleNumber(document.getElementById('purchase_vat_value')?.value);
            const iucPrice = parseLocaleNumber(document.getElementById('iuc_price')?.value);
            const commission = parseLocaleNumber(document.getElementById('commission')?.value);
            const towPrice = parseLocaleNumber(document.getElementById('tow_price')?.value);
            const genericBaseTotal = getBaseTotal('generic-payments-total');
            const genericDraft = parseLocaleNumber(document.getElementById('generic_payment_amount')?.value);
            const total = purchasePrice + purchaseVatValue + iucPrice + commission + towPrice + genericBaseTotal + genericDraft;

            const totalEl = document.getElementById('acquisition-expenses-total');
            if (totalEl) {
                totalEl.textContent = formatLocaleNumber(total);
            }
        }

        function setLoadingState(loading) {
            submitButtons.forEach(function (button) {
                button.disabled = loading;
                if (button.classList.contains('floating-save-btn')) {
                    button.classList.toggle('is-loading', loading);
                }
            });
        }

        function showAjaxAlert(type, message) {
            const existing = document.getElementById('vehicle-ajax-alert');
            if (existing) existing.remove();

            const alert = document.createElement('div');
            alert.id = 'vehicle-ajax-alert';
            alert.className = 'alert alert-' + type;
            alert.style.position = 'fixed';
            alert.style.right = '24px';
            alert.style.bottom = '86px';
            alert.style.zIndex = '1200';
            alert.style.maxWidth = '420px';
            alert.style.boxShadow = '0 6px 18px rgba(0,0,0,.2)';
            alert.textContent = message;
            document.body.appendChild(alert);

            setTimeout(function () {
                if (alert && alert.parentNode) {
                    alert.parentNode.removeChild(alert);
                }
            }, 3500);
        }

        let applicabilitySaving = false;
        let applicabilityChoice = null;
        $(document).on('click', '.js-document-applicability', function () {
            if (isSubmitting || applicabilitySaving || documentSaves.size) return;
            applicabilityChoice = {url: this.dataset.url, status: this.dataset.status, revision: this.dataset.revision};
            $('#document-applicability-choice').text(this.dataset.label + ' — ' + this.textContent.trim());
            $('#document-applicability-reason').val('');
            $('#document-applicability-error').text('');
            $('#document-applicability-modal').modal('show');
        });
        $('#save-document-applicability').on('click', function () {
            if (!applicabilityChoice || isSubmitting || applicabilitySaving) return;
            const reason = $('#document-applicability-reason').val().trim();
            if (!reason || reason.length > 500) {
                $('#document-applicability-error').text('Indique um motivo entre 1 e 500 caracteres.');
                return;
            }
            applicabilitySaving = true;
            $('#document-applicability-modal button, #document-applicability-reason').prop('disabled', true);
            $.ajax({url: applicabilityChoice.url, method: 'PATCH', data: {
                _token: form.querySelector('input[name="_token"]').value,
                status: applicabilityChoice.status, reason: reason, revision: applicabilityChoice.revision
            }}).done(function (response) {
                $('#document-summary').replaceWith(response.summary_html);
                $('.js-applicability-status').text(response.message);
                $('#document-applicability-modal').modal('hide');
            }).fail(function (xhr) {
                $('#document-applicability-error').text(xhr.responseJSON && xhr.responseJSON.message
                    ? xhr.responseJSON.message : 'Não foi possível guardar. Tente novamente.');
            }).always(function () {
                applicabilitySaving = false;
                $('#document-applicability-modal button, #document-applicability-reason').prop('disabled', false);
            });
        });

        const documentSaves = new Map();
        function documentRows() {
            return Array.from(form.querySelectorAll('[data-document-file]'));
        }
        function documentTypeDirty(row) {
            return row.querySelector('.js-document-type').value !== row.dataset.savedType;
        }
        function saveDocumentType(row) {
            if (documentSaves.has(row)) return documentSaves.get(row);
            const button = row.querySelector('.js-save-document-type');
            const select = row.querySelector('.js-document-type');
            const status = row.querySelector('.js-document-type-status');
            button.disabled = true;
            select.disabled = true;
            status.textContent = 'A guardar…';
            const request = $.ajax({
                url: button.dataset.url,
                method: 'PATCH',
                data: {
                    _token: form.querySelector('input[name="_token"]').value,
                    type: select.value,
                    reason: row.querySelector('.js-document-reason').value,
                    revision: row.dataset.revision
                }
            }).done(function (response) {
                row.dataset.revision = response.revision;
                row.dataset.savedType = response.type;
                select.value = response.type;
                row.querySelector('.js-document-reason').value = '';
                status.textContent = response.message;
                $('#document-summary').replaceWith(response.summary_html);
            }).fail(function (xhr) {
                status.textContent = xhr.responseJSON && xhr.responseJSON.message
                    ? xhr.responseJSON.message : 'Não foi possível guardar o tipo. Tente novamente.';
            }).always(function () {
                documentSaves.delete(row);
                button.disabled = isSubmitting;
                select.disabled = isSubmitting;
            });
            documentSaves.set(row, request);
            return request;
        }
        $(document).on('click', '.js-save-document-type', function () {
            if (!isSubmitting && !applicabilitySaving) saveDocumentType(this.closest('[data-document-file]'));
        });
        $(document).on('change', '.js-document-type', function () {
            const row = this.closest('[data-document-file]');
            row.querySelector('.js-document-type-status').textContent = documentTypeDirty(row)
                ? 'Por guardar — use Guardar tipo ou Gravar a ficha.' : '';
        });

        function refreshPaymentsPanels() {
            return $.get(window.location.href).done(function (html) {
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');
                const panelIds = ['acquisition-expenses-panel', 'supplier-payments-panel', 'generic-payments-panel', 'client-payments-panel', 'document-summary', 'document-classification'];

                panelIds.forEach(function (panelId) {
                    const currentPanel = document.getElementById(panelId);
                    const freshPanel = doc.getElementById(panelId);
                    if (panelId === 'document-summary' && applicabilitySaving) return;
                    if (panelId === 'document-classification' && (documentSaves.size || documentRows().some(documentTypeDirty))) return;
                    if (currentPanel && freshPanel) {
                        currentPanel.innerHTML = freshPanel.innerHTML;
                    }
                });

                if (typeof setFinalTotalAndBalance === 'function') {
                    setFinalTotalAndBalance();
                }

                refreshAcquisitionExpensesTotal();
            });
        }

        function clearPaymentEntryFields() {
            const inputIds = [
                'supplier_payment_date',
                'supplier_payment_amount',
                'supplier_payment_method_id',
                'supplier_payment_proof',
                'generic_payment_expense_label',
                'generic_payment_date',
                'generic_payment_amount',
                'generic_payment_method_id',
                'generic_payment_proof',
                'client_payment_date',
                'client_payment_amount',
                'client_payment_method_id',
                'client_payment_proof'
            ];

            inputIds.forEach(function (id) {
                const el = document.getElementById(id);
                if (!el) return;

                if (el.tagName === 'SELECT') {
                    el.selectedIndex = 0;
                    if (window.jQuery && $(el).hasClass('select2-hidden-accessible')) {
                        $(el).trigger('change');
                    }
                } else {
                    el.value = '';
                }
            });
        }

        window.showVehicleAjaxAlert = showAjaxAlert;
        window.refreshVehiclePaymentsPanels = refreshPaymentsPanels;

        ['purchase_price', 'purchase_vat_value', 'iuc_price', 'commission', 'tow_price', 'generic_payment_amount'].forEach(function (id) {
            const input = document.getElementById(id);
            if (!input) return;

            input.addEventListener('input', refreshAcquisitionExpensesTotal);
            input.addEventListener('change', refreshAcquisitionExpensesTotal);
        });

        refreshAcquisitionExpensesTotal();

        form.addEventListener('submit', async function (event) {
            event.preventDefault();
            if (isSubmitting) return;
            if (applicabilitySaving) {
                showAjaxAlert('warning', 'Aguarde a gravação da decisão documental.');
                return;
            }
            const photoProblem = VehiclePhotoUploads.blockReason();
            if (photoProblem) {
                showAjaxAlert('warning', photoProblem);
                return;
            }

            isSubmitting = true;
            setLoadingState(true);

            if (window.vehicleEditCkEditors && window.vehicleEditCkEditors.length > 0) {
                window.vehicleEditCkEditors.forEach(function (editor) {
                    if (editor && editor.sourceElement) {
                        editor.sourceElement.value = editor.getData();
                    }
                });
            }

            // Save pending document choices before the form refresh can replace them.
            documentRows().forEach(function (row) {
                row.querySelector('.js-document-type').disabled = true;
                row.querySelector('.js-save-document-type').disabled = true;
            });
            try {
                for (const row of documentRows()) {
                    if (documentSaves.has(row) || documentTypeDirty(row)) await saveDocumentType(row);
                }
            } catch (error) {
                isSubmitting = false;
                setLoadingState(false);
                documentRows().forEach(function (row) {
                    row.querySelector('.js-document-type').disabled = false;
                    row.querySelector('.js-save-document-type').disabled = false;
                });
                showAjaxAlert('danger', 'Não foi possível guardar todos os tipos. A ficha não foi gravada. Confira a mensagem junto ao anexo; as escolhas continuam no ecrã.');
                return;
            }
            const formData = new FormData(form);

            $.ajax({
                url: form.action,
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            }).then(function (response) {
                showAjaxAlert('success', response.message || 'Atualizado com sucesso');
                const companyLabels = @json(\App\Models\Vehicle::DESTINATION_COMPANIES);
                $('#vehicle-summary-destination-company').text(companyLabels[formData.get('destination_company')] || 'Por confirmar');
                clearPaymentEntryFields();
                refreshAcquisitionExpensesTotal();
                return refreshPaymentsPanels();
            }).fail(function (xhr) {
                let message = 'Ocorreu um erro ao gravar.';

                if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                    const firstKey = Object.keys(xhr.responseJSON.errors)[0];
                    if (firstKey && xhr.responseJSON.errors[firstKey] && xhr.responseJSON.errors[firstKey][0]) {
                        message = xhr.responseJSON.errors[firstKey][0];
                    }
                } else if (xhr.responseJSON && xhr.responseJSON.message) {
                    message = xhr.responseJSON.message;
                }

                showAjaxAlert('danger', message);
            }).always(function () {
                isSubmitting = false;
                setLoadingState(false);
                documentRows().forEach(function (row) {
                    row.querySelector('.js-document-type').disabled = false;
                    row.querySelector('.js-save-document-type').disabled = false;
                });
            });
        });

        document.addEventListener('click', function (event) {
            const target = event.target.closest('.js-delete-payment');
            if (!target) return;

            event.preventDefault();

            const deleteUrl = target.getAttribute('data-delete-url');
            if (!deleteUrl) return;

            if (!confirm('Tens a certeza que queres eliminar este pagamento?')) {
                return;
            }

            $.ajax({
                url: deleteUrl,
                method: 'POST',
                data: { _method: 'DELETE' },
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name=\"csrf-token\"]').getAttribute('content'),
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            }).done(function (response) {
                showAjaxAlert('success', response.message || 'Pagamento removido com sucesso');
                refreshPaymentsPanels();
            }).fail(function (xhr) {
                let message = 'Não foi possível eliminar o pagamento.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    message = xhr.responseJSON.message;
                }
                showAjaxAlert('danger', message);
            });
        });
    })();
</script>

<script>
    var uploadedPaymentComprovantMap = {}
    Dropzone.options.paymentComprovantDropzone = {
        url: '{{ route('admin.vehicles.storeMedia') }}',
        maxFilesize: 10,
        addRemoveLinks: true,
        headers: { 'X-CSRF-TOKEN': "{{ csrf_token() }}" },
        params: { size: 10 },
        success: function (file, response) {
            $('#vehicle-edit-form').append('<input type="hidden" name="payment_comprovant[]" value="' + response.name + '">')
            uploadedPaymentComprovantMap[file.name] = response.name
        },
        removedfile: function (file) {
            file.previewElement.remove()
            var name = (typeof file.file_name !== 'undefined') ? file.file_name : uploadedPaymentComprovantMap[file.name]
            $('#vehicle-edit-form').find('input[name="payment_comprovant[]"][value="' + name + '"]').remove()
        },
        init: function () {
            @if(isset($vehicle) && $vehicle->payment_comprovant)
                var files = {!! json_encode($vehicle->payment_comprovant) !!}
                for (var i in files) {
                    const currentFile = files[i]
                    this.options.addedfile.call(this, currentFile)
                    currentFile.previewElement.classList.add('dz-complete')
                    currentFile.previewElement.style.cursor = 'pointer'
                    currentFile.previewElement.addEventListener('click', function (e) {
                        if (e.target && e.target.classList && e.target.classList.contains('dz-remove')) {
                            return
                        }
                        window.open(currentFile.original_url, '_blank')
                    })
                    $('#vehicle-edit-form').append('<input type="hidden" name="payment_comprovant[]" value="' + currentFile.file_name + '">')
                }
            @endif
        },
        error: function (file, response) {
            var message = $.type(response) === 'string' ? response : response.errors.file
            file.previewElement.classList.add('dz-error')
            var nodes = file.previewElement.querySelectorAll('[data-dz-errormessage]')
            for (var i = 0; i < nodes.length; i++) { nodes[i].textContent = message }
        }
    }
</script>

<script>
    (function () {
        function currentLocalTimestamp() {
            var now = new Date()
            var offset = now.getTimezoneOffset()
            var localNow = new Date(now.getTime() - (offset * 60000))

            return localNow.toISOString().slice(0, 16)
        }

        document.querySelectorAll('[data-timestamp-target]').forEach(function (checkbox) {
            var timestampInput = document.getElementById(checkbox.dataset.timestampTarget)

            if (!timestampInput) {
                return
            }

            checkbox.addEventListener('change', function () {
                if (checkbox.checked && !timestampInput.value) {
                    timestampInput.value = currentLocalTimestamp()
                }

                if (!checkbox.checked) {
                    timestampInput.value = ''
                }
            })

            timestampInput.addEventListener('change', function () {
                checkbox.checked = timestampInput.value !== ''
            })
        })
    })()
</script>

<script>
    var uploadedOwnershipTransferProofMap = {}
    Dropzone.options.ownershipTransferProofDropzone = {
        url: '{{ route('admin.vehicles.storeMedia') }}',
        maxFilesize: 10,
        addRemoveLinks: true,
        headers: { 'X-CSRF-TOKEN': "{{ csrf_token() }}" },
        params: { size: 10 },
        success: function (file, response) {
            $('#vehicle-edit-form').append('<input type="hidden" name="ownership_transfer_proof[]" value="' + response.name + '">')
            uploadedOwnershipTransferProofMap[file.name] = response.name
        },
        removedfile: function (file) {
            file.previewElement.remove()
            var name = (typeof file.file_name !== 'undefined') ? file.file_name : uploadedOwnershipTransferProofMap[file.name]
            $('#vehicle-edit-form').find('input[name="ownership_transfer_proof[]"][value="' + name + '"]').remove()
        },
        init: function () {
            @if(isset($vehicle) && $vehicle->ownership_transfer_proof)
                var files = {!! json_encode($vehicle->ownership_transfer_proof) !!}
                for (var i in files) {
                    const currentFile = files[i]
                    this.options.addedfile.call(this, currentFile)
                    currentFile.previewElement.classList.add('dz-complete')
                    currentFile.previewElement.style.cursor = 'pointer'
                    currentFile.previewElement.addEventListener('click', function (e) {
                        if (e.target && e.target.classList && e.target.classList.contains('dz-remove')) {
                            return
                        }
                        window.open(currentFile.original_url, '_blank')
                    })
                    $('#vehicle-edit-form').append('<input type="hidden" name="ownership_transfer_proof[]" value="' + currentFile.file_name + '">')
                }
            @endif
        },
        error: function (file, response) {
            var message = $.type(response) === 'string' ? response : response.errors.file
            file.previewElement.classList.add('dz-error')
            var nodes = file.previewElement.querySelectorAll('[data-dz-errormessage]')
            for (var i = 0; i < nodes.length; i++) { nodes[i].textContent = message }
        }
    }
</script>

<script>
    var uploadedOwnershipRafaelAuthorizationProofMap = {}
    Dropzone.options.ownershipRafaelAuthorizationProofDropzone = {
        url: '{{ route('admin.vehicles.storeMedia') }}',
        maxFilesize: 10,
        addRemoveLinks: true,
        headers: { 'X-CSRF-TOKEN': "{{ csrf_token() }}" },
        params: { size: 10 },
        success: function (file, response) {
            $('#vehicle-edit-form').append('<input type="hidden" name="ownership_rafael_authorization_proof[]" value="' + response.name + '">')
            uploadedOwnershipRafaelAuthorizationProofMap[file.name] = response.name
        },
        removedfile: function (file) {
            file.previewElement.remove()
            var name = (typeof file.file_name !== 'undefined') ? file.file_name : uploadedOwnershipRafaelAuthorizationProofMap[file.name]
            $('#vehicle-edit-form').find('input[name="ownership_rafael_authorization_proof[]"][value="' + name + '"]').remove()
        },
        init: function () {
            @if(isset($vehicle) && $vehicle->ownership_rafael_authorization_proof)
                var files = {!! json_encode($vehicle->ownership_rafael_authorization_proof) !!}
                for (var i in files) {
                    const currentFile = files[i]
                    this.options.addedfile.call(this, currentFile)
                    currentFile.previewElement.classList.add('dz-complete')
                    currentFile.previewElement.style.cursor = 'pointer'
                    currentFile.previewElement.addEventListener('click', function (e) {
                        if (e.target && e.target.classList && e.target.classList.contains('dz-remove')) {
                            return
                        }
                        window.open(currentFile.original_url, '_blank')
                    })
                    $('#vehicle-edit-form').append('<input type="hidden" name="ownership_rafael_authorization_proof[]" value="' + currentFile.file_name + '">')
                }
            @endif
        },
        error: function (file, response) {
            var message = $.type(response) === 'string' ? response : response.errors.file
            file.previewElement.classList.add('dz-error')
            var nodes = file.previewElement.querySelectorAll('[data-dz-errormessage]')
            for (var i = 0; i < nodes.length; i++) { nodes[i].textContent = message }
        }
    }
</script>

@endsection
