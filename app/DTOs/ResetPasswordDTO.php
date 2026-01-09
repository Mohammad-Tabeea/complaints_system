<?php

namespace App\DTOs;

class ResetPasswordDTO
{
    public string $otp;
    public string $password;

    public function __construct(array $data)
    {
        $this->otp = $data['otp'];
        $this->password = $data['password'];
    }
}
