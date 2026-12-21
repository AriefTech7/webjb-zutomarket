<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A buyer can now chat with the store (owner_id null, answered by the super admin) and with each "Owner Resmi".
     * If an owner's account is removed, their chats stay readable for the super admin.
     */
    public function up(): void
    {
        Schema::table('chat_conversations', function (Blueprint $table) {
            $table->foreignId('owner_id')->nullable()->after('user_id')->constrained('users')->nullOnDelete();
            // Before dropping the old unique index: MySQL needs an index that starts with user_id for its foreign key.
            $table->unique(['user_id', 'owner_id']);
        });
        Schema::table('chat_conversations', function (Blueprint $table) {
            $table->dropUnique(['user_id']);
        });
    }

    public function down(): void
    {
        DB::table('chat_conversations')->whereNotNull('owner_id')->delete();
        Schema::table('chat_conversations', function (Blueprint $table) {
            $table->unique(['user_id']);
        });
        Schema::table('chat_conversations', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'owner_id']);
            $table->dropConstrainedForeignId('owner_id');
        });
    }
};
