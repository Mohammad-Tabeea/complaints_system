<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;

class DatabaseBackupController extends Controller
{
    public function backup(Request $request)
    {
        $user = Auth::user();

        // تحقق الدور
        if ($user->role === 'Admin') {
            return response()->json([
                'message' => 'Admins are not allowed to create backups.'
            ], 403);
        }

        // بيانات DB
        $dbName = config('database.connections.mysql.database');
        $dbUser = config('database.connections.mysql.username');
        $dbPass = config('database.connections.mysql.password');
        $dbHost = config('database.connections.mysql.host');

        $date = Carbon::now()->format('Y-m-d_H-i');
        $backupPath = storage_path("app/backups/db_backup_{$date}.sql");

        if (!is_dir(dirname($backupPath))) {
            mkdir(dirname($backupPath), 0755, true);
        }

        $mysqldumpPath = 'C:\xampp\mysql\bin\mysqldump.exe';
        $passPart = $dbPass ? "-p{$dbPass}" : "";

        $command = "\"{$mysqldumpPath}\" -h{$dbHost} -u{$dbUser} {$passPart} {$dbName} > \"{$backupPath}\"";

        exec($command, $output, $result);

        if ($result === 0) {
            return response()->json([
                'message' => 'Database backup created successfully.',
                'path' => $backupPath
            ]);
        } else {
            return response()->json([
                'message' => 'Database backup failed.'
            ], 500);
        }
    }
}
