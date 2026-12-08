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
        Schema::create('user_academic_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('prefix_title')->nullable();
            $table->string('suffix_title')->nullable();
            $table->string('department')->nullable();
            $table->string('faculty')->nullable();
            $table->string('expertise')->nullable();
            $table->string('scopus_id')->nullable();
            $table->string('sinta_id')->nullable();
            $table->string('research_gate')->nullable();
            $table->string('linked_in')->nullable();
            $table->string('researcher_id')->nullable();
            $table->string('google_scholar_id')->nullable();
            $table->string('orchid_id')->nullable();
            $table->string('academia_edu_id')->nullable();
            $table->string('publon_id')->nullable();
            $table->string('garuda_id')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_academic_profiles');
    }
};
