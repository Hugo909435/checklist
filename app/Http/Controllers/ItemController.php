<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\ShoppingList;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class ItemController extends Controller
{
    // Ajouter un article à une liste
    public function store(Request $request, ShoppingList $shoppingList)
    {
        $this->authorize('update', $shoppingList);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'photo' => 'nullable|image|max:2048',
            'quantity' => 'nullable|integer|min:1',
        ]);

        // Créer ou récupérer l'article
        $item = auth()->user()->items()->firstOrCreate(
            ['name' => $validated['name']],
            ['is_recurring' => false]
        );

        // Gérer l'upload de photo
        if ($request->hasFile('photo')) {
            if ($item->photo_path) {
                Storage::disk('public')->delete($item->photo_path);
            }

            $path = $request->file('photo')->store('items', 'public');
            $item->update(['photo_path' => $path]);
        }

        // Attacher l'article à la liste
        if (!$shoppingList->items->contains($item->id)) {
            $shoppingList->items()->attach($item->id, [
                'status' => 'pending',
                'carry_over' => false,
                'order' => $shoppingList->items()->count(),
                'quantity' => $validated['quantity'] ?? 1,
            ]);
        }

        return back();
    }

    // Mettre à jour le statut d'un article dans une liste
    public function updateStatus(Request $request, ShoppingList $shoppingList, Item $item)
    {
        $this->authorize('update', $shoppingList);

        $validated = $request->validate([
            'status' => 'nullable|in:pending,found,not_found',
            'carry_over' => 'nullable|boolean',
            'quantity' => 'nullable|integer|min:1',
        ]);

        $shoppingList->items()->updateExistingPivot($item->id, $validated);

        return back();
    }

    // Supprimer un article d'une liste
    public function destroy(ShoppingList $shoppingList, Item $item)
    {
        $this->authorize('update', $shoppingList);

        $shoppingList->items()->detach($item->id);

        return back();
    }

    // Afficher la pré-liste
    public function recurring()
    {
        $items = auth()->user()->items()
            ->recurring()
            ->latest()
            ->get();

        return Inertia::render('Items/Recurring', [
            'items' => $items,
        ]);
    }

    // Ajouter/retirer un article de la pré-liste
    public function toggleRecurring(Item $item)
    {
        $this->authorize('update', $item);

        $item->update([
            'is_recurring' => !$item->is_recurring,
        ]);

        return back();
    }
}
