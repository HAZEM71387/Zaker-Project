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
        // Delete existing chats that don't have a user (orphaned data)
        \DB::table('chats')->delete();
        
        // Check if column exists, if so drop it first (without foreign key)
        if (Schema::hasColumn('chats', 'user_id')) {
            Schema::table('chats', function (Blueprint $table) {
                $table->dropColumn('user_id');
            });
        }
        
        Schema::table('chats', function (Blueprint $table) {
            $table->foreignId('user_id')->after('id')->constrained('users')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('chats', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropColumn('user_id');
        });
    }
};
