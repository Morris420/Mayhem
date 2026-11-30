<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Account keys: a secret like MAYH-7K2Q-9XWD-M4TR-PB6N that signs a phone (or a browser)
 * into an existing account without a username/password. Only a SHA-256 hash is stored,
 * so a leaked database does not leak working keys.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'account_key_hash')) {
                $table->string('account_key_hash', 64)->nullable()->unique()->after('password');
                $table->timestamp('account_key_created_at')->nullable()->after('account_key_hash');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['account_key_hash']);
            $table->dropColumn(['account_key_hash', 'account_key_created_at']);
        });
    }
};
