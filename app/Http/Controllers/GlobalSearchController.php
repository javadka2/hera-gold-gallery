<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Document;
use App\Models\Gold\GoldPiece;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Service;
use App\Models\Subject;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class GlobalSearchController extends Controller
{
    public function __invoke(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'workspace' => ['nullable', 'in:accounting,management,gold'],
        ]);

        $term = trim((string) ($validated['q'] ?? ''));
        $user = $request->user();
        $workspace = $validated['workspace'] ?? 'accounting';

        if ($workspace === 'management' && ! $user->can('access-super-admin-panel')) {
            $workspace = 'accounting';
        }

        if ($workspace === 'gold' && ! $user->can('gold.pieces.index') && ! $user->can('gold.pieces.*')) {
            $workspace = 'accounting';
        }

        $groups = [];

        if (mb_strlen($term) >= 2) {
            $like = '%'.$term.'%';
            $appendGroup = static function (string $label, Collection $items) use (&$groups): void {
                if ($items->isNotEmpty()) {
                    $groups[] = ['label' => $label, 'items' => $items->values()->all()];
                }
            };

            // User directory is restricted to administrators; ordinary users never see account records.
            if ($user->can('access-super-admin-panel')) {
                $users = User::query()
                    ->withoutHeraDemoAccounts()
                    ->where(fn ($query) => $query
                        ->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like))
                    ->orderBy('name')
                    ->limit(6)
                    ->get(['id', 'name', 'email'])
                    ->map(fn (User $record) => [
                        'title' => $record->name,
                        'subtitle' => $record->email,
                        'url' => route('users.show', $record),
                    ]);

                $appendGroup(__('Users'), $users);
            }

            if ($user->can('customers.show')) {
                $customers = Customer::customers()
                    ->where(fn ($query) => $query
                        ->where('name', 'like', $like)
                        ->orWhere('mobile', 'like', $like)
                        ->orWhere('phone', 'like', $like)
                        ->orWhere('email', 'like', $like)
                        ->orWhere('personal_code', 'like', $like))
                    ->orderBy('name')
                    ->limit(6)
                    ->get(['id', 'name', 'mobile', 'phone', 'email'])
                    ->map(fn (Customer $record) => [
                        'title' => $record->name,
                        'subtitle' => $record->mobile ?: ($record->phone ?: ($record->email ?: __('Customer'))),
                        'url' => route('customers.show', $record),
                    ]);

                $appendGroup(__('Customers'), $customers);
            }

            if ($user->can('products.show')) {
                $products = Product::query()
                    ->where(fn ($query) => $query
                        ->where('name', 'like', $like)
                        ->orWhere('code', 'like', $like)
                        ->orWhere('sstid', 'like', $like))
                    ->orderBy('name')
                    ->limit(6)
                    ->get(['id', 'name', 'code'])
                    ->map(fn (Product $record) => [
                        'title' => $record->name,
                        'subtitle' => $record->code ? __('Code').': '.$record->code : __('Product'),
                        'url' => route('products.show', $record),
                    ]);

                $appendGroup(__('Products'), $products);
            }

            if ($user->can('services.show')) {
                $services = Service::query()
                    ->where(fn ($query) => $query
                        ->where('name', 'like', $like)
                        ->orWhere('code', 'like', $like)
                        ->orWhere('sstid', 'like', $like))
                    ->orderBy('name')
                    ->limit(6)
                    ->get(['id', 'name', 'code'])
                    ->map(fn (Service $record) => [
                        'title' => $record->name,
                        'subtitle' => $record->code ? __('Code').': '.$record->code : __('Service'),
                        'url' => route('services.show', $record),
                    ]);

                $appendGroup(__('Services'), $services);
            }

            if ($user->can('invoices.show')) {
                $invoices = Invoice::query()
                    ->with('customer:id,name')
                    ->where(fn ($query) => $query
                        ->where('number', 'like', $like)
                        ->orWhere('title', 'like', $like)
                        ->orWhere('description', 'like', $like)
                        ->orWhereHas('customer', fn ($customer) => $customer->where('name', 'like', $like)))
                    ->orderByDesc('date')
                    ->limit(6)
                    ->get(['id', 'number', 'title', 'customer_id'])
                    ->map(fn (Invoice $record) => [
                        'title' => $record->title ?: __('Invoice').' #'.$record->number,
                        'subtitle' => $record->customer?->name ?: __('Invoice').' #'.$record->number,
                        'url' => route('invoices.show', $record),
                    ]);

                $appendGroup(__('Invoices'), $invoices);
            }

            if ($user->can('documents.show')) {
                $documents = Document::query()
                    ->where(fn ($query) => $query
                        ->where('number', 'like', $like)
                        ->orWhere('title', 'like', $like))
                    ->orderByDesc('date')
                    ->limit(6)
                    ->get(['id', 'number', 'title'])
                    ->map(fn (Document $record) => [
                        'title' => $record->title ?: __('Document').' #'.$record->number,
                        'subtitle' => __('Document').' #'.$record->number,
                        'url' => route('documents.show', $record),
                    ]);

                $appendGroup(__('Documents'), $documents);
            }

            if ($user->can('transactions.show')) {
                $transactions = Transaction::query()
                    ->with(['subject:id,name,code', 'document:id,number,title'])
                    ->whereHas('document')
                    ->where(fn ($query) => $query
                        ->where('desc', 'like', $like)
                        ->orWhereHas('subject', fn ($subject) => $subject
                            ->where('name', 'like', $like)
                            ->orWhere('code', 'like', $like))
                        ->orWhereHas('document', fn ($document) => $document
                            ->where('title', 'like', $like)
                            ->orWhere('number', 'like', $like)))
                    ->orderByDesc('id')
                    ->limit(6)
                    ->get(['id', 'subject_id', 'document_id', 'desc'])
                    ->map(fn (Transaction $record) => [
                        'title' => $record->desc ?: ($record->subject?->name ?: __('Transaction Details')),
                        'subtitle' => $record->subject?->name ?: ($record->document?->title ?: __('Transaction Details')),
                        'url' => route('transactions.show', $record),
                    ]);

                $appendGroup(__('Transactions'), $transactions);
            }

            if ($user->can('subjects.show')) {
                $subjects = Subject::query()
                    ->where(fn ($query) => $query
                        ->where('name', 'like', $like)
                        ->orWhere('code', 'like', $like))
                    ->orderBy('code')
                    ->limit(6)
                    ->get(['id', 'name', 'code'])
                    ->map(fn (Subject $record) => [
                        'title' => $record->name,
                        'subtitle' => $record->code,
                        'url' => route('subjects.show', $record),
                    ]);

                $appendGroup(__('Subjects'), $subjects);
            }

            if ($user->can('warehouses.show')) {
                $warehouses = Warehouse::query()
                    ->where(fn ($query) => $query
                        ->where('name', 'like', $like)
                        ->orWhere('code', 'like', $like))
                    ->orderBy('name')
                    ->limit(6)
                    ->get(['id', 'name', 'code'])
                    ->map(fn (Warehouse $record) => [
                        'title' => $record->name,
                        'subtitle' => $record->code ?: __('Warehouse'),
                        'url' => route('warehouses.show', $record),
                    ]);

                $appendGroup(__('Warehouses'), $warehouses);
            }

            if ($user->can('gold.pieces.index') || $user->can('gold.pieces.*')) {
                $pieces = GoldPiece::query()
                    ->where('company_id', getActiveLegacyCompany())
                    ->where(fn ($query) => $query
                        ->where('sku', 'like', $like)
                        ->orWhere('name', 'like', $like))
                    ->orderByDesc('id')
                    ->limit(6)
                    ->get(['id', 'sku', 'name', 'net_gold_weight_g', 'fineness_per_mille'])
                    ->map(fn (GoldPiece $record) => [
                        'title' => $record->name,
                        'subtitle' => app()->isLocale('fa')
                            ? 'شناسه '.$record->sku.' · '.localizeNumber($record->net_gold_weight_g).' گرم · عیار '.localizeNumber($record->fineness_per_mille)
                            : 'SKU '.$record->sku.' · '.localizeNumber($record->net_gold_weight_g).' g · purity '.localizeNumber($record->fineness_per_mille),
                        'url' => route('gold.pieces.index', ['q' => $record->sku]),
                    ]);

                $appendGroup(app()->isLocale('fa') ? 'قطعات طلا' : 'Gold pieces', $pieces);
            }
        }

        $layoutComponent = match ($workspace) {
            'management' => 'super-admin-layout',
            'gold' => 'gold-layout',
            default => 'app-layout',
        };
        $pageTitle = app()->isLocale('fa') ? 'نتایج جست‌وجو' : 'Search results';

        return view('search.index', compact('term', 'groups', 'workspace', 'layoutComponent', 'pageTitle'));
    }
}
