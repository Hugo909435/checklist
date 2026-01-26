<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class ListItem extends Pivot
{
    protected $fillable = [
        'shopping_list_id',
        'item_id',
        'status',
        'carry_over',
        'order',
        'quantity',
    ];

    protected $casts = [
        'carry_over' => 'boolean',
        'quantity' => 'integer',
    ];
}
