<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bill_id')->constrained()->cascadeOnDelete();
            $table->string('name', 30);
            $table->string('whatsapp_number', 20)->nullable();
            $table->enum('status', ['unpaid', 'pending_verification', 'paid'])->default('unpaid');
            $table->unsignedInteger('reminder_count')->default(0);
            $table->timestamp('last_reminded_at')->nullable();
            $table->timestamps();

            $table->unique(['bill_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('participants');
    }
};
