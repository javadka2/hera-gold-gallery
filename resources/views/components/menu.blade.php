@php
    $topDropdownClass = 'app-main-menu-dropdown';
    $topDropdownContentClass = 'app-main-menu-panel z-50 w-full min-w-full max-w-[calc(100vw-2rem)] overflow-y-auto md:w-50';
    $scrollingTopDropdownContentClass = $topDropdownContentClass . ' max-h-[calc(100dvh-8rem)]';
@endphp

@if (!config('gold.retail_ui'))
    @can('gold.pieces.*')
        <li data-hera-menu-icon="gold"><a href="{{ route('gold.pieces.index') }}">گالری طلا</a></li>
    @endcan
@endif
@can('home.*')
    <li data-hera-menu-icon="home"><a href="{{ route('home') }}">{{ __('Home') }}</a></li>
@endcan

@canany(['invoices.dashboard', 'invoices.index', 'invoices.inactive', 'customers.create', 'ancillary-costs.index',
    'invoices.moadian-histories.index'])
    <li data-hera-menu-icon="invoices">
        <details class="{{ $topDropdownClass }}" data-main-menu-dropdown>
            <summary>{{ __('Invoices') }}</summary>
            <ul class="{{ $topDropdownContentClass }}">
                @can('invoices.dashboard')
                    <li><a href="{{ route('invoices.dashboard') }}">{{ __('Invoice Dashboard') }}</a></li>
                @endcan
                @can('invoices.index')
                    <li>
                        <details>
                            <summary>{{ __('Sales') }}</summary>
                            <ul>
                                @can('invoices.index')
                                    <li><a
                                            href="{{ route('invoices.index', ['invoice_type' => 'sell']) }}">{{ __('Sell List') }}</a>
                                    </li>
                                    <li><a
                                            href="{{ route('invoices.index', ['invoice_type' => 'return_sell']) }}">{{ __('Return Sell List') }}</a>
                                    </li>
                                    <li><a
                                            href="{{ route('invoices.index', ['invoice_type' => 'void']) }}">{{ __('Voided Sell') }}</a>
                                    </li>
                                    <li><a
                                            href="{{ route('invoices.moadian-histories.index') }}">{{ __('Moadian Histories') }}</a>
                                    </li>
                                @endcan
                            </ul>
                        </details>
                    </li>
                @endcan
                @canany(['invoices.index', 'ancillary-costs.index'])
                    <li>
                        <details>
                            <summary>{{ __('Purchases') }}</summary>
                            <ul>
                                <li><a
                                        href="{{ route('invoices.index', ['invoice_type' => 'buy']) }}">{{ __('Buy List') }}</a>
                                </li>
                                <li><a
                                        href="{{ route('invoices.index', ['invoice_type' => 'buy', 'service_buy' => '1']) }}">{{ __('Buy Service') }}</a>
                                </li>
                                <li><a
                                        href="{{ route('invoices.index', ['invoice_type' => 'return_buy']) }}">{{ __('Return Buy List') }}</a>
                                </li>
                                <li><a
                                        href="{{ route('invoices.index', ['invoice_type' => 'return_buy', 'service_buy' => '1']) }}">{{ __('Service Buy Return') }}</a>
                                </li>
                                @can('ancillary-costs.index')
                                    <li><a href="{{ route('ancillary-costs.index') }}">{{ __('Ancillary Cost List') }}</a></li>
                                @endcan
                            </ul>
                        </details>
                    </li>
                    <li><a
                            href="{{ route('invoices.index', ['invoice_type' => 'beginning_inventory']) }}">{{ __('Beginning Inventory') }}</a>
                    </li>
                @endcanany
                @can('invoices.inactive')
                    <li><a href="{{ route('invoices.inactive') }}">{{ __('Activate Confirmed Invoices') }}</a></li>
                @endcan
                @can('customers.create')
                    <li><a href="{{ route('customers.create') }}">{{ __('Add Customer') }}</a></li>
                @endcan
            </ul>
        </details>
    </li>
