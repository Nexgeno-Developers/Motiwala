<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One row per day with the 22KT gold rate (per gram) saved that day, so the
 * dashboard can chart the rate over time. business_settings keeps only the
 * current rate and overwrites it on every save.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gold_rate_history', function (Blueprint $table) {
            $table->id();
            $table->date('rate_date')->unique();
            $table->decimal('rate', 10, 2);
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });

        // Start the history with the rate that is set today.
        $rate = DB::table('business_settings')->where('type', 'gold_rate_in_1gram_per_day')->value('value');
        if (is_numeric($rate) && $rate > 0) {
            DB::table('gold_rate_history')->insert([
                'rate_date' => now()->toDateString(),
                'rate' => $rate,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('gold_rate_history');
    }
};
