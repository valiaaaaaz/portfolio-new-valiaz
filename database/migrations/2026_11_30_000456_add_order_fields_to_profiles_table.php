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
        Schema::table('profiles', function (Blueprint $table) {
            $table->string('order_title')->default('Order');
            $table->text('order_subtitle')->nullable();
            $table->string('order_card_title')->default('Order Now');
            $table->text('order_card_text')->nullable();
            $table->string('order_button_label')->default('Mulai Order');
            $table->string('order_url')->nullable();
            $table->string('socmed_title')->default('Sosial Media');
            $table->text('socmed_subtitle')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            $table->dropColumn([
                'order_title', 'order_subtitle', 'order_card_title', 'order_card_text',
                'order_button_label', 'order_url', 'socmed_title', 'socmed_subtitle',
            ]);
        });
    }
};
