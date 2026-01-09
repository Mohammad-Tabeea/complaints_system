<?php
namespace App\DTOs;

class RoleDTO
{
    public string $name;

    public function __construct(string $name)
    {
        $this->name = $name;
    }

}
