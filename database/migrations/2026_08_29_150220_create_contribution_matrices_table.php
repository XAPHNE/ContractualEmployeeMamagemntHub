<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('contribution_matrices', function (Blueprint $table) {
            $table->id();
            $table->string('employee_type');
            $table->string('grade')->nullable();
            $table->decimal('contribution_amount', 10, 2);
            $table->string('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->onUpdate('cascade')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->onUpdate('cascade')->nullOnDelete();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->onUpdate('cascade')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['employee_type', 'grade', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contribution_matrices');
    }
};

