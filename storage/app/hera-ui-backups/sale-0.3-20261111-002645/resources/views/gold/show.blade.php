<x-gold-layout title="جزئیات معامله طلا">
    <main dir="rtl" class="mx-auto mt-6 max-w-3xl space-y-4 p-4">
        <h1 class="text-2xl font-bold">معامله قطعی شماره {{ $deal->id }}</h1>
        <p>وضعیت: {{ $deal->status }} — سند حسابداری: {{ $deal->document_id }}</p>
        <div class="alert alert-info">پرداخت در این مرحله ثبت نشده است؛ بدهکاری در حساب مشتری ثبت شده. ارسال به سامانه مودیان انجام نشده است.</div>
        <div class="rounded-xl border border-base-300 p-5 space-y-2">
            @foreach ($deal->lines as $line)
                <h2 class="font-bold">قطعه: {{ $line->piece_snapshot['sku'] }} — {{ $line->piece_snapshot['name'] }}</h2>
                <div class="overflow-x-auto"><table class="table">
                @foreach($line->pricing_snapshot as $key=>$value)<tr><th dir="ltr">{{ $key }}</th><td dir="ltr">{{ $value }}</td></tr>@endforeach
                </table></div>
            @endforeach
        </div>
        <a href="{{ route('gold.pieces.index') }}" class="btn btn-outline">بازگشت به گالری</a>
    </main>
</x-gold-layout>
