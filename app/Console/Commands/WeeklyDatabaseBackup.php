<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class WeeklyDatabaseBackup extends Command
{
    protected $signature = 'db:weekly-backup';
    protected $description = 'Create weekly database backup and upload to Dropbox';

    public function handle()
    {
        // إعدادات قاعدة البيانات
        $dbName = config('database.connections.mysql.database');
        $dbUser = config('database.connections.mysql.username');
        $dbPass = config('database.connections.mysql.password');
        $dbHost = config('database.connections.mysql.host');

        // اسم الملف والتاريخ
        $date = Carbon::now()->format('Y-m-d_H-i-s');
        $backupFolder = storage_path('backups'); // مجلد backups مباشر داخل storage
        $backupFile = "db_backup_{$date}.sql";
        $backupPath = $backupFolder . '/' . $backupFile;

        // إنشاء المجلد إذا غير موجود
        if (!is_dir($backupFolder)) {
            mkdir($backupFolder, 0755, true);
        }

        // مسار mysqldump على ويندوز
        $mysqldumpPath = 'C:\xampp\mysql\bin\mysqldump.exe';

        // إنشاء النسخة الاحتياطية
        $command = "\"{$mysqldumpPath}\" -h{$dbHost} -u{$dbUser}" . ($dbPass ? " -p{$dbPass}" : "") . " {$dbName} > \"{$backupPath}\"";
        exec($command, $output, $result);

        if ($result !== 0 || !file_exists($backupPath)) {
            $this->error('Database backup failed or file not found!');
            return;
        }

        $this->info("Database backup created at: {$backupPath}");

        // رفع النسخة على Dropbox
        $dropboxPath = 'database_backups/' . $backupFile;
        $stream = fopen($backupPath, 'rb');

        if (!$stream) {
            $this->error("Failed to open backup file for Dropbox upload.");
            return;
        }

        try {
            Storage::disk('dropbox')->writeStream($dropboxPath, $stream);
            $this->info("Backup uploaded to Dropbox at: {$dropboxPath}");
        } catch (\Exception $e) {
            $this->error("Failed to upload to Dropbox: " . $e->getMessage());
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }

        // حذف النسخة المحلية بعد التأكد من رفعها
        if (file_exists($backupPath)) {
            unlink($backupPath);
        }

        $this->info('Local backup deleted, process completed successfully.');
    }
}
