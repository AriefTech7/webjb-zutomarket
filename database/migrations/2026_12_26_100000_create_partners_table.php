<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * "Partner Resmi" on the Layanan page (/owner): partner stores the super admin lists by hand
     * (Admin > Partner Resmi). They are not Owner Web admins and have no login.
     */
    public function up(): void
    {
        Schema::create('partners', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            $table->string('note', 80)->nullable();
            $table->string('whatsapp', 20);
            $table->string('poster_path')->nullable();
            $table->boolean('is_visible')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partners');
    }
};
