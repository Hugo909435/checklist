<?php

namespace App\Http\Controllers;

use App\Models\ShoppingList;
use App\Models\Item;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ShoppingListController extends Controller
{
    // Afficher toutes les listes (page d'accueil)
    public function index()
    {
        $lists = auth()->user()->shoppingLists()
            ->with(['items' => function ($query) {
                $query->withPivot('status');
            }])
            ->latest()
            ->get()
            ->map(function ($list) {
                $totalItems = $list->items->count();
                $foundItems = $list->items->where('pivot.status', 'found')->count();

                return [
                    'id' => $list->id,
                    'name' => $list->name,
                    'status' => $list->status,
                    'total_items' => $totalItems,
                    'found_items' => $foundItems,
                    'completed_at' => $list->completed_at,
                    'created_at' => $list->created_at,
                ];
            });

        return Inertia::render('ShoppingLists/Index', [
            'lists' => $lists,
        ]);
    }

    // Afficher une liste spécifique
    public function show(ShoppingList $shoppingList)
    {
        $this->authorize('view', $shoppingList);

        $list = $shoppingList->load(['items' => function ($query) {
            $query->withPivot('status', 'carry_over', 'order', 'quantity');
        }]);

        $recurringItems = auth()->user()->items()
            ->where('is_recurring', true)
            ->latest()
            ->get();

        return Inertia::render('ShoppingLists/Show', [
            'list' => $list,
            'recurringItems' => $recurringItems,
        ]);
    }


    // Créer une nouvelle liste
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $list = auth()->user()->shoppingLists()->create($validated);

        return redirect()->route('shopping-lists.show', $list);
    }

    // Mettre à jour une liste
    public function update(Request $request, ShoppingList $shoppingList)
    {
        $this->authorize('update', $shoppingList);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $shoppingList->update($validated);

        return back();
    }

    // Finaliser une liste (terminer les courses)
    public function complete(ShoppingList $shoppingList)
    {
        $this->authorize('update', $shoppingList);

        // Récupérer les articles non trouvés à reporter
        $itemsToCarryOver = $shoppingList->items()
            ->wherePivot('status', 'not_found')
            ->wherePivot('carry_over', true)
            ->get();

        // Finaliser la liste actuelle
        $shoppingList->update([
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        // Créer une nouvelle liste automatiquement
        $newList = auth()->user()->shoppingLists()->create([
            'name' => 'Nouvelle liste',
            'status' => 'active',
        ]);

        // Reporter les articles non trouvés
        foreach ($itemsToCarryOver as $item) {
            $newList->items()->attach($item->id, [
                'status' => 'pending',
                'carry_over' => false,
                'order' => 0,
            ]);
        }

        return redirect()->route('shopping-lists.show', $newList);
    }

    // Supprimer une liste
    public function destroy(ShoppingList $shoppingList)
    {
        $this->authorize('delete', $shoppingList);

        $shoppingList->delete();

        return redirect()->route('shopping-lists.index');
    }
}
