<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('job_title');
            $table->text('job_description')->nullable();
            $table->string('client_name');
            $table->string('portal'); // e.g. upwork, freelancer
            // "checkbox" style types; allow multiple via JSON ["invite","bid"]
            $table->string('type', 20)->nullable();

            // Status enum (stored as string)
            $table->string('status')->default('lead');

            // Assignment
            $table->foreignId('tech_manager_id')->nullable()->constrained('users')->nullOnDelete();

            // Audit (optional)
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('leads');
    }
};

