<?php
namespace App\DTOs;

class ComplaintViewDTO
{
    public function __construct(
        public string $id,
        public int $citizen_id,
        public ?int $department_id,
        public int $status_id,
        public string $title,
        public string $description,
        public ?string $location,
        public array $attachments = [],
    ) {}
}
