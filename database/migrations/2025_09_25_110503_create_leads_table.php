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
            $table->string('portal')->nullable();
            $table->string('profile')->nullable();
            $table->string('type', 20)->nullable();

            // Status enum (stored as string)
            $table->string('status')->default('lead');

            $table->decimal('budget', 12, 2)->nullable();
            $table->enum('priority', ['low', 'medium', 'high'])->default('medium');

            // Foreign keys for users
            $table->foreignId('tech_manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('leads');
    }
};
