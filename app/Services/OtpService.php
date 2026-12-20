<?php

namespace App\Services;

use App\Contracts\OtpGateway;
use App\Models\OtpCode;
use Illuminate\Support\Facades\Hash;
use Random\RandomException;

class OtpService
{
    private OtpGateway $gateway;

    public function __construct(OtpGateway $gateway) {
        $this->gateway = $gateway;

    }

    /**
     * @throws RandomException
     */
    public function send(string $phone): void
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);


        OtpCode::updateOrCreate(
            ['phone' => $phone],
            [
                'code_hash'  => Hash::make($code),
                'expires_at' => now()->addMinutes(5),
                'attempts'   => 0,
            ]
        );


        $this->gateway->send($phone, $code);
    }

    public function verify(string $phone, string $code): bool
    {
        $record = OtpCode::where('phone', $phone)->first();

       if (! $record || $record->expires_at->isPast() || $record->attempts >= 5) {
            return false;
        }

        if (! Hash::check($code, $record->code_hash)) {
            $record->increment('attempts');
            return false;
        }

        $record->delete();

        return true;
    }
}
