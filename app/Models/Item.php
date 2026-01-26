<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Item extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'photo_path',
        'is_recurring',
        'user_id',
    ];

    protected $casts = [
        'is_recurring' => 'boolean',
    ];

    // Relation : Un article appartient à un utilisateur
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Relation : Un article peut être dans plusieurs listes
    public function shoppingLists(): BelongsToMany
    {
        return $this->belongsToMany(ShoppingList::class, 'list_items')
            ->withPivot('status', 'carry_over', 'order')
            ->withTimestamps();
    }

    // Scope pour les articles récurrents (pré-liste)
    public function scopeRecurring($query)
    {
        return $query->where('is_recurring', true);
    }
}
