<x-app-layout title="ثبت تأمین‌کننده">
    <div class="card-title">ثبت تأمین‌کننده جدید</div>
    <form action="{{ route('suppliers.store') }}" method="POST" class="relative">
        <div class="card bg-base-100 shadow-xl rounded-xl">
            @csrf
            <div class="card-body p-4">
                <x-show-message-bags />
                @include('customers.form')
                <div class="flex justify-end">
                    <button type="submit" class="btn btn-primary">ثبت تأمین‌کننده</button>
                </div>
            </div>
        </div>
    </form>
</x-app-layout>
