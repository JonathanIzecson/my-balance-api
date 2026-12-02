<?php

namespace App\Http\Controllers\Auth\Session;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\UserResource;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function __invoke(LoginRequest $request)
    {
        if (! Auth::guard('web')->attempt($request->only('email', 'password'))) {
            return response()->json(['message' => __('auth.failed')], 401);
        }
        $request->session()->regenerate();

        return response()->json([
            'message' => __('auth.login_success'),
            'user' => UserResource::make(Auth::guard('web')->user()),
        ]);
    }
}
