<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Attachment extends Model
{
    use HasFactory;

    protected $fillable = [
        'complaint_id',
        'file_path',
        'file_type',
    ];

    /**
     * العلاقة مع الشكوى
     */
    public function complaint()
    {
        return $this->belongsTo(Complaint::class);
    }

    /**
     * Accessor للحصول على URL كامل للمرفق
     */
    public function getUrlAttribute(): ?string
    {
        if (!$this->file_path) {
            return null;
        }

        // يستخدم الـ disk الافتراضي من .env (FILESYSTEM_DISK)
        return Storage::url($this->file_path);
    }
}
