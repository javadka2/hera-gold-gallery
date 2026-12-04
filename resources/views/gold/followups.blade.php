<x-gold-layout title="پیگیری مشتریان گالری">
    <main dir="rtl" class="mx-auto mt-6 max-w-4xl p-4 space-y-4">
        <h1 class="text-2xl font-bold">پیگیری مشتریان</h1>
        <x-show-message-bags />
        @if ($errors->any())
            <div class="alert alert-error"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif

        <form method="post" action="{{ route('gold.followups.store') }}"
            class="grid gap-3 rounded-xl border border-base-300 p-4 md:grid-cols-2"
            x-data="{ annual: @js((bool) old('recurs_annually', true)) }">
            @csrf
            <select name="customer_id" class="select select-bordered" required>
                <option value="">انتخاب مشتری</option>
                @foreach($customers as $customer)
                    <option value="{{ $customer->id }}" @selected(old('customer_id') == $customer->id)>{{ $customer->name }}</option>
                @endforeach
            </select>
            <input name="title" class="input input-bordered" value="{{ old('title') }}" placeholder="موضوع مناسبت یا پیگیری" required>
            <label class="flex items-center gap-2 md:col-span-2">
                <input type="hidden" name="recurs_annually" value="0">
                <input type="checkbox" class="checkbox checkbox-primary" name="recurs_annually" value="1"
                    x-model="annual" @checked(old('recurs_annually', true))>
                <span>این مناسبت هر سال تکرار می‌شود</span>
            </label>
            <div class="grid grid-cols-2 gap-3 md:col-span-2" x-show="annual">
                <label class="form-control">
                    <span class="label-text mb-1">ماه مناسبت</span>
                    <select name="event_month" class="select select-bordered" x-bind:disabled="!annual" x-bind:required="annual">
                        <option value="">انتخاب ماه</option>
                        @foreach($months as $monthNumber => $monthName)
                            <option value="{{ $monthNumber }}" @selected(old('event_month', (int) toEnglish(jdate('m'))) == $monthNumber)>{{ $monthName }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="form-control">
                    <span class="label-text mb-1">روز مناسبت</span>
                    <input type="number" min="1" max="31" name="event_day" class="input input-bordered"
                        value="{{ old('event_day', (int) toEnglish(jdate('d'))) }}" x-bind:disabled="!annual" x-bind:required="annual">
                </label>
            </div>
            <label class="form-control md:col-span-2" x-show="!annual">
                <span class="label-text mb-1">تاریخ پیگیری یک‌باره</span>
                <input type="date" name="due_date" class="input input-bordered" value="{{ old('due_date') }}"
                    x-bind:disabled="annual" x-bind:required="!annual">
            </label>
            <textarea name="note" class="textarea textarea-bordered md:col-span-2" rows="2" placeholder="یادداشت و توضیحات اختیاری">{{ old('note') }}</textarea>
            <button class="btn btn-primary md:col-span-2" type="submit">ثبت پیگیری</button>
        </form>

        <div class="overflow-x-auto rounded-xl border border-base-300 p-3">
            <table class="table table-zebra">
                <thead><tr><th>مشتری</th><th>موضوع</th><th>تاریخ</th><th>یادداشت</th><th>وضعیت</th><th>عملیات</th></tr></thead>
                <tbody>
                    @forelse($followups as $f)
                        <tr>
                            <td>{{ $customers->firstWhere('id', $f->customer_id)?->name ?? 'مشتری از سال دیگر' }}</td>
                            <td>{{ $f->title }}</td>
                            <td>
                                @if($f->recurs_annually)
                                    {{ localizeNumber($f->event_day) }} {{ $months[$f->event_month] ?? '' }} <span class="badge badge-info badge-sm">هر سال</span>
                                @else
                                    {{ $f->due_date ? formatDate($f->due_date) : '—' }}
                                @endif
                            </td>
                            <td>{{ $f->note ?: '—' }}</td>
                            <td>{{ $f->status === 'open' ? 'باز' : 'انجام‌شده' }}</td>
                            <td>
                                @if($f->status === 'open')
                                    <form method="post" action="{{ route('gold.followups.complete', $f->id) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-xs">انجام شد</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-8 text-center text-base-content/60">هنوز پیگیری‌ای ثبت نشده است.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </main>
</x-gold-layout>
