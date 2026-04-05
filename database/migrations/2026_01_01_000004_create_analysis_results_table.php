<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analysis_results', function (Blueprint $table) {
            $table->id();
            $table->enum('algorithm_type', ['apriori', 'fpgrowth', 'eclat']);
            $table->json('parameters')->nullable(); // min_support, min_confidence
            $table->float('execution_time')->nullable(); // in seconds
            $table->float('memory_usage')->nullable(); // in MB
            $table->longText('rules_found')->nullable(); // JSON result
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analysis_results');
    }
};
