<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

    public function up(): void
    {
        Schema::create('attachments', function (Blueprint $table) {
            $table->id();
            $table->uuid('complaint_id'); // يجب أن يطابق نوع complaints.id
            $table->string('file_path');
            $table->string('file_type')->nullable();
            $table->timestamps();
        });
    }


    public function down(): void
    {
        //
    }
};
