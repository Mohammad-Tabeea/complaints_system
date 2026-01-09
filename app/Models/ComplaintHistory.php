<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ComplaintHistory extends Model
{
    protected $table = 'complaint_history';

    protected $fillable = [
        'id',
        'complaint_id',
        'citizen_id',
        'department_id',
        'status_id',
        'title',
        'description',
        'location',
        'action'
    ];

    public function complaint()
    {
        return $this->belongsTo(Complaint::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
