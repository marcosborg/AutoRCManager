<aside class="main-sidebar">
    <section class="sidebar">
        <ul class="sidebar-menu tree" data-widget="tree">
            <li>
                <select class="searchable-field form-control" aria-label="Pesquisar viaturas e clientes">

                </select>
            </li>
            <li>
                <a href="{{ route("admin.home") }}">
                    <i class="fas fa-fw fa-tachometer-alt">

                    </i>
                    {{ trans('global.dashboard') }}
                </a>
            </li>
            @can('account_access')
                <li class="{{ request()->is("admin/dashboard") ? "active" : "" }}">
                    <a href="{{ route("admin.dashboard") }}">
                        <i class="fa-fw fas fa-chart-line">

                        </i>
                        <span>Visao geral</span>
                    </a>
                </li>
            @endcan
            @if(auth()->check() && auth()->user()->roles->contains(fn ($role) => in_array($role->title, ['Admin', 'Adm'], true)))
                <li class="{{ request()->is("admin/cash") || request()->is("admin/cash/*") ? "active" : "" }}">
                    <a href="{{ route("admin.cash.index") }}">
                        <i class="fa-fw fas fa-wallet"></i>
                        <span>Caixa</span>
                    </a>
                </li>
            @endif
            @can('workshop_cash_access')
                <li class="{{ request()->is('admin/workshop-cash') || request()->is('admin/workshop-cash/*') ? 'active' : '' }}">
                    <a href="{{ route('admin.workshop-cash.index') }}">
                        <i class="fa-fw fas fa-money-bill"></i>
                        <span>Caixa da Oficina</span>
                    </a>
                </li>
            @endcan
            @can('user_management_access')
                <li class="treeview">
                    <a href="#">
                        <i class="fa-fw fas fa-users">

                        </i>
                        <span>{{ trans('cruds.userManagement.title') }}</span>
                        <span class="pull-right-container"><i class="fa fa-fw fa-angle-left pull-right"></i></span>
                    </a>
                    <ul class="treeview-menu">
                        @can('permission_access')
                            <li class="{{ request()->is("admin/permissions") || request()->is("admin/permissions/*") ? "active" : "" }}">
                                <a href="{{ route("admin.permissions.index") }}">
                                    <i class="fa-fw fas fa-unlock-alt">

                                    </i>
                                    <span>{{ trans('cruds.permission.title') }}</span>

                                </a>
                            </li>
                        @endcan
                        @can('role_access')
                            <li class="{{ request()->is("admin/roles") || request()->is("admin/roles/*") ? "active" : "" }}">
                                <a href="{{ route("admin.roles.index") }}">
                                    <i class="fa-fw fas fa-briefcase">

                                    </i>
                                    <span>{{ trans('cruds.role.title') }}</span>

                                </a>
                            </li>
                        @endcan
                        @can('user_access')
                            <li class="{{ request()->is("admin/users") || request()->is("admin/users/*") ? "active" : "" }}">
                                <a href="{{ route("admin.users.index") }}">
                                    <i class="fa-fw fas fa-user">

                                    </i>
                                    <span>{{ trans('cruds.user.title') }}</span>

                                </a>
                            </li>
                        @endcan
                        @can('audit_log_access')
                            <li class="{{ request()->is("admin/audit-logs") || request()->is("admin/audit-logs/*") ? "active" : "" }}">
                                <a href="{{ route("admin.audit-logs.index") }}">
                                    <i class="fa-fw fas fa-file-alt">

                                    </i>
                                    <span>{{ trans('cruds.auditLog.title') }}</span>

                                </a>
                            </li>
                        @endcan
                    </ul>
                </li>
            @endcan
            @can('setting_access')
                <li class="treeview">
                    <a href="#">
                        <i class="fa-fw fas fa-cogs">

                        </i>
                        <span>{{ trans('cruds.setting.title') }}</span>
                        <span class="pull-right-container"><i class="fa fa-fw fa-angle-left pull-right"></i></span>
                    </a>
                    <ul class="treeview-menu">
                        @if(\App\Support\RolePreview::isRealAdmin(auth()->user()))
                            <li class="{{ request()->is("admin/system-maintenance") ? "active" : "" }}">
                                <a href="{{ route("admin.system-maintenance.index") }}">
                                    <i class="fa-fw fas fa-terminal"></i>
                                    <span>Manutencao</span>
                                </a>
                            </li>
                        @endif
                        @can('import_configuration_access')
                            <li class="{{ request()->is('admin/import-configuration') ? 'active' : '' }}">
                                <a href="{{ route('admin.import-configuration.index') }}">
                                    <i class="fa-fw fas fa-file-import"></i>
                                    <span>Importados / Adjudicações</span>
                                </a>
                            </li>
                        @endcan
                        @can('country_access')
                            <li class="{{ request()->is("admin/countries") || request()->is("admin/countries/*") ? "active" : "" }}">
                                <a href="{{ route("admin.countries.index") }}">
                                    <i class="fa-fw fas fa-flag">

                                    </i>
                                    <span>{{ trans('cruds.country.title') }}</span>

                                </a>
                            </li>
                        @endcan
                        @can('brand_access')
                            <li class="{{ request()->is("admin/brands") || request()->is("admin/brands/*") ? "active" : "" }}">
                                <a href="{{ route("admin.brands.index") }}">
                                    <i class="fa-fw fas fa-circle">

                                    </i>
                                    <span>{{ trans('cruds.brand.title') }}</span>

                                </a>
                            </li>
                        @endcan
                        @can('suplier_access')
                            <li class="{{ request()->is("admin/supliers") || request()->is("admin/supliers/*") ? "active" : "" }}">
                                <a href="{{ route("admin.supliers.index") }}">
                                    <i class="fa-fw fas fa-building">

                                    </i>
                                    <span>{{ trans('cruds.suplier.title') }}</span>

                                </a>
                            </li>
                        @endcan
                        @can('payment_status_access')
                            <li class="{{ request()->is("admin/payment-statuses") || request()->is("admin/payment-statuses/*") ? "active" : "" }}">
                                <a href="{{ route("admin.payment-statuses.index") }}">
                                    <i class="fa-fw far fa-credit-card">

                                    </i>
                                    <span>{{ trans('cruds.paymentStatus.title') }}</span>

                                </a>
                            </li>
                        @endcan
                        @can('carrier_access')
                            <li class="{{ request()->is("admin/carriers") || request()->is("admin/carriers/*") ? "active" : "" }}">
                                <a href="{{ route("admin.carriers.index") }}">
                                    <i class="fa-fw fas fa-truck-moving">

                                    </i>
                                    <span>{{ trans('cruds.carrier.title') }}</span>

                                </a>
                            </li>
                        @endcan
                        @can('pickup_state_access')
                            <li class="{{ request()->is("admin/pickup-states") || request()->is("admin/pickup-states/*") ? "active" : "" }}">
                                <a href="{{ route("admin.pickup-states.index") }}">
                                    <i class="fa-fw fas fa-truck-loading">

                                    </i>
                                    <span>{{ trans('cruds.pickupState.title') }}</span>

                                </a>
                            </li>
                        @endcan
                        @can('repair_state_access')
                            <li class="{{ request()->is("admin/repair-states") || request()->is("admin/repair-states/*") ? "active" : "" }}">
                                <a href="{{ route("admin.repair-states.index") }}">
                                    <i class="fa-fw fas fa-screwdriver">

                                    </i>
                                    <span>{{ trans('cruds.repairState.title') }}</span>

                                </a>
                            </li>
                        @endcan
                        @can('workshop_state_access')
                            <li class="{{ request()->is('admin/workshop-states') ? 'active' : '' }}">
                                <a href="{{ route('admin.workshop-states.index') }}">
                                    <i class="fa-fw fas fa-warehouse"></i>
                                    <span>Estados da Oficina</span>
                                </a>
                            </li>
                        @endcan
                        @can('general_state_access')
                            <li class="{{ request()->is("admin/general-states") || request()->is("admin/general-states/*") ? "active" : "" }}">
                                <a href="{{ route("admin.general-states.index") }}">
                                    <i class="fa-fw fas fa-tasks">

                                    </i>
                                    <span>{{ trans('cruds.generalState.title') }}</span>

                                </a>
                            </li>
                        @endcan
                        @if(!\App\Support\WorkshopPrivacy::restricted() && auth()->user()->can('setting_access'))
                            <li class="{{ request()->is("admin/vehicle-state-transfers") ? "active" : "" }}">
                                <a href="{{ route("admin.vehicle-state-transfers.index") }}">
                                    <i class="fa-fw fas fa-history">

                                    </i>
                                    <span>{{ trans('cruds.vehicleStateTransfer.title') }}</span>

                                </a>
                            </li>
                        @endif
                    </ul>
                </li>
            @endcan
            @can('client_access')
                <li class="{{ request()->is("admin/clients") || request()->is("admin/clients/*") ? "active" : "" }}">
                    <a href="{{ route("admin.clients.index") }}">
                        <i class="fa-fw fas fa-user">

                        </i>
                        <span>{{ trans('cruds.client.title') }}</span>

                    </a>
                </li>
            @endcan
            @can('lead_access')
                <li class="{{ request()->is("admin/leads") || request()->is("admin/leads/*") ? "active" : "" }}">
                    <a href="{{ route("admin.leads.index") }}">
                        <i class="fa-fw fas fa-bullhorn"></i>
                        <span>Leads</span>
                    </a>
                </li>
            @endcan
            @can('ai_assistant_access')
                <li class="treeview {{ request()->is("admin/ai-assistants*") || request()->is("admin/ai-training-contents*") || request()->is("admin/chat-leads*") || request()->is("admin/chat-conversations*") ? "active menu-open" : "" }}">
                    <a href="#">
                        <i class="fa-fw fas fa-robot"></i>
                        <span>Assistente IA</span>
                        <span class="pull-right-container"><i class="fa fa-fw fa-angle-left pull-right"></i></span>
                    </a>
                    <ul class="treeview-menu">
                        <li class="{{ request()->is("admin/ai-assistants*") ? "active" : "" }}"><a href="{{ route("admin.ai-assistants.index") }}"><i class="fa-fw fas fa-user-cog"></i><span>Assistentes</span></a></li>
                        <li class="{{ request()->is("admin/ai-training-contents*") ? "active" : "" }}"><a href="{{ route("admin.ai-training-contents.index") }}"><i class="fa-fw fas fa-brain"></i><span>Treino da IA</span></a></li>
                        <li class="{{ request()->is("admin/chat-leads*") ? "active" : "" }}"><a href="{{ route("admin.chat-leads.index") }}"><i class="fa-fw fas fa-address-book"></i><span>Leads IA</span></a></li>
                        <li class="{{ request()->is("admin/chat-conversations*") ? "active" : "" }}"><a href="{{ route("admin.chat-conversations.index") }}"><i class="fa-fw fas fa-comments"></i><span>Conversas</span></a></li>
                    </ul>
                </li>
            @endcan
            @can('vehicle_access')
                <li><a href="{{ route('admin.vehicles.locations.review') }}"><i class="fa-fw fas fa-map-marker-alt"></i><span>Conferir locais</span></a></li>
                @if(\App\Http\Controllers\Admin\VehiclePriceReviewController::canView())
                    <li><a href="{{ route('admin.vehicles.prices.review') }}"><i class="fa-fw fas fa-tags"></i><span>Conferir preços</span></a></li>
                @endif
                <li class="{{ (request()->is("admin/vehicles") || request()->is("admin/vehicles/*")) && !request()->routeIs('admin.vehicles.documents.*') ? "active" : "" }}">
                    <a href="{{ route("admin.vehicles.index") }}">
                        <i class="fa-fw fas fa-car">

                        </i>
                        <span>{{ trans('cruds.vehicle.title') }}</span>

                    </a>
                </li>
                @unless(\App\Support\WorkshopPrivacy::restricted())
                @can('vehicle_documents_area_access')
                <li class="{{ request()->routeIs('admin.vehicles.documents.*') ? 'active' : '' }}">
                    <a href="{{ route('admin.vehicles.documents.review') }}">
                        <i class="fa-fw fas fa-folder-open"></i>
                        <span>Documentação</span>
                    </a>
                </li>
                @endcan
                <li class="{{ request()->is("admin/vehicles-deleted") ? "active" : "" }}">
                    <a href="{{ route("admin.vehicles.deleted") }}">
                        <i class="fa-fw fas fa-recycle"></i>
                        <span>Recuperar Viaturas</span>
                    </a>
                </li>
                @endunless
            @endcan
            @can('vehicle_consignment_access')
                <li class="{{ request()->is("admin/vehicle-consignments") || request()->is("admin/vehicle-consignments/*") ? "active" : "" }}">
                    <a href="{{ route("admin.vehicle-consignments.index") }}">
                        <i class="fa-fw fas fa-exchange-alt">

                        </i>
                        <span>{{ trans('cruds.vehicleConsignment.title') }}</span>

                    </a>
                </li>
            @endcan
            @can('vehicle_group_access')
                <li class="{{ request()->is("admin/vehicle-groups") || request()->is("admin/vehicle-groups/*") ? "active" : "" }}">
                    <a href="{{ route("admin.vehicle-groups.index") }}">
                        <i class="fa-fw fas fa-object-group">

                        </i>
                        <span>Lotes</span>

                    </a>
                </li>
            @endcan
            @can('vehicle_lot_approve')
                <li class="{{ request()->is("admin/approvals") ? "active" : "" }}">
                    <a href="{{ route("admin.approvals.index") }}">
                        <i class="fa-fw fas fa-check-circle"></i>
                        <span>Aprovacoes Rafael</span>
                    </a>
                </li>
            @endcan
            @can('vehicle_trade_in_access')
                <li class="{{ request()->is("admin/vehicle-trade-ins") || request()->is("admin/vehicle-trade-ins/*") ? "active" : "" }}">
                    <a href="{{ route('admin.vehicle-trade-ins.index', ['status' => \App\Models\VehicleTradeIn::STATUS_CONVERTED]) }}">
                        <i class="fa-fw fas fa-exchange-alt"></i>
                        <span>Retomas</span>
                    </a>
                </li>
            @endcan
            @can('sale_access')
                @php
                    $salesMenuActive = request()->is('admin/sales') || request()->is('admin/sales/*');
                    $selectedGeneralStateId = (string) request()->route('general_state_id');
                @endphp
                <li class="treeview {{ $salesMenuActive ? 'active menu-open' : '' }}">
                    <a href="#">
                        <i class="fa-fw fas fa-layer-group"></i>
                        <span>Estados</span>
                        <span class="pull-right-container"><i class="fa fa-fw fa-angle-left pull-right"></i></span>
                    </a>
                    <ul class="treeview-menu">
                        <li class="{{ $salesMenuActive && $selectedGeneralStateId === '' ? 'active' : '' }}">
                            <a href="{{ route('admin.sales.index') }}">
                                <i class="fa-fw far fa-circle"></i>
                                <span>Todos</span>
                            </a>
                        </li>
                        @can('vehicle_documents_area_access')
                            <li><a href="{{ route('admin.sales.index', ['review' => 'invoice']) }}"><i class="fa-fw far fa-file-alt"></i><span>Vendas — faturação por confirmar</span></a></li>
                        @endcan
                        @foreach (\App\Models\GeneralState::orderByRaw('COALESCE(position, 999999)')->orderBy('id')->get() as $generalState)
                            <li class="{{ $selectedGeneralStateId === (string) $generalState->id ? 'active' : '' }}">
                                <a href="{{ route('admin.sales.index', $generalState->id) }}">
                                    <i class="fa-fw fas fa-circle"></i>
                                    <span>{{ $generalState->name }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </li>
            @endcan
            @if(\Illuminate\Support\Facades\Gate::allows('repair_menu_access') || \Illuminate\Support\Facades\Gate::allows('repair_access') || \Illuminate\Support\Facades\Gate::allows('oficina_expertise_process_access') || \Illuminate\Support\Facades\Gate::allows('painting_job_access'))
                <li class="treeview">
                    <a href="#">
                        <i class="fa-fw fas fa-screwdriver">

                        </i>
                        <span>{{ trans('cruds.repairMenu.title') }}</span>
                        <span class="pull-right-container"><i class="fa fa-fw fa-angle-left pull-right"></i></span>
                    </a>
                    <ul class="treeview-menu">
                        @can('painting_job_access')
                            <li class="{{ request()->is('admin/painting-jobs') || request()->is('admin/painting-jobs/*') ? 'active' : '' }}">
                                <a href="{{ route('admin.painting-jobs.index') }}"><i class="fa-fw fas fa-paint-roller"></i><span>Pintura</span></a>
                            </li>
                        @endcan
                        @can('repair_access')
                            <li class="{{ request()->is("admin/repairs") || request()->is("admin/repairs/*") ? "active" : "" }}">
                                <a href="{{ route("admin.repairs.index") }}">
                                    <i class="fa-fw fas fa-car">

                                    </i>
                                    <span>{{ trans('cruds.repair.title') }}</span>

                                </a>
                            </li>
                            <li class="{{ request()->is('admin/repair-parts-report') ? 'active' : '' }}">
                                <a href="{{ route('admin.repair-parts-report.index') }}">
                                    <i class="fa-fw fas fa-file-invoice-dollar"></i>
                                    <span>Relatorio de pecas</span>
                                </a>
                            </li>
                        @endcan
                        @can('workshop_planning_access')
                            <li class="{{ request()->is('admin/workshop-interventions') || request()->is('admin/workshop-interventions/*') ? 'active' : '' }}">
                                <a href="{{ route('admin.workshop-interventions.index') }}"><i class="fa-fw fas fa-calendar-alt"></i><span>Planificação de intervenções</span></a>
                            </li>
                        @endcan
                        @can('workshop_state_access')
                            <li class="{{ request()->is('admin/workshop-states') ? 'active' : '' }}">
                                <a href="{{ route('admin.workshop-states.index') }}">
                                    <i class="fa-fw fas fa-warehouse"></i>
                                    <span>Estados da Oficina</span>
                                </a>
                            </li>
                        @endcan
                        @can('part_order_access')
                            <li class="{{ request()->is("admin/part-orders") || request()->is("admin/part-orders/*") ? "active" : "" }}">
                                <a href="{{ route("admin.part-orders.index") }}">
                                    <i class="fa-fw fas fa-shopping-cart"></i>
                                    <span>Encomendas de Peças</span>
                                </a>
                            </li>
                        @endcan
                        @can('repair_access')<li><a href="{{ route('admin.dismantled-parts.index') }}"><i class="fa-fw fas fa-boxes"></i><span>Inventário de peças</span></a></li>@endcan
                        @can('external_service_access')
                            <li class="{{ request()->is('admin/external-services') || request()->is('admin/external-services/*') ? 'active' : '' }}">
                                <a href="{{ route('admin.external-services.index') }}">
                                    <i class="fa-fw fas fa-tools"></i>
                                    <span>Serviços Externos</span>
                                </a>
                            </li>
                        @endcan
                        @can('oficina_expertise_process_access')
                            <li class="{{ request()->is('admin/oficina-expertise-processes') || request()->is('admin/oficina-expertise-processes/*') ? 'active' : '' }}">
                                <a href="{{ route('admin.oficina-expertise-processes.index') }}">
                                    <i class="fa-fw fas fa-clipboard-check"></i>
                                    <span>Peritagens de Oficina</span>
                                </a>
                            </li>
                        @endcan
                        @can('part_payment_access')
                            <li class="{{ request()->is("admin/part-payments") || request()->is("admin/part-payments/*") ? "active" : "" }}">
                                <a href="{{ route("admin.part-payments.index") }}">
                                    <i class="fa-fw fas fa-money-bill"></i>
                                    <span>Pagamentos de Peças</span>
                                </a>
                            </li>
                        @endcan
                        @can('part_receipt_access')
                            <li class="{{ request()->is("admin/part-receipts") || request()->is("admin/part-receipts/*") ? "active" : "" }}">
                                <a href="{{ route("admin.part-receipts.index") }}">
                                    <i class="fa-fw fas fa-box-open"></i>
                                    <span>Receções de Peças</span>
                                </a>
                            </li>
                        @endcan
                        @can('create_car_for_repair_access')
                            <li class="{{ request()->is("admin/create-car-for-repairs") || request()->is("admin/create-car-for-repairs/*") ? "active" : "" }}">
                                <a href="{{ route("admin.create-car-for-repairs.index") }}">
                                    <i class="fa-fw fas fa-plus">

                                    </i>
                                    <span>{{ trans('cruds.createCarForRepair.title') }}</span>

                                </a>
                            </li>
                        @endcan
                    </ul>
                </li>
            @endif
            @can('depreciation_access')
                <li class="{{ request()->is("admin/depreciations") || request()->is("admin/depreciations/*") ? "active" : "" }}">
                    <a href="{{ route("admin.depreciations.index") }}">
                        <i class="fa-fw fas fa-arrow-circle-down">

                        </i>
                        <span>{{ trans('cruds.depreciation.title') }}</span>

                    </a>
                </li>
            @endcan
            @can('appreciation_access')
                <li class="{{ request()->is("admin/appreciations") || request()->is("admin/appreciations/*") ? "active" : "" }}">
                    <a href="{{ route("admin.appreciations.index") }}">
                        <i class="fa-fw fas fa-arrow-circle-up">

                        </i>
                        <span>{{ trans('cruds.appreciation.title') }}</span>

                    </a>
                </li>
            @endcan
            <li class="{{ request()->is("admin/system-calendar") || request()->is("admin/system-calendar/*") ? "active" : "" }}">
                <a href="{{ route("admin.systemCalendar") }}">
                    <i class="fas fa-fw fa-calendar">

                    </i>
                    <span>{{ trans('global.systemCalendar') }}</span>
                </a>
            </li>
            @php($unread = \App\Models\QaTopic::unreadCount())
                <li class="{{ request()->is("admin/messenger") || request()->is("admin/messenger/*") ? "active" : "" }}">
                    <a href="{{ route("admin.messenger.index") }}">
                        <i class="fa-fw fa fa-envelope">

                        </i>
                        <span>{{ trans('global.messages') }}</span>
                        @if($unread > 0)
                            <strong>( {{ $unread }} )</strong>
                        @endif

                    </a>
                </li>
                @if(file_exists(app_path('Http/Controllers/Auth/ChangePasswordController.php')))
                    @can('profile_password_edit')
                        <li class="{{ request()->is('profile/password') || request()->is('profile/password/*') ? 'active' : '' }}">
                            <a href="{{ route('profile.password.edit') }}">
                                <i class="fa-fw fas fa-key">
                                </i>
                                {{ trans('global.change_password') }}
                            </a>
                        </li>
                    @endcan
                @endif
                <li>
                    <a href="#" onclick="event.preventDefault(); document.getElementById('logoutform').submit();">
                        <i class="fas fa-fw fa-sign-out-alt">

                        </i>
                        {{ trans('global.logout') }}
                    </a>
                </li>
        </ul>
    </section>
</aside>
