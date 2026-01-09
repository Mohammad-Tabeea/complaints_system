<?php


namespace App\Contracts;

use App\DTOs\ComplaintDTO;
use App\Models\Complaint;

interface ComplaintQueryInterface
{
    public function getUserComplaints(int $userId);
    
   // public function getDepartmentComplaints(int $departmentId);
}
