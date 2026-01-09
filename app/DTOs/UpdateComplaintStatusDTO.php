<?php

namespace App\DTOs;

class UpdateComplaintStatusDTO
{

     public function __construct(
         public readonly int $status_id,
         public readonly string $complaint_id
     ) {}
}
