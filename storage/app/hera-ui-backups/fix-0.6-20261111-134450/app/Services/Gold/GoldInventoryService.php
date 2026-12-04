<?php

namespace App\Services\Gold;

use App\Models\Customer;
use App\Models\FiscalYear;
use App\Models\Gold\GoldPiece;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Reservation is an auditable state change, never a physical stock deduction. */
final class GoldInventoryService
{
    public function reserve(User $user, int $pieceId, int $customerId, int $minutes = 30): GoldPiece
    {
        [$companyId, $yearId] = $this->context($user);
        if ($minutes < 5 || $minutes > 120) {
            throw ValidationException::withMessages(['minutes' => 'مهلت رزرو باید بین ۵ تا ۱۲۰ دقیقه باشد.']);
        }

        return DB::transaction(function () use ($companyId, $yearId, $pieceId, $customerId, $minutes, $user) {
            if (! Customer::withoutGlobalScopes()->where('company_id', $companyId)
                ->where('fiscal_year_id', $yearId)->whereKey($customerId)->exists()) {
                throw ValidationException::withMessages(['customer_id' => 'مشتری در سال مالی فعلی وجود ندارد.']);
            }
            $piece = GoldPiece::where('company_id', $companyId)->whereKey($pieceId)
                ->lockForUpdate()->firstOrFail();
            if ($piece->status === 'reserved' && $piece->reserved_until?->isPast()) {
                $this->clearReservation($piece, $user, 'reservation_expired');
            }
            if ($piece->status !== 'available') {
                throw ValidationException::withMessages(['piece' => 'قطعه در حال حاضر قابل رزرو نیست.']);
            }
            $piece->status = 'reserved';
            $piece->reserved_for_customer_id = $customerId;
            $piece->reserved_by = $user->id;
            $piece->reserved_until = now()->addMinutes($minutes);
            $piece->save();
            $this->movement($piece, $user, 'reservation');

            return $piece;
        }, 3);
    }

    public function cancel(User $user, int $pieceId): GoldPiece
    {
        [$companyId] = $this->context($user);

        return DB::transaction(function () use ($user, $companyId, $pieceId) {
            $piece = GoldPiece::where('company_id', $companyId)->whereKey($pieceId)
                ->lockForUpdate()->firstOrFail();
            if ($piece->status !== 'reserved' || ((int) $piece->reserved_by !== (int) $user->id
                && ! $user->can('gold.settings.*'))) {
                throw ValidationException::withMessages(['piece' => 'این رزرو وجود ندارد یا مجوز لغو آن را ندارید.']);
            }
            $this->clearReservation($piece, $user, 'reservation_cancelled');

            return $piece;
        }, 3);
    }

    public function maySell(GoldPiece $piece, int $customerId): bool
    {
        return $piece->status === 'available'
            || ($piece->status === 'reserved' && (int) $piece->reserved_for_customer_id === $customerId
                && $piece->reserved_until !== null && $piece->reserved_until->isFuture());
    }

    public function clearReservation(GoldPiece $piece, User $user, string $reason): void
    {
        $piece->status = 'available';
        $piece->reserved_for_customer_id = null;
        $piece->reserved_by = null;
        $piece->reserved_until = null;
        $piece->save();
        $this->movement($piece, $user, $reason);
    }

    private function movement(GoldPiece $piece, User $user, string $type): void
    {
        DB::table('gold_inventory_movements')->insert([
            'company_id' => $piece->company_id, 'gold_piece_id' => $piece->id,
            'type' => $type, 'from_location' => $piece->location,
            'to_location' => $piece->location, 'net_weight_g' => $piece->net_gold_weight_g,
            'equivalent_750_weight_g' => $piece->equivalent_750_weight_g,
            'performed_by' => $user->id, 'created_at' => now(),
        ]);
    }

    private function context(User $user): array
    {
        $yearId = getActiveFiscalYear();
        $companyId = getActiveLegacyCompany();
        if (! $yearId || ! $companyId || ! $user->fiscalYears()->whereKey($yearId)
            ->where('legacy_company_id', $companyId)->exists()) {
            throw ValidationException::withMessages(['company_id' => 'شرکت معتبر انتخاب نشده است.']);
        }
        if (FiscalYear::whereKey($yearId)->whereNotNull('closed_at')->exists()) {
            throw ValidationException::withMessages(['fiscal_year_id' => 'سال مالی بسته است.']);
        }
        return [$companyId, $yearId];
    }
}
