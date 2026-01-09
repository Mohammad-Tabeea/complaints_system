<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Complaint extends Model
{
    use HasFactory;

    public $incrementing = false;
    protected $keyType = 'string';
    protected $primaryKey = 'id';

    protected $fillable = [
        'id',
        'citizen_id',
        'department_id',
        'status_id',
        'title',
        'description',
        'location',
        'locked_by',
        'locked_at',
    ];

    protected $casts = [
        'id' => 'string',
        'department_id' => 'integer',
        'status_id' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (!$model->getKey()) {
                $model->{$model->getKeyName()} = (string) Str::uuid();
            }
        });
    }

    public function getRouteKeyName()
    {
        return 'id';
    }


    public function citizen()
    {
        return $this->belongsTo(User::class, 'citizen_id');
    }

    public function status()
    {
        return $this->belongsTo(Status::class, 'status_id');
    }

    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function attachments()
    {
        return $this->hasMany(Attachment::class, 'complaint_id');
    }

    public function reports()
    {
        return $this->hasMany(Report::class, 'complaint_id');
    }
    public function histories()
    {
        return $this->hasMany(ComplaintHistory::class, 'complaint_id', 'id');
    }







}
