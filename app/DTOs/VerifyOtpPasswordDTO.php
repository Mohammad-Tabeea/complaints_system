<?php

namespace App\DTOs;

class VerifyOtpPasswordDTO
{

    public string $email;
    public string $otp;

    public function __construct(array $data)
    {
        $this->email = $data['email'];
        $this->otp = $data['otp'];
    }
}
