<?php
namespace App\Contracts;
interface OtpGateway
{
    public function send(string $phone,string $code);
}
