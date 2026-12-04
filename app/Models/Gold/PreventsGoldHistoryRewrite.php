<?php

namespace App\Models\Gold;

use Illuminate\Validation\ValidationException;

trait PreventsGoldHistoryRewrite
{
    protected function denyHistoryRewrite(): void
    {
        throw ValidationException::withMessages([
            'gold_audit' => 'سوابق قطعی طلا قابل حذف یا ویرایش مستقیم نیستند. اصلاح باید از مسیر برگشت مستند انجام شود.',
        ]);
    }
}
