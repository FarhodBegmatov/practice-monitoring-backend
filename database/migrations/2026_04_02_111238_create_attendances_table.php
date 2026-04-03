<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('group_id')->constrained('groups')->onDelete('cascade');
            $table->foreignId('supervisor_id')->constrained('users')->onDelete('cascade'); // Davomatni kim olgani

            $table->date('date'); // Davomat kuni
            $table->enum('status', ['present', 'absent', 'late'])->default('absent');

            // Geolokatsiya ma'lumotlari (Talaba qayerdan belgi qo'ydi?)
            $table->decimal('lat', 10, 8)->nullable();
            $table->decimal('lng', 11, 8)->nullable();
            $table->integer('distance')->nullable(); // Guruh markazidan necha metr uzoqlikda

            $table->timestamps();

            // Bir talaba bir kunda bitta guruhda faqat bir marta davomat qilinishi kerak
            $table->unique(['student_id', 'group_id', 'date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
