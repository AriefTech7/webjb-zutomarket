<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Public store profile of an admin ("Owner Resmi" on the home page and /owner/{id}-{name}). Everything is
     * optional: without it the page shows the admin's name, photo and products.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('store_name', 50)->nullable();
            $table->string('store_owner_name', 60)->nullable();
            $table->text('store_bio')->nullable();
            $table->string('store_banner_path')->nullable();
            $table->string('store_whatsapp', 20)->nullable();
            $table->string('store_channel_url')->nullable();
            $table->boolean('store_visible')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['store_name', 'store_owner_name', 'store_bio', 'store_banner_path', 'store_whatsapp', 'store_channel_url', 'store_visible']);
        });
    }
};
