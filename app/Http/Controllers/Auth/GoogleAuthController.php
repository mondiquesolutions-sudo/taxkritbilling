<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\CommunicationConfig;
use App\Models\License;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class GoogleAuthController extends Controller
{
    /**
     * Redirect the user to Google OAuth2 consent screen
     */
    public function redirectToGoogle(Request $request)
    {
        $config = CommunicationConfig::first();
        $clientId = $config?->google_client_id ?: env('GOOGLE_CLIENT_ID', '');

        if (empty($clientId)) {
            return redirect()->route('login')
                ->with('error', 'Google OAuth is not configured yet. SuperAdmin can add Google Client ID & Secret in SuperAdmin Mail/Communication Settings.');
        }

        $redirectUri = route('auth.google.callback');
        $state = Str::random(40);
        session(['google_oauth_state' => $state]);

        $query = http_build_query([
            'client_id'     => $clientId,
            'redirect_uri'  => $redirectUri,
            'response_type' => 'code',
            'scope'         => 'openid email profile',
            'access_type'   => 'online',
            'prompt'        => 'select_account',
            'state'         => $state,
        ]);

        return redirect('https://accounts.google.com/o/oauth2/v2/auth?' . $query);
    }

    /**
     * Handle callback from Google OAuth2
     */
    public function handleGoogleCallback(Request $request)
    {
        if ($request->has('error')) {
            return redirect()->route('login')->with('error', 'Google Sign-in was cancelled or encountered an error.');
        }

        $code = $request->query('code');
        if (empty($code)) {
            return redirect()->route('login')->with('error', 'Authorization code not returned by Google.');
        }

        $config = CommunicationConfig::first();
        $clientId     = $config?->google_client_id ?: env('GOOGLE_CLIENT_ID', '');
        $clientSecret = $config?->google_client_secret ?: env('GOOGLE_CLIENT_SECRET', '');
        $redirectUri  = route('auth.google.callback');

        if (empty($clientId) || empty($clientSecret)) {
            return redirect()->route('login')->with('error', 'Google OAuth credentials missing.');
        }

        try {
            // 1. Exchange authorization code for access token
            $ch = curl_init('https://oauth2.googleapis.com/token');
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => http_build_query([
                    'code'          => $code,
                    'client_id'     => $clientId,
                    'client_secret' => $clientSecret,
                    'redirect_uri'  => $redirectUri,
                    'grant_type'    => 'authorization_code',
                ]),
                CURLOPT_HTTPHEADER     => ['Content-Type: application/x-www-form-urlencoded'],
                CURLOPT_TIMEOUT        => 10,
                CURLOPT_SSL_VERIFYPEER => false,
            ]);
            $tokenRes = curl_exec($ch);
            curl_close($ch);

            $tokenData = json_decode($tokenRes, true);
            $accessToken = $tokenData['access_token'] ?? null;
            if (!$accessToken) {
                throw new \Exception("Could not retrieve access token from Google.");
            }

            // 2. Fetch User Profile Info
            $ch = curl_init('https://www.googleapis.com/oauth2/v3/userinfo');
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER     => [
                    'Authorization: Bearer ' . $accessToken,
                    'Accept: application/json',
                ],
                CURLOPT_TIMEOUT        => 10,
                CURLOPT_SSL_VERIFYPEER => false,
            ]);
            $userRes = curl_exec($ch);
            curl_close($ch);

            $googleUser = json_decode($userRes, true);
            $email    = $googleUser['email'] ?? null;
            $googleId = $googleUser['sub'] ?? null;
            $name     = $googleUser['name'] ?? ($googleUser['given_name'] ?? 'Google User');
            $picture  = $googleUser['picture'] ?? null;

            if (empty($email)) {
                throw new \Exception("Google account did not return an email address.");
            }

            // 3. Find or Create User & Business
            $user = User::where('email', $email)->orWhere('google_id', $googleId)->first();

            if ($user) {
                // Update Google credentials & login
                $user->update([
                    'google_id'     => $googleId,
                    'avatar'        => $picture ?: $user->avatar,
                    'last_login_at' => now(),
                ]);
            } else {
                // New User: Auto Register Business & User
                $user = DB::transaction(function () use ($name, $email, $googleId, $picture) {
                    $business = Business::create([
                        'business_name'      => $name . "'s Business",
                        'trade_name'         => $name,
                        'business_type'      => 'private_limited',
                        'email'              => $email,
                        'state_name'         => 'Delhi',
                        'state_code'         => '07',
                        'currency_code'      => 'INR',
                        'currency_symbol'    => '₹',
                        'invoice_prefix'     => 'INV-',
                        'quotation_prefix'   => 'QUO-',
                        'purchase_prefix'    => 'PUR-',
                        'invoice_theme'      => 'eway_bill_standard',
                        'is_active'          => true,
                    ]);

                    $newUser = User::create([
                        'business_id'   => $business->id,
                        'name'          => $name,
                        'email'         => $email,
                        'password'      => Hash::make(Str::random(32)),
                        'role'          => 'business_admin',
                        'google_id'     => $googleId,
                        'avatar'        => $picture,
                        'is_active'     => true,
                        'last_login_at' => now(),
                    ]);

                    // Grant Trial / Starter License
                    $plan = SubscriptionPlan::first();
                    License::create([
                        'business_id'          => $business->id,
                        'subscription_plan_id' => $plan?->id,
                        'license_key'          => License::generateUniqueLicenseKey(),
                        'status'               => 'active',
                        'starts_at'            => now(),
                        'expires_at'           => now()->addDays(30),
                        'max_users'            => 5,
                        'max_android_devices'  => 3,
                        'allowed_modules'      => ['sales', 'purchases', 'inventory', 'gst', 'accounting', 'banking'],
                        'notes'                => 'Auto-created via Google Sign-up',
                    ]);

                    return $newUser;
                });
            }

            // 4. Authenticate User
            Auth::login($user, true);

            // Redirect based on role
            if ($user->isSuperAdmin()) {
                return redirect()->route('superadmin.dashboard')
                    ->with('success', "Signed in with Google successfully as SuperAdmin ({$user->name})!");
            }

            return redirect()->route('dashboard')
                ->with('success', "Welcome to TaxKrit GST ERP, {$user->name}!");

        } catch (\Throwable $e) {
            Log::error("Google OAuth error: " . $e->getMessage());
            return redirect()->route('login')
                ->with('error', "Google authentication failed: " . $e->getMessage());
        }
    }
}
