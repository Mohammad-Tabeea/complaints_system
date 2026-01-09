<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('system_audits', function (Blueprint $table) {

            // مستوى الحدث
            $table->enum('level', ['info', 'warning', 'error', 'critical'])
                ->default('info')
                ->after('action');

            // سياق إضافي (تفاصيل مرنة)
            $table->json('context')
                ->nullable()
                ->after('level');

            // IP Address
            $table->string('ip_address', 45)
                ->nullable()
                ->after('context');

            // Route / Endpoint
            $table->string('route')
                ->nullable()
                ->after('ip_address');

            // User Agent (اختياري لكنه احترافي)
            $table->text('user_agent')
                ->nullable()
                ->after('route');
        });
    }

    public function down(): void
    {
        Schema::table('system_audits', function (Blueprint $table) {
            $table->dropColumn([
                'level',
                'context',
                'ip_address',
                'route',
                'user_agent',
            ]);
        });
    }
};
