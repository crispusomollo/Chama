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
        Schema::dropIfExists('malipo_records');
        Schema::dropIfExists('deni_applications');
        Schema::dropIfExists('system_settings_mipangilio');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
