<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations to build the key-value settings table.
     */
    public function up(): void
    {
        Schema::create('system_settings_mipangilio', function (Blueprint $table) {
            $table->id();
            $table->string('setting_key')->unique(); // e.g., chama_name, currency_symbol, default_interest_rate
            $table->string('setting_display_label'); // Readable text on the UI form fields
            $table->text('setting_value')->nullable();
            $table->string('field_type_context')->default('text'); // text, number, textarea, select
            $table->string('settings_category_group')->default('general'); // general, credit, security
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('system_settings_mipangilio');
    }
};