@endcanany
@canany(['documents.index', 'documents.create'])
    <li data-hera-menu-icon="accounting">
        <details class="{{ $topDropdownClass }}" data-main-menu-dropdown>
            <summary>{{ __('Accounting') }}</summary>
            <ul class="{{ $topDropdownContentClass }}">
                @can('documents.create')
                    <li><a href="{{ route('documents.create') }}">{{ __('Create Document') }}</a></li>
                @endcan
                @can('documents.index')
                    <li><a href="{{ route('documents.index') }}">{{ __('Document List') }}</a></li>
                @endcan
                @can('cheques.index')
                    <li><a href="{{ route('cheques.index') }}">{{ __('Cheque Management') }}</a></li>
                @endcan
            </ul>
        </details>
    </li>
@endcanany
@canany(['reports.documents', 'reports.journal', 'reports.ledger', 'reports.sub-ledger', 'reports.trial-balance', 'reports.inventory-turnover', 'commercial-ledgers.index',
    'reports.cost-income', 'budgets.index', 'reports.company-overview'])
    <li data-hera-menu-icon="reports">
        <details class="{{ $topDropdownClass }}" data-main-menu-dropdown>
            <summary>{{ __('Reports') }}</summary>
            <ul class="{{ $topDropdownContentClass }}">
                @can('reports.company-overview')
                    <li><a href="{{ route('reports.company-overview') }}">{{ __('Company overview') }}</a></li>
                @endcan
                @can('reports.cost-income')
                    <li><a href="{{ route('reports.cost-income') }}">{{ __('Cost and Income Dashboard') }}</a></li>
                @endcan
                @can('budgets.index')
                    <li><a href="{{ route('budgets.index') }}">{{ __('Monthly Income and Expense Workbench') }}</a></li>
                @endcan
                @can('commercial-ledgers.index')
                    <li><a href="{{ route('commercial-ledgers.index') }}">{{ __('Commercial Ledgers') }}</a></li>
                @endcan
                @canany(['reports.documents', 'reports.journal', 'reports.ledger', 'reports.sub-ledger',
                    'reports.trial-balance', 'reports.inventory-turnover'])
                    <li>
                        <details>
                            <summary>{{ __('Accounting') }}</summary>
                            <ul>
                                @can('reports.documents')
                                    <li><a href="{{ route('reports.documents') }}">{{ __('Documents Report') }}</a></li>
                                @endcan
                                @can('reports.journal')
                                    <li><a href="{{ route('reports.journal') }}">{{ __('Journal') }}</a></li>
                                @endcan
                                @can('reports.ledger')
                                    <li><a href="{{ route('reports.ledger') }}">{{ __('Ledger') }}</a></li>
                                @endcan
                                @can('reports.sub-ledger')
                                    <li><a href="{{ route('reports.sub-ledger') }}">{{ __('Sub Ledger') }}</a></li>
                                @endcan
                                @can('reports.trial-balance')
                                    <li><a href="{{ route('reports.trial-balance') }}">{{ __('Trial Balance') }}</a></li>
                                @endcan
                                @can('reports.inventory-turnover')
                                    <li><a href="{{ route('reports.inventory-turnover') }}">{{ __('Inventory Turnover') }}</a></li>
                                @endcan
                            </ul>
                        </details>
                    </li>
                @endcanany
            </ul>
        </details>
    </li>
@endcanany

@canany(['warehouse.dashboard', 'warehouses.index', 'products.index', 'product-groups.index', 'services.index', 'service-groups.index'])
    <li data-hera-menu-icon="warehouse">
        <details class="{{ $topDropdownClass }}" data-main-menu-dropdown>
            <summary>{{ __('Warehouse') }}</summary>
            <ul class="{{ $topDropdownContentClass }}">
                @can('warehouse.dashboard')
                    <li><a href="{{ route('warehouse.dashboard') }}">{{ __('Warehouse Dashboard') }}</a></li>
                @endcan
                @can('warehouses.index')
                    <li><a href="{{ route('warehouses.index') }}">{{ __('Warehouses') }}</a></li>
                @endcan
                @can('products.index')
                    <li><a href="{{ route('products.index') }}">{{ __('Products') }}</a></li>
                @endcan
                @can('product-groups.index')
                    <li><a href="{{ route('product-groups.index') }}">{{ __('Product Groups') }}</a></li>
                @endcan
                @can('services.index')
                    <li><a href="{{ route('services.index') }}">{{ __('Services') }}</a></li>
                @endcan
                @can('service-groups.index')
                    <li><a href="{{ route('service-groups.index') }}">{{ __('Service Groups') }}</a></li>
                @endcan
            </ul>
        </details>
    </li>
