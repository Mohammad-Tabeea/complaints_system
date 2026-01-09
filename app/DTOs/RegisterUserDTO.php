<?php

namespace App\DTOs;

class RegisterUserDTO
{
    public string $name;
    public string $last_name;
    public string $father_name;
    public string $email;
    public string $phone;
    public string $password;
    public ?string $role;

    public function __construct(array $data)
    {
        $this->name = $data['name'];
        $this->last_name = $data['last_name'];
        $this->father_name = $data['father_name'];
        $this->email = $data['email'];
        $this->phone = $data['phone'];
        $this->password = $data['password'];
        $this->role = $data['role'] ?? 'citizen';
    }
}
