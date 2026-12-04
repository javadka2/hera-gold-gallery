<?php

namespace App\Models\Gold;

use Illuminate\Database\Eloquent\Model;

class GoldCrmFollowup extends Model
{
    protected $guarded = [];

    protected $casts = ['due_date' => 'date'];
}
