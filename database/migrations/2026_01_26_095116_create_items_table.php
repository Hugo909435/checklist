<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('photo_path')->nullable(); // Chemin vers la photo
            $table->boolean('is_recurring')->default(false); // Pour la pré-liste
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->timestamps();

            $table->index(['user_id', 'is_recurring']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
