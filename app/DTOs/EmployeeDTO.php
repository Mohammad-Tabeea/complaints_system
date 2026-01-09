<?php

namespace App\DTOs;

class EmployeeDTO
{
    public function __construct(
        public string $name,
        public string $last_name,
        public string $father_name,
        public string $email,
        public ?string $phone,
        public string $password,
        public string $role,
    ) {}
}
