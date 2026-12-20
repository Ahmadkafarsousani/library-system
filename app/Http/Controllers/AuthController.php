<?php

namespace App\Http\Controllers;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResendOtpRequest;
use App\Http\Requests\Auth\VerifyOtpRequest;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    private OtpService $otpService;

    public function __construct(OtpService $otpService){
        $this->otpService = $otpService;
    }

 public function register(RegisterRequest $request)
    {
        $data=$request->validated();
        $user=User::create([
            'name'=>$data['name'],
            'phone'=>$data['phone'],
            'password'=>Hash::make($data['password']),
            'phone_verified_at'=>null,
        ]);
        $this->otpService->send($user->phone);

        return response()->json(['message' => 'The account has been created and a verification code has been sent.'], 201);
    }

    public function verifyOtp(VerifyOtpRequest $request){
        $data=$request->validated();
        //Otp Code End (<-> <->)
        if(! $this->otpService->verify($data['phone'],$data['code']))//not true
            {
                return response()->json(['message'=>'The verification code is incorrect or has expired.'],422);
            }
        $user=User::where('phone',$data['phone'])->firstOrFail();
        if(! $user->phone_verified_at){
            $user->forceFill(['phone_verified_at'=>now()])->save();
        }
        $token=$user->createToken('api')->plainTextToken;
        return response()->json([
            'message'=>'The account has been successfully activated.',
            'token'   => $token,
            'user'    => $user,
        ],200);

    }

    public function login(LoginRequest $request)
    {
        $data = $request->validated();

        $user = User::where('phone', $data['phone'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json([
                'message' => 'The login credentials are incorrect.',
            ], 401);
        }

        if (! $user->phone_verified_at) {
            return response()->json([
                'message' => 'Please verify your phone number via OTP before logging in.',
            ], 403);
        }

        $token = $user->createToken('api')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user'  => $user,
        ]);
    }
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'You have been logged out successfully.',
        ],200);
    }

    public function resendOtp(ResendOtpRequest $request)
    {
        $phone = $request->validated()['phone'];
        $user = User::where('phone', $phone)->firstOrFail();

        if ($user->phone_verified_at) {
            return response()->json([
                'message' => 'This account is already activated.',
            ], 409);
        }

        $this->otpService->send($user->phone);

        return response()->json([
            'message' => 'A new verification code has been sent.',
        ], 200);
    }
}
