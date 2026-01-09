<?php
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('system_audits', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->change();

            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->nullOnDelete(); // إذا انحذف المستخدم ما ينكسر السجل
        });
    }

    public function down(): void
    {
        Schema::table('system_audits', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
        });
    }
};
