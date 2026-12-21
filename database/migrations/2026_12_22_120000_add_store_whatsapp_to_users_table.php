<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Public WhatsApp number of an owner ("62812…"): "Hubungi Owner" on their store page opens it. */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('store_whatsapp', 15)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('store_whatsapp');
        });
    }
};
