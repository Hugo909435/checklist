<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ShoppingList extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'status',
        'completed_at',
    ];

    protected $casts = [
        'completed_at' => 'datetime',
    ];

    // Relation : Une liste appartient à un utilisateur
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Relation : Une liste a plusieurs articles via la table pivot
    public function items(): BelongsToMany
    {
        return $this->belongsToMany(Item::class, 'list_items')
            ->withPivot('status', 'carry_over', 'order')
            ->withTimestamps()
            ->orderBy('list_items.order');
    }

    // Scope pour les listes actives
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    // Scope pour les listes complétées
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed')
            ->orderBy('completed_at', 'desc');
    }
}
