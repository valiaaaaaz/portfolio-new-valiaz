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
        Schema::create('profiles', function (Blueprint $table) {
            $table->id();
            $table->string('profile_image')->nullable();
            $table->string('greeting')->default('Halo, Saya');
            $table->string('name_main')->default('App');
            $table->string('name_accent')->default('dod');
            $table->json('typewriter_texts')->nullable();
            $table->string('button_primary_label')->default('About Me');
            $table->string('button_secondary_label')->default('Appdod Community');
            $table->string('button_secondary_url')->nullable();
            $table->text('about_paragraph_1')->nullable();
            $table->text('about_paragraph_2')->nullable();
            $table->text('footer_text')->nullable();
            $table->json('service_texts')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('profiles');
    }
};
