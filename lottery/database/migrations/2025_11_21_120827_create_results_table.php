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
        Schema::create('results', function (Blueprint $table) {
            $table->id();
            $table->string('set', 20)->comment('SET Index Value (e.g., 1,200.56)');
            $table->string('value', 20)->comment('Value (e.g., 30.45B)');
            $table->string('number', 2)->comment('Calculated two-digit number (e.g., 65)');
            $table->string('status', 50)->nullable()->comment('Stock market status (e.g., OPEN/CLOSED)');
            $table->string('open_time', 5)->comment('The official open time slot (e.g., 12:00 or 16:00)');
            $table->timestamp('recorded_at')->useCurrent();
            $table->unique(['open_time', 'recorded_at']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('results');
    }
};
