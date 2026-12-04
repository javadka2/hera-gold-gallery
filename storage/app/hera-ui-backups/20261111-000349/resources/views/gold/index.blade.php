<x-app-layout title="گالری طلا | موجودی و معاملات">
    <main class="mx-auto mt-6 max-w-7xl space-y-6 p-4" dir="rtl">
        <h1 class="text-2xl font-bold">گالری طلا — موجودی قطعات و فروش</h1>
        <x-show-message-bags />
        <div class="alert alert-warning text-sm">آزمایشی: فقط فروش نسیه مصنوعات بدون سنگ و خرید نسیه از تأمین‌کننده فعال است. تسویه نقدی، معاوضه و ارسال مودیان هنوز فعال نیستند.</div>
        <div class="flex flex-wrap gap-2">
            @can('gold.pieces.*') <a class="btn btn-primary btn-sm" href="{{ route('gold.pieces.create') }}">ثبت خرید قطعه</a> @endcan
            @can('gold.settings.*') <a class="btn btn-outline btn-sm" href="{{ route('gold.settings.index') }}">نرخ، مالیات و حساب‌ها</a> @endcan
            @can('gold.followups.*') <a class="btn btn-outline btn-sm" href="{{ route('gold.followups.index') }}">پیگیری مشتریان</a> @endcan
        </div>
        <section class="grid grid-cols-1 gap-3 md:grid-cols-3">
            <div class="stat rounded-xl border border-base-300"><div class="stat-title">قطعات موجود در این صفحه</div><div class="stat-value">{{ $pieces->getCollection()->where('status', 'available')->count() }}</div></div>
            <div class="stat rounded-xl border border-base-300"><div class="stat-title">کل قطعات ثبت‌شده</div><div class="stat-value">{{ $pieces->total() }}</div></div>
            <div class="stat rounded-xl border border-base-300"><div class="stat-title">تعداد فروش‌های اخیر</div><div class="stat-value">{{ $deals->count() }}</div></div>
        </section>
        <section class="rounded-xl border border-base-300 bg-base-100 p-4">
            <h2 class="mb-4 text-lg font-bold">قطعات</h2>
            <div class="overflow-x-auto"><table class="table table-zebra">
                <thead><tr><th>شناسه</th><th>نام</th><th>وزن خالص (گرم)</th><th>عیار</th><th>مکان</th><th>وضعیت</th><th>عملیات</th></tr></thead>
                <tbody>
                    @forelse ($pieces as $piece)
                    <tr><td dir="ltr">{{ $piece->sku }}</td><td>{{ $piece->name }}</td>
                        <td dir="ltr">{{ $piece->net_gold_weight_g }}</td><td>{{ $piece->fineness_per_mille }}</td>
                        <td>{{ $piece->location }}</td><td>{{ $piece->status === 'available' ? 'موجود' : ($piece->status === 'sold' ? 'فروخته‌شده' : ($piece->status === 'reserved' ? 'رزروشده' : 'غیرقابل فروش')) }}</td>
                        <td>@if (in_array($piece->status, ['available','reserved'], true))
                        @can('gold.sales.*') <a class="btn btn-sm btn-primary" href="{{ route('gold.sales.create', $piece->id) }}">فروش</a> @endcan
                    @endif
                    @can('gold.pieces.*')
                        @if ($piece->status === 'available') <a class="btn btn-xs" href="{{ route('gold.pieces.reserve', $piece->id) }}">رزرو</a>
                        @elseif ($piece->status === 'reserved')
                        <form method="post" action="{{ route('gold.pieces.release', $piece->id) }}" class="inline">@csrf<button class="btn btn-xs" type="submit">آزادسازی</button></form>
                        @endif
                    @endcan</td></tr>
                    @empty <tr><td colspan="7" class="text-center">قطعه‌ای ثبت نشده است.</td></tr> @endforelse
                </tbody>
            </table></div>
            <div class="mt-4">{{ $pieces->links() }}</div>
        </section>
        @can('gold.sales.*')
        <section class="rounded-xl border border-base-300 bg-base-100 p-4">
            <h2 class="mb-3 text-lg font-bold">آخرین معاملات</h2>
            <div class="overflow-x-auto"><table class="table">
                <thead><tr><th>شماره</th><th>نوع</th><th>مبلغ (ریال)</th><th>وضعیت</th></tr></thead>
                <tbody>@forelse ($deals as $deal)
                    <tr><td><a class="link" href="{{ route('gold.sales.show', $deal->id) }}">{{ $deal->id }}</a></td><td>فروش مصنوعات</td><td>{{ $deal->total_rial }}</td><td>{{ $deal->status }}</td></tr>
                @empty <tr><td colspan="4">معامله‌ای وجود ندارد.</td></tr> @endforelse</tbody>
            </table></div>
        </section>
        @endcan
    </main>
</x-app-layout>
