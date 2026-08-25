<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use App\Notifications\VerifyAccountNotification;
use App\Notifications\OwnerPasswordResetNotification;

class UserController extends Controller
{
    /**
     * Handle login and return user details.
     * Strictly verifies database credentials with Hash::check.
     */
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|string|email',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid email or password format.'
            ], 422);
        }

        $user = User::where('email', strtolower(trim($request->email)))->first();

        // Strict password check against database hash
        if ($user && Hash::check($request->password, $user->password)) {
            // Non-owner users must verify their email address before logging in
            if ($user->role !== 'owner' && is_null($user->email_verified_at)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Your account has not been verified yet. Please check your email for the verification link sent when your account was created.'
                ], 403);
            }

            return response()->json([
                'success' => true,
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role
                ]
            ]);
        }

        return response()->json(['success' => false, 'message' => 'Invalid email or password.'], 401);
    }

    /**
     * Display a listing of non-owner accounts.
     */
    public function index()
    {
        $users = User::whereIn('role', ['manager', 'cashier'])
                     ->orderBy('role')
                     ->orderBy('name')
                     ->get(['id', 'name', 'email', 'role', 'email_verified_at', 'created_at']);
                     
        return response()->json([
            'success' => true,
            'users' => $users
        ]);
    }

    /**
     * Store a newly created account with strong password enforcement.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => [
                'required',
                'string',
                Password::min(8)
                    ->mixedCase()
                    ->numbers()
                    ->symbols(),
            ],
            'role' => 'required|in:manager,cashier',
        ], [
            'password.min' => 'Password must be at least 8 characters long and contain uppercase, lowercase, numbers, and symbols.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first() ?: 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $user = User::create([
            'name' => $request->name,
            'email' => strtolower(trim($request->email)),
            'password' => Hash::make($request->password),
            'role' => $request->role,
            'email_verified_at' => null, // Unverified until user clicks email link
        ]);

        // Build the signed verification URL
        $verificationUrl = \Illuminate\Support\Facades\URL::temporarySignedRoute(
            'verification.verify',
            \Carbon\Carbon::now()->addHours(24),
            [
                'id'   => $user->getKey(),
                'hash' => sha1($user->getEmailForVerification()),
            ]
        );

        \Log::info("ACCOUNT VERIFICATION LINK FOR {$user->email}: {$verificationUrl}");

        $emailSent = true;
        try {
            $user->notify(new VerifyAccountNotification());
        } catch (\Exception $e) {
            $emailSent = false;
            \Log::error('Failed sending verification email: ' . $e->getMessage());
        }

        $message = ucfirst($request->role) . ' account created successfully.';
        if ($emailSent) {
            $message .= ' A verification link has been sent to ' . $user->email . '.';
        } else {
            $message .= ' Account created. Manual activation available in Accounts list.';
        }

        return response()->json([
            'success'          => true,
            'message'          => $message,
            'email_sent'       => $emailSent,
            'verification_url' => $verificationUrl,
            'user' => [
                'id'                => $user->id,
                'name'              => $user->name,
                'email'             => $user->email,
                'role'              => $user->role,
                'email_verified_at' => $user->email_verified_at,
                'created_at'        => $user->created_at,
            ]
        ], 201);
    }

    /**
     * Manually activate/verify a staff/manager account.
     */
    public function activate($id)
    {
        $user = User::findOrFail($id);
        $user->email_verified_at = now();
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Account for ' . $user->name . ' has been activated successfully!'
        ]);
    }

    /**
     * Handle Email Verification Link clicks.
     */
    public function verifyEmail(Request $request, $id, $hash)
    {
        $user = User::findOrFail($id);

        if (!hash_equals(sha1($user->getEmailForVerification()), (string) $hash)) {
            return response()->view('account-verified', [
                'status' => 'error',
                'message' => 'Invalid verification link.'
            ], 400);
        }

        if ($user->hasVerifiedEmail()) {
            return response()->view('account-verified', [
                'status' => 'already_verified',
                'message' => 'Your account is already verified! You can log in now.'
            ]);
        }

        $user->markEmailAsVerified();

        return response()->view('account-verified', [
            'status' => 'success',
            'message' => 'Your account has been successfully verified! You can now log in.'
        ]);
    }

    /**
     * Handle Forgot Password request from login page.
     */
    public function forgotPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email'
        ]);

        $email = strtolower(trim($request->email));
        $user = User::where('email', $email)->first();

        if (!$user) {
            // Return uniform success response to prevent user enumeration
            return response()->json([
                'success' => true,
                'message' => 'If an account exists with that email, a password reset link has been dispatched.'
            ]);
        }

        // Generate password reset token
        $token = Str::random(60);
        DB::table('password_resets')->updateOrInsert(
            ['email' => $email],
            [
                'email' => $email,
                'token' => Hash::make($token),
                'created_at' => now()
            ]
        );

        $resetUrl = url('/reset-password?token=' . $token . '&email=' . urlencode($email));
        \Log::info("PASSWORD RESET LINK FOR {$email}: {$resetUrl}");

        try {
            $user->notify(new OwnerPasswordResetNotification($token));
        } catch (\Exception $e) {
            \Log::error('Failed sending password reset email: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Mail delivery error. Please verify SMTP settings.'
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'A password reset link has been sent to ' . $email . '. Please check your email inbox.'
        ]);
    }

    /**
     * Handle Reset Password completion with strong password enforcement.
     */
    public function resetPassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'token' => 'required|string',
            'password' => [
                'required',
                'string',
                Password::min(8)
                    ->mixedCase()
                    ->numbers()
                    ->symbols(),
                'confirmed'
            ],
        ], [
            'password.min' => 'Password must be at least 8 characters long and contain uppercase, lowercase, numbers, and symbols.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first() ?: 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $email = strtolower(trim($request->email));
        $record = DB::table('password_resets')->where('email', $email)->first();

        if (!$record || !Hash::check($request->token, $record->token)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired password reset token.'
            ], 400);
        }

        $user = User::where('email', $email)->first();
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found.'
            ], 404);
        }

        $user->password = Hash::make($request->password);
        $user->save();

        DB::table('password_resets')->where('email', $email)->delete();

        return response()->json([
            'success' => true,
            'message' => 'Password has been reset successfully. You can now log in.'
        ]);
    }

    /**
     * Update the specified user's password with strong password validation.
     */
    public function updatePassword(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'password' => [
                'required',
                'string',
                Password::min(8)
                    ->mixedCase()
                    ->numbers()
                    ->symbols(),
            ],
        ], [
            'password.min' => 'Password must be at least 8 characters long and contain uppercase, lowercase, numbers, and symbols.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Password does not meet security requirements.',
                'errors' => $validator->errors()
            ], 422);
        }

        $user = User::findOrFail($id);
        
        // Prevent modifying owner credentials through staff management endpoint
        if ($user->role === 'owner') {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized action: Owner credentials cannot be modified here.'
            ], 403);
        }

        $user->password = Hash::make($request->password);
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Password updated successfully for ' . $user->name . '.'
        ]);
    }

    /**
     * Remove the specified account.
     */
    public function destroy($id)
    {
        $user = User::findOrFail($id);
        
        if ($user->role === 'owner') {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized action: Owner account cannot be deleted.'
            ], 403);
        }

        $user->delete();

        return response()->json([
            'success' => true,
            'message' => 'Account deleted successfully.'
        ]);
    }

    /**
     * Update Void PIN for the owner (strictly 4 digits numeric).
     */
    public function updateVoidPin(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'pin' => 'required|string|digits:4'
        ], [
            'pin.digits' => 'Void PIN must be exactly 4 numeric digits.'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Void PIN must be exactly 4 numeric digits.',
                'errors' => $validator->errors()
            ], 422);
        }

        $owner = User::where('role', 'owner')->first();
        if (!$owner) {
            return response()->json(['success' => false, 'message' => 'Owner account not found.'], 404);
        }

        $owner->void_pin = Hash::make($request->pin);
        $owner->save();

        return response()->json(['success' => true, 'message' => 'Void PIN updated successfully.']);
    }

    /**
     * Verify Void PIN with strict rate-limiting support.
     */
    public function verifyVoidPin(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'pin' => 'required|string|digits:4'
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => 'Invalid PIN format.'], 422);
        }

        $owner = User::where('role', 'owner')->first();
        if (!$owner || !$owner->void_pin) {
            return response()->json(['success' => false, 'message' => 'Void PIN not configured.'], 400);
        }

        if (Hash::check($request->pin, $owner->void_pin)) {
            return response()->json(['success' => true]);
        }

        return response()->json(['success' => false, 'message' => 'Invalid Void PIN.'], 401);
    }
}
