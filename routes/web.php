<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ShoppingListController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\RecurringItemController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return redirect()->route('shopping-lists.index');
});

Route::middleware(['auth', 'verified'])->group(function () {
    // Routes pour les listes de courses
    Route::get('/lists', [ShoppingListController::class, 'index'])->name('shopping-lists.index');
    Route::post('/lists', [ShoppingListController::class, 'store'])->name('shopping-lists.store');
    Route::get('/lists/{shoppingList}', [ShoppingListController::class, 'show'])->name('shopping-lists.show');
    Route::patch('/lists/{shoppingList}', [ShoppingListController::class, 'update'])->name('shopping-lists.update');
    Route::delete('/lists/{shoppingList}', [ShoppingListController::class, 'destroy'])->name('shopping-lists.destroy');
    Route::post('/lists/{shoppingList}/complete', [ShoppingListController::class, 'complete'])->name('shopping-lists.complete');

    // Routes pour les articles d'une liste
    Route::post('/lists/{shoppingList}/items', [ItemController::class, 'store'])->name('list-items.store');
    Route::patch('/lists/{shoppingList}/items/{item}', [ItemController::class, 'updateStatus'])->name('list-items.update');
    Route::delete('/lists/{shoppingList}/items/{item}', [ItemController::class, 'destroy'])->name('list-items.destroy');

    // Routes pour la pré-liste (articles récurrents)
    Route::get('/recurring-items', [RecurringItemController::class, 'index'])->name('recurring-items.index');
    Route::post('/recurring-items', [RecurringItemController::class, 'store'])->name('recurring-items.store');
    Route::delete('/recurring-items/{item}', [RecurringItemController::class, 'destroy'])->name('recurring-items.destroy');
    Route::post('/items/{item}/toggle-recurring', [ItemController::class, 'toggleRecurring'])->name('items.toggle-recurring');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
