<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('loans', function (Blueprint $table) {

            $table->decimal(
                'requested_amount',
                12,
                2
            )->nullable()->after('borrower_id');

            $table->decimal(
                'approved_amount',
                12,
                2
            )->nullable()->after('requested_amount');

        });
    }

    public function down(): void
    {
        Schema::table('loans', function (Blueprint $table) {

            $table->dropColumn([

                'requested_amount',
                'approved_amount'

            ]);

        });
    }
};
