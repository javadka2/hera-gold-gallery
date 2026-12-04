<?php

namespace App\Models\Gold;

use Illuminate\Database\Eloquent\Model;

class GoldPieceCategory extends Model
{
    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean'];

    public static function ensureDefaultsForCompany(int $companyId): void
    {
        foreach (['انگشتر', 'گردنبند', 'دستبند', 'گوشواره', 'سایر'] as $index => $name) {
            static::firstOrCreate(
                ['company_id' => $companyId, 'name' => $name],
                ['sort_order' => ($index + 1) * 10, 'is_active' => true],
            );
        }
    }

    public function pieces()
    {
        return $this->hasMany(GoldPiece::class, 'category_id');
    }
}
