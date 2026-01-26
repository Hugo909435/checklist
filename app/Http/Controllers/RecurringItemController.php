<?php

namespace App\Http\Controllers;

use App\Models\Item;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class RecurringItemController extends Controller
{
    // Afficher la pré-liste
    public function index()
    {
        $items = auth()->user()->items()
            ->where('is_recurring', true)
            ->latest()
            ->get();

        return Inertia::render('RecurringItems/Index', [
            'items' => $items,
        ]);
    }

    // Créer un article récurrent
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'photo' => 'nullable|image|max:2048',
        ]);

        $item = auth()->user()->items()->create([
            'name' => $validated['name'],
            'is_recurring' => true,
        ]);

        if ($request->hasFile('photo')) {
            $path = $request->file('photo')->store('items', 'public');
            $item->update(['photo_path' => $path]);
        }

        return back();
    }

    // Supprimer un article récurrent
    public function destroy(Item $item)
    {
        $this->authorize('delete', $item);

        if ($item->photo_path) {
            Storage::disk('public')->delete($item->photo_path);
        }

        $item->delete();

        return back();
    }
}
