<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            $table->string('receipt_image_path')->nullable()->after('qris_image_path');
            $table->boolean('is_self_claim')->default(true)->after('is_nagih_active');
            $table->boolean('is_locked')->default(false)->after('is_self_claim');
        });
    }

    public function down(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            $table->dropColumn(['receipt_image_path', 'is_self_claim', 'is_locked']);
        });
    }
};
