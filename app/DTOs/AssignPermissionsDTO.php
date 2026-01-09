<?php

namespace App\DTOs;

class AssignPermissionsDTO
{
    public function __construct(
        public readonly int $roleId,
        public readonly array $permissions
    ) {}
}
