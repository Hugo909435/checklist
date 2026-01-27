<?php

namespace App\Policies;

use App\Models\ShoppingList;
use App\Models\User;

class ShoppingListPolicy
{
    // Toutes les listes sont accessibles à tous les utilisateurs authentifiés
    public function view(User $user, ShoppingList $shoppingList): bool
    {
        return true;
    }

    public function update(User $user, ShoppingList $shoppingList): bool
    {
        return true;
    }

    public function delete(User $user, ShoppingList $shoppingList): bool
    {
        return true;
    }
}
