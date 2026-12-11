<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * API Login — Returns a Sanctum token for the mobile app.
     */
    public function apiLogin(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json(['error' => 'Invalid credentials'], 401);
        }

        if ($user->status !== 'active') {
            return response()->json(['error' => 'Account deactivated. Contact administrator.'], 403);
        }

        $token = $user->createToken('taxkrit-mobile-app')->plainTextToken;

        return response()->json([
            'success'  => true,
            'token'    => $token,
            'user'     => $user->only(['id', 'name', 'email', 'role', 'mobile']),
            'business' => $user->business?->only(['id', 'business_name', 'gstin', 'state_code', 'state_name', 'city', 'phone', 'upi_id']),
        ]);
    }
}
