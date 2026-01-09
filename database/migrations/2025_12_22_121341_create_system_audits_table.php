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
        Schema::create('system_audits', function (Blueprint $table) {
            $table->id();

            $table->uuid('complaint_id')->nullable(); // الشكوى (إن وجدت)
            $table->unsignedBigInteger('user_id')->nullable(); // المستخدم
            $table->string('user_role')->nullable(); // role وقت التنفيذ

            $table->string('action'); 

            $table->timestamps();
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('system_audits');
    }
};
