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
        Schema::create('rounds', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('slot')->unique();
            $table->string('status')->default('open');
            $table->timestamp('starts_at');
            $table->timestamp('betting_closes_at');
            $table->timestamp('rolls_at');
            $table->timestamp('result_at');
            $table->timestamp('ends_at');
            $table->json('dice')->nullable();
            $table->unsignedSmallInteger('bot_target')->nullable();
            $table->timestamp('settled_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'rolls_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rounds');
    }
};
