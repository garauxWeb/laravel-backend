<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the tasks table with foreign keys
     * to users and categories.
     */
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('category_id')->constrained()->onDelete('restrict');
            $table->string('project')->nullable();
            $table->string('title');
            $table->text('description')->nullable();
            $table->date('deadline')->nullable()->index();
            $table->enum('priority', ['low', 'medium', 'high'])->default('medium');
            $table->boolean('completed')->default(false)->index();
            $table->timestamps();

            // Composite index for the most common query pattern:
            // show my tasks filtered by category.
            $table->index(['user_id', 'category_id']);
            $table->index(['user_id', 'project']);
        });
    }

    /**
     * Drop the tasks table.
     */
    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
