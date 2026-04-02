<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // foreignId - bu guruhni bog'lash uchun
            // constrained - groups jadvali bilan munosabat o'rnatadi
            // nullOnDelete - guruh o'chirilsa, talabaning group_id-si null bo'lib qoladi (talaba o'chib ketmaydi)
            $table->foreignId('group_id')
                ->nullable()
                ->after('organization_id') // Tartib uchun organization_id dan keyin qo'yamiz
                ->constrained('groups')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Avval foreign keyni, keyin ustunni o'chiramiz
            $table->dropForeign(['group_id']);
            $table->dropColumn('group_id');
        });
    }
};