<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Allow staff/officials on `users` to belong to a default chama (nullable for super-admins)
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('chama_id')
                  ->nullable()
                  ->after('id')
                  ->constrained('chamas')
                  ->nullOnDelete();
        });

        // 2. Allow a borrower (member) to optionally link to a login account on `users`
        Schema::table('borrowers', function (Blueprint $table) {
            $table->foreignId('user_id')
                  ->nullable()
                  ->unique() // Ensures one user account cannot accidentally link to two member profiles
                  ->after('chama_id')
                  ->constrained('users')
                  ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('borrowers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('chama_id');
        });
    }
};
