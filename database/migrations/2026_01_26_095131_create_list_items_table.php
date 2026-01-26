<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('list_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shopping_list_id')->constrained()->onDelete('cascade');
            $table->foreignId('item_id')->constrained()->onDelete('cascade');
            $table->enum('status', ['pending', 'found', 'not_found'])->default('pending');
            $table->boolean('carry_over')->default(false); // Reporter à la prochaine liste
            $table->integer('order')->default(0); // Pour l'ordre d'affichage
            $table->integer('quantity')->default(1);
            $table->timestamps();

            $table->index(['shopping_list_id', 'status']);
            $table->unique(['shopping_list_id', 'item_id']); // Un article ne peut pas être en double dans une liste
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('list_items');
    }
};
