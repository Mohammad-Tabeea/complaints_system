<?php

namespace App\Contracts;


use App\DTOs\ComplaintDTO;
use App\Models\Complaint; 

interface ComplaintMutationInterface
{
    public function updateByUser(ComplaintDTO $dto);
    public function updateByEmployee(ComplaintStatusDTO $dto);
}