@endcanany


@canany(['crm.dashboard', 'customers.index', 'customer-groups.index', 'suppliers.index'])
    <li data-hera-menu-icon="customers">
        <details class="{{ $topDropdownClass }}" data-main-menu-dropdown>
            <summary>{{ __('CRM') }}</summary>
            <ul class="{{ $topDropdownContentClass }}">
                @can('crm.dashboard')
                    <li><a href="{{ route('crm.dashboard') }}">{{ __('CRM Dashboard') }}</a></li>
                @endcan
                @can('customers.index')
                    <li><a href="{{ route('customers.index') }}">{{ __('Customers') }}</a></li>
                @endcan
                @can('suppliers.index')
                    <li><a href="{{ route('suppliers.index') }}">تأمین‌کنندگان</a></li>
                @endcan
                @can('customer-groups.index')
                    <li><a href="{{ route('customer-groups.index') }}">{{ __('Customer Groups') }}</a></li>
                @endcan
            </ul>
        </details>
    </li>
@endcanany

<li data-hera-menu-icon="settings">
    <details class="{{ $topDropdownClass }}" data-main-menu-dropdown>
        <summary>{{ __('Management') }}</summary>
        <ul class="{{ $scrollingTopDropdownContentClass }}">

            {{-- HR, Attendance & Salary --}}

            {{-- Finance --}}
            @canany(['bank-accounts.index', 'banks.index', 'chequebooks.index', 'subjects.index',
                'documents.sort-numbers'])
                <li>
                    <details>
                        <summary>{{ __('Finance') }}</summary>
                        <ul>
                            @can('subjects.index')
                                <li><a href="{{ route('subjects.index') }}">{{ __('Subjects') }}</a></li>
                            @endcan
                            @can('bank-accounts.index')
                                <li><a href="{{ route('bank-accounts.index') }}">{{ __('Bank Accounts') }}</a></li>
                            @endcan
                            @can('banks.index')
                                <li><a href="{{ route('banks.index') }}">{{ __('Banks') }}</a></li>
                            @endcan
                            @can('chequebooks.index')
                                <li><a href="{{ route('chequebooks.index') }}">{{ __('Chequebooks') }}</a></li>
                            @endcan
                            @can('documents.sort-numbers')
                                <li><a href="{{ route('documents.sort-numbers') }}">{{ __('Sort Documents Number') }}</a>
                                </li>
                            @endcan
                        </ul>
                    </details>
                </li>
            @endcanany

            {{-- System --}}
            @if (auth()->user()->canAny(['configs.index', 'backups.create', 'backups.upload']) || (! auth()->user()->can('access-super-admin-panel') && auth()->user()->canAny(['companies.index', 'users.index'])))
                <li>
                    <details>
                        <summary>{{ __('System') }}</summary>
                        <ul>
                            @cannot('access-super-admin-panel')
                                @can('companies.index')
                                    <li><a href="{{ route('companies.index') }}">{{ __('Fiscal years') }}</a></li>
                                @endcan
                                @can('users.index')
                                    <li><a href="{{ route('users.index') }}">{{ __('Users') }}</a></li>
                                @endcan
                            @endcannot
                            @can('configs.index')
                                <li><a href="{{ route('configs.index') }}">{{ __('Configs') }}</a></li>
                            @endcan
                            @can('backups.create')
                                <li><a href="{{ route('backups.create') }}">{{ __('Backup') }}</a></li>
                            @endcan
                            @can('backups.upload')
                                <li><a href="{{ route('backups.upload') }}">{{ __('Upload Backup') }}</a></li>
                            @endcan
                        </ul>
                    </details>
                </li>
            @endif

            <li><a href="{{ route('about') }}">{{ __('about.about') }}</a></li>
        </ul>
    </details>
</li>


