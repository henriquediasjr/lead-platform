<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('project_type');
            $table->decimal('budget', 12, 2)->nullable();
            $table->date('deadline')->nullable();
            $table->text('description')->nullable();
            $table->enum('status', ['new', 'contacted', 'qualified', 'proposal', 'negotiation', 'won', 'lost'])->default('new');
            $table->enum('score', ['cold', 'warm', 'hot'])->default('cold');
            $table->timestamps();

            $table->index('email');
            $table->index('status');
            $table->index('score');
            $table->index('project_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
