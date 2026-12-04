<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tags for planned meals (such as lunch, dinner, dessert), per household, and the optional tag on a meal.
     * A meal gets its tag when it is planned and loses it when it is taken off its day.
     */
    public function up(): void
    {
        Schema::create('meal_tags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('context_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->timestamps();

            $table->unique(['context_id', 'name']);
        });

        Schema::table('meals', function (Blueprint $table) {
            $table->foreignId('tag_id')->nullable()->after('calendar_date_id')->constrained('meal_tags')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('meals', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tag_id');
        });

        Schema::dropIfExists('meal_tags');
    }
};
