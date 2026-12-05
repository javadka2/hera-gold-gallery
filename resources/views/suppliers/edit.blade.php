<x-app-layout title="ویرایش تأمین‌کننده">
    <div class="card-title">ویرایش اطلاعات تأمین‌کننده</div>
    <form action="{{ route('suppliers.update', $supplier) }}" method="POST" class="relative">
        <div class="card bg-base-100 shadow-xl rounded-xl">
            @csrf
            @method('PUT')
            <div class="card-body p-4">
                <x-show-message-bags />
                @include('customers.form')
                <div class="flex justify-end">
                    <button type="submit" class="btn btn-primary">ذخیره تغییرات</button>
                </div>
            </div>
        </div>
    </form>
</x-app-layout>
