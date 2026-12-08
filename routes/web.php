<?php

use App\Http\Controllers;
use Illuminate\Support\Facades\Route;

Route::get('/login', [Controllers\Auth\LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [Controllers\Auth\LoginController::class, 'login']);
Route::get('/logout', [Controllers\Auth\LoginController::class, 'logout'])->name('logout');
Route::post('/locale', [Controllers\Auth\LoginController::class, 'locale'])->name('locale');
Route::post('/impersonation/leave', [Controllers\Management\UserController::class, 'leaveImpersonation'])->middleware('auth')->name('impersonation.leave');

Route::get('/forgot-password', [Controllers\Auth\PasswordResetController::class, 'showForgotPasswordForm'])->name('password.request');
Route::post('/forgot-password', [Controllers\Auth\PasswordResetController::class, 'sendResetLink'])->middleware('throttle:6,1')->name('password.email');
Route::get('/reset-password/{token}', [Controllers\Auth\PasswordResetController::class, 'showResetPasswordForm'])->name('password.reset');
Route::post('/reset-password', [Controllers\Auth\PasswordResetController::class, 'resetPassword'])->name('password.update');


Route::middleware(['auth', 'ensure-feature-enabled:email_verification'])->group(function () {
    Route::get('/about', [Controllers\AboutController::class, 'index'])->name('about');
});

Route::middleware(['auth', 'permission:access-super-admin-panel', 'ensure-feature-enabled:email_verification'])->prefix('management')->group(function () {
    Route::get('/', [Controllers\HomeController::class, 'managementDashboard'])->name('management.dashboard');
    Route::get('/activity-logs', [Controllers\Management\ActivityLogController::class, 'index'])
        ->middleware('permission:access-super-admin-panel|activity-logs.index')
        ->name('management.activity-logs.index');
    Route::get('/activity-logs/{activity}/details', [Controllers\Management\ActivityLogController::class, 'details'])
        ->middleware('permission:access-super-admin-panel|activity-logs.details')
        ->whereNumber('activity')->name('management.activity-logs.details');
    Route::get('/settings', [Controllers\AboutController::class, 'index'])->name('management.settings');
    Route::get('/users/{user}', [Controllers\Management\UserController::class, 'show'])->whereNumber('user')->name('users.show');

    Route::middleware('check-permission')->group(function () {
        Route::put('/settings', [Controllers\AboutController::class, 'updateGlobalConfigs'])->name('update-global-configs');
    });
});


Route::group(['middleware' => ['auth', 'check-permission', 'ensure-feature-enabled:email_verification']], function () {

    Route::get('change-company/{company}', [Controllers\CompanyController::class, 'setActiveCompany'])->name('change-company');

    Route::group(['prefix' => 'backups', 'as' => 'backups.'], function () {
        Route::get('/create', [Controllers\BackupController::class, 'create'])->name('create');
        Route::get('/upload', [Controllers\BackupController::class, 'upload'])->name('upload');
        Route::get('/document-files-size', [Controllers\BackupController::class, 'documentFilesSize'])->name('document-files-size');
        Route::post('/export', [Controllers\BackupController::class, 'export'])->name('export');
        Route::post('/import', [Controllers\BackupController::class, 'import'])->name('import');
    });
    Route::get('/', [Controllers\HomeController::class, 'index'])->name('home');
    Route::get('/search', Controllers\GlobalSearchController::class)
        ->withoutMiddleware('check-permission')
        ->name('global-search');
    // Gold retail: separate account-safe domain; permissions checked via route names.
    Route::prefix('gold')->name('gold.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Gold\GoldRetailController::class, 'index'])->name('pieces.index');
        Route::get('/pieces/new', [\App\Http\Controllers\Gold\GoldRetailController::class, 'create'])->name('pieces.create');
        Route::post('/pieces', [\App\Http\Controllers\Gold\GoldRetailController::class, 'store'])->name('pieces.store');
        Route::get('/pieces/{piece}/reserve', [\App\Http\Controllers\Gold\GoldReservationController::class, 'create'])->name('pieces.reserve');
        Route::post('/pieces/{piece}/reserve', [\App\Http\Controllers\Gold\GoldReservationController::class, 'store'])->name('pieces.reserve-store');
        Route::post('/pieces/{piece}/release', [\App\Http\Controllers\Gold\GoldReservationController::class, 'destroy'])->name('pieces.release');
        Route::get('/pieces/{piece}/sell', [\App\Http\Controllers\Gold\GoldRetailController::class, 'saleForm'])->name('sales.create');
        Route::post('/pieces/{piece}/quote', [\App\Http\Controllers\Gold\GoldRetailController::class, 'quote'])->name('sales.quote');
        Route::post('/pieces/{piece}/sell', [\App\Http\Controllers\Gold\GoldRetailController::class, 'sell'])->name('sales.store');
        Route::get('/sales/{deal}', [\App\Http\Controllers\Gold\GoldRetailController::class, 'show'])->name('sales.show');
        Route::post('/sales/{deal}/payments', [\App\Http\Controllers\Gold\GoldRetailController::class, 'storePayment'])->name('sales.payments.store');
        Route::post('/sales/{deal}/payments/cheque', [\App\Http\Controllers\Gold\GoldRetailController::class, 'storeChequePayment'])->name('sales.payments.store-cheque');
        Route::get('/settings', [\App\Http\Controllers\Gold\GoldSettingsController::class, 'index'])->name('settings.index');
        Route::post('/settings/rate', [\App\Http\Controllers\Gold\GoldSettingsController::class, 'rate'])->name('settings.rate');
        Route::post('/settings/tax', [\App\Http\Controllers\Gold\GoldSettingsController::class, 'tax'])->name('settings.tax');
        Route::post('/settings/accounts', [\App\Http\Controllers\Gold\GoldSettingsController::class, 'accounts'])->name('settings.accounts');
        Route::get('/followups', [\App\Http\Controllers\Gold\GoldFollowupController::class, 'index'])->name('followups.index');
        Route::post('/followups', [\App\Http\Controllers\Gold\GoldFollowupController::class, 'store'])->name('followups.store');
        Route::delete('/followups/{followup}', [\App\Http\Controllers\Gold\GoldFollowupController::class, 'destroy'])->whereNumber('followup')->name('followups.destroy');
    });

    Route::get('/home/summary/{metric}', [Controllers\HomeController::class, 'summaryMetric'])->name('home.summary');
    Route::post('/report', [Controllers\ReportEmailController::class, 'store'])->name('report');
    Route::get('subjects/search', [Controllers\SubjectController::class, 'search'])->name('subjects.search');
    Route::get('subjects/search-code', [Controllers\SubjectController::class, 'searchCode'])->name('subjects.search-code');
    Route::post('subjects/transfer', [Controllers\SubjectController::class, 'transferSubject'])->name('subjects.transfer');
    Route::resource('subjects', Controllers\SubjectController::class);
    Route::post('documents/{document}/change-status', [Controllers\DocumentController::class, 'changeStatus'])->name('documents.change-status');
    Route::post('documents/approve-all', [Controllers\DocumentController::class, 'approveAll'])->name('documents.approve-all');
    Route::get('documents/search-account-balance', [Controllers\DocumentController::class, 'searchAccountBalance'])->name('documents.search-account-balance');
    Route::get('documents/sort-numbers', [Controllers\DocumentController::class, 'sortNumbers'])->name('documents.sort-numbers');
    Route::post('documents/sort-numbers/start', [Controllers\DocumentController::class, 'startSorting'])->name('documents.sort-numbers.start');
    Route::post('documents/sort-numbers/process', [Controllers\DocumentController::class, 'processSorting'])->name('documents.sort-numbers.process');
    Route::get('documents/export', [Controllers\DocumentController::class, 'exportForm'])->name('documents.export');
    Route::post('documents/export', [Controllers\DocumentController::class, 'export'])->name('documents.export.download');
    Route::get('documents/import', [Controllers\DocumentController::class, 'importForm'])->name('documents.import');
    Route::post('documents/import', [Controllers\DocumentController::class, 'import'])->name('documents.import.store');
    Route::resource('documents', Controllers\DocumentController::class);
    Route::get('documents/{document}/print', [Controllers\DocumentController::class, 'print'])->name('documents.print');
    Route::get('documents/{document}/duplicate', [Controllers\DocumentController::class, 'duplicate'])->name('documents.duplicate');
    Route::post('documents/{document}/transfer', [Controllers\DocumentController::class, 'transfer'])->name('documents.transfer');

    Route::resource('transactions', Controllers\TransactionController::class)->only(['index', 'show']);
    Route::get('products/search-product-group', [Controllers\ProductController::class, 'searchProductGroup'])->name('products.search-product-group');
    Route::get('products/report', [Controllers\ProductController::class, 'report'])->name('products.report');
    Route::get('products/export', [Controllers\ProductController::class, 'export'])->name('products.export');
    Route::get('products/import', [Controllers\ProductController::class, 'importForm'])->name('products.import');
    Route::post('products/import', [Controllers\ProductController::class, 'import'])->name('products.import.store');
    Route::post('products/{product}/recalculate-quantity', [Controllers\ProductController::class, 'recalculateQuantity'])->name('products.recalculate-quantity');
    Route::resource('products', Controllers\ProductController::class);
    Route::resource('warehouses', Controllers\WarehouseController::class)->except(['create', 'store', 'destroy']);
    Route::resource('product-groups', Controllers\ProductGroupController::class);
    Route::get('services/search-service-group', [Controllers\ServiceController::class, 'searchServiceGroup'])->name('services.search-service-group');
    Route::get('services/export', [Controllers\ServiceController::class, 'export'])->name('services.export');
    Route::get('services/import', [Controllers\ServiceController::class, 'importForm'])->name('services.import');
    Route::post('services/import', [Controllers\ServiceController::class, 'import'])->name('services.import.store');
    Route::resource('services', Controllers\ServiceController::class);
    Route::resource('service-groups', Controllers\ServiceGroupController::class);
    Route::get('crm/dashboard', [Controllers\CrmDashboardController::class, 'index'])->name('crm.dashboard');
    Route::get('customers/export', [Controllers\CustomerController::class, 'export'])->name('customers.export');
    Route::get('customers/import', [Controllers\CustomerController::class, 'importForm'])->name('customers.import');
    Route::post('customers/import', [Controllers\CustomerController::class, 'import'])->name('customers.import.store');
    Route::resource('suppliers', Controllers\SupplierController::class)->only(['index', 'create', 'store', 'edit', 'update']);
    Route::resource('customers', Controllers\CustomerController::class);
    Route::resource('customer-groups', Controllers\CustomerGroupController::class);
    Route::get('bank-accounts/search-bank', [Controllers\BankAccountController::class, 'searchBank'])->name('bank-accounts.search-bank');
    Route::resource('bank-accounts', Controllers\BankAccountController::class);
    Route::resource('banks', Controllers\BankController::class);

    Route::resource('chequebooks', Controllers\ChequebookController::class)->names('chequebooks');
    Route::get('cheques/report', [Controllers\ChequeController::class, 'report'])->name('cheques.report');
    Route::post('cheques/{cheque}/transition/{action}', [Controllers\ChequeController::class, 'transition'])->name('cheques.transition');
    Route::resource('cheques', Controllers\ChequeController::class);

    Route::get('invoices/dashboard', [Controllers\InvoiceDashboardController::class, 'index'])->name('invoices.dashboard');
    Route::get('invoices/search/{invoice_type}', [Controllers\InvoiceController::class, 'search'])->name('invoices.search');
    Route::get('invoices/get-items/{invoice}', [Controllers\InvoiceController::class, 'getItems'])->name('invoices.get-items');
    Route::get('invoices/search-customer', [Controllers\InvoiceController::class, 'searchCustomer'])->name('invoices.search-customer');
    Route::get('invoices/search-product-service', [Controllers\InvoiceController::class, 'searchProductService'])->name('invoices.search-product-service');

    Route::get('invoices/inactive', [Controllers\InvoiceController::class, 'inactiveInvoices'])->name('invoices.inactive');
    Route::post('invoices/inactive/approve', [Controllers\InvoiceController::class, 'approveInactiveInvoices'])->name('invoices.inactive.approve');
    Route::get('invoices/export', [Controllers\InvoiceController::class, 'export'])->name('invoices.export');
    Route::prefix('invoices')->group(function () {
        Route::get('ancillary-costs/search-customer', [Controllers\AncillaryCostController::class, 'searchCustomer'])->name('ancillary-costs.search-customer');
        Route::get('ancillary-costs/search-invoice', [Controllers\AncillaryCostController::class, 'searchInvoice'])->name('ancillary-costs.search-invoice');
        Route::get('ancillary-costs/get-products/{invoice_id}', [Controllers\AncillaryCostController::class, 'getBuyInvoiceProducts'])->name('ancillary-costs.get-products');
        Route::post('ancillary-costs/{ancillary_cost}/change-status/{status}', [Controllers\AncillaryCostController::class, 'changeStatus'])->name('ancillary-costs.change-status');
        Route::get('ancillary-costs/', [Controllers\AncillaryCostController::class, 'index'])->name('ancillary-costs.index');
        Route::get('{invoice}/ancillary-costs/create', [Controllers\AncillaryCostController::class, 'create'])->name('invoices.ancillary-costs.create');
        Route::post('{invoice}/ancillary-costs', [Controllers\AncillaryCostController::class, 'store'])->name('invoices.ancillary-costs.store');
        Route::get('{invoice}/ancillary-costs/{ancillary_cost}', [Controllers\AncillaryCostController::class, 'show'])->name('invoices.ancillary-costs.show');
        Route::get('{invoice}/ancillary-costs/{ancillary_cost}/edit', [Controllers\AncillaryCostController::class, 'edit'])->name('invoices.ancillary-costs.edit');
        Route::put('{invoice}/ancillary-costs/{ancillary_cost}', [Controllers\AncillaryCostController::class, 'update'])->name('invoices.ancillary-costs.update');
        Route::delete('{invoice}/ancillary-costs/{ancillary_cost}', [Controllers\AncillaryCostController::class, 'destroy'])->name('invoices.ancillary-costs.destroy');
    });
    Route::get('invoices/moadian-histories', [Controllers\MoadianHistoryController::class, 'index'])->name('invoices.moadian-histories.index');
    Route::resource('invoices', Controllers\InvoiceController::class);
    Route::get('invoices/{invoice}/moadian-histories', [Controllers\MoadianHistoryController::class, 'show'])->name('invoices.moadian-histories.show');
    Route::post('invoices/{invoice}/send-moadian', [Controllers\InvoiceController::class, 'sendMoadian'])->name('invoices.send-moadian');
    Route::post('invoices/{invoice}/moadian-check-status', [Controllers\MoadianHistoryController::class, 'checkStatus'])->name('invoices.moadian-check-status');
    Route::get('invoices/{invoice}/conflicts', [Controllers\InvoiceController::class, 'conflicts'])->name('invoices.conflicts');
    Route::get('invoices/{invoice}/conflicts/{type}', [Controllers\InvoiceController::class, 'showMoreConflictsByType'])->name('invoices.conflicts.more');
    Route::post('invoices/{invoice}/group-action', [Controllers\InvoiceController::class, 'groupAction'])->name('invoices.group-action');
    Route::get('invoices/{invoice}/print', [Controllers\InvoiceController::class, 'print'])->name('invoices.print');
    Route::get('invoices/{invoice}/void', [Controllers\InvoiceController::class, 'showVoidForm'])->name('invoices.void-form');
    Route::post('invoices/{invoice}/void', [Controllers\InvoiceController::class, 'voidInvoice'])->name('invoices.void');
    Route::post('invoices/{invoice}/change-status/{status}', [Controllers\InvoiceController::class, 'changeStatus'])->name('invoices.change-status');
    Route::post('invoices/{invoice}/payments', [Controllers\PaymentController::class, 'store'])->name('invoices.payments.store');
    Route::post('invoices/{invoice}/payments/cheque', [Controllers\PaymentController::class, 'storeCheque'])->name('invoices.payments.store-cheque');
    Route::delete('invoices/{invoice}/payments/{payment}', [Controllers\PaymentController::class, 'destroy'])->name('invoices.payments.destroy');
    Route::post('invoices/{invoice}/payments/{payment}/document', [Controllers\PaymentController::class, 'createDocument'])->name('invoices.payments.create-document');
    Route::delete('invoices/{invoice}/payments/{payment}/document', [Controllers\PaymentController::class, 'destroyDocument'])->name('invoices.payments.destroy-document');
    Route::post('invoices/{invoice}/transfer', [Controllers\InvoiceController::class, 'transfer'])->name('invoices.transfer');
    Route::group(['prefix' => 'management'], function () {
        Route::resource('companies', Controllers\CompanyController::class)->except(['create', 'store', 'destroy']);
        Route::post('companies/close-fiscal-year/{company}', [Controllers\CompanyController::class, 'closeFiscalYear'])->name('companies.close-fiscal-year');
        Route::get('companies/{company}/closing-wizard', [Controllers\CompanyController::class, 'closingWizard'])->name('companies.closing-wizard');
        Route::post('companies/{company}/closing-wizard/step1', [Controllers\CompanyController::class, 'closingWizardStep1'])->name('companies.closing-wizard.step1');
        Route::post('companies/{company}/closing-wizard/step3', [Controllers\CompanyController::class, 'closingWizardStep3'])->name('companies.closing-wizard.step3');
        Route::post('companies/{company}/closing-wizard/recalculate', [Controllers\CompanyController::class, 'recalculateClosingDocument'])->name('companies.closing-wizard.recalculate');
        Route::resource('users', Controllers\Management\UserController::class)->except(['show']);
        Route::resource('configs', Controllers\ConfigController::class);
    });



    Route::get('warehouse/dashboard', [Controllers\WarehouseDashboardController::class, 'index'])->name('warehouse.dashboard');

    Route::get('commercial-ledgers', [Controllers\CommercialLedgerController::class, 'index'])->name('commercial-ledgers.index');
    Route::post('commercial-ledgers', [Controllers\CommercialLedgerController::class, 'store'])->name('commercial-ledgers.store');
    Route::get('commercial-ledgers/{commercialLedger}', [Controllers\CommercialLedgerController::class, 'show'])->name('commercial-ledgers.show');
    Route::get('commercial-ledgers/{commercialLedger}/download', [Controllers\CommercialLedgerController::class, 'download'])->name('commercial-ledgers.download');
    Route::delete('commercial-ledgers/{commercialLedger}', [Controllers\CommercialLedgerController::class, 'destroy'])->name('commercial-ledgers.destroy');

    Route::get('monthly-budgets', [Controllers\MonthlyBudgetController::class, 'index'])->name('budgets.index');
    Route::get('monthly-budgets/subjects/search/{month}/{scope?}', [Controllers\MonthlyBudgetController::class, 'searchSubjects'])->name('budgets.search-subjects');
    Route::put('monthly-budgets', [Controllers\MonthlyBudgetController::class, 'store'])->name('budgets.store');
    Route::post('monthly-budgets/rollover', [Controllers\MonthlyBudgetController::class, 'rollover'])->name('budgets.rollover');
    Route::delete('monthly-budgets/{monthlyBudget}', [Controllers\MonthlyBudgetController::class, 'destroy'])->name('budgets.destroy');

    Route::group(['prefix' => 'reports', 'as' => 'reports.'], function () {
        Route::get('ledger', [Controllers\ReportsController::class, 'ledger'])->name('ledger');
        Route::get('journal', [Controllers\ReportsController::class, 'journal'])->name('journal');
        Route::get('sub-ledger', [Controllers\ReportsController::class, 'subLedger'])->name('sub-ledger');
        Route::get('trial-balance', [Controllers\ReportsController::class, 'trialBalance'])->name('trial-balance');
        Route::get('trial-balance.print', [Controllers\ReportsController::class, 'printTrialBalance'])->name('trial-balance.print');
        Route::get('trial-balance/export-csv', [Controllers\ReportsController::class, 'exportTrialBalanceCsv'])->name('trial-balance.export-csv');
        Route::get('inventory-turnover', [Controllers\ReportsController::class, 'inventoryTurnover'])->name('inventory-turnover');
        Route::get('inventory-turnover/pdf', [Controllers\ReportsController::class, 'inventoryTurnoverPdf'])->name('inventory-turnover.pdf');
        Route::get('documents', [Controllers\ReportsController::class, 'documents'])->name('documents');
        Route::get('result', [Controllers\ReportsController::class, 'result'])->name('result');
        Route::post('documents/export', [Controllers\DocumentController::class, 'export'])->name('documents.export');
        Route::get('cost-income', [Controllers\CostIncomeController::class, 'index'])->name('cost-income');
        Route::get('/company-overview', [Controllers\ReportsController::class, 'companyOverview'])->name('company-overview');
        Route::group(['prefix' => 'company-overview', 'as' => 'company-overview.'], function () {
            Route::get('/cash-banks', [Controllers\ReportsController::class, 'cashAndBanksBalances'])->name('cash-banks');
            Route::get('/bank-account', [Controllers\ReportsController::class, 'bankAccount'])->name('bank-account');
        });
    });

    Route::group(['prefix' => 'invoices', 'as' => 'invoices.index'], function () {
        Route::get('', [Controllers\InvoiceController::class, 'index']);
    });

    Route::prefix('customers/{customer}/comments')->as('comments.')->controller(Controllers\CommentController::class)->group(function () {
        Route::get('', 'index')->name('index');
        Route::get('create', 'create')->name('create');
        Route::post('', 'store')->name('store');
        Route::get('{comment}/edit', 'edit')->name('edit');
        Route::put('{comment}', 'update')->name('update');
        Route::delete('{comment}', 'destroy')->name('destroy');
    });

    Route::prefix('documents/{document}/files')->as('documents.files.')->controller(Controllers\DocumentFileController::class)->group(function () {
        Route::get('create', 'create')->name('create');
        Route::post('store', 'store')->name('store');
        Route::get('{documentFile}/edit', 'edit')->name('edit');
        Route::put('{documentFile}', 'update')->name('update');
        Route::delete('{documentFile}', 'destroy')->name('destroy');
        Route::get('{documentFile}/view', 'view')->name('view');
        Route::get('{documentFile}/download', 'download')->name('download');
    });
});
