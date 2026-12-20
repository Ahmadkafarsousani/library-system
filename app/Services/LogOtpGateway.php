<?php

namespace App\Services;

use App\Contracts\OtpGateway;
use Illuminate\Support\Facades\Log;

class LogOtpGateway implements OtpGateway
{
    public function send(string $phone, string $code): void
    {
        Log::info('OTP code generated', [
            'phone' => $phone,
            'code' => $code,
        ]);
    }
}
