<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

class EmailVerificationController extends Controller
{
    public function send(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user->hasVerifiedEmail()) {
            $user->sendEmailVerificationNotification();
        }

        return response()->json(['message' => 'If the address is not verified, a confirmation link has been sent.']);
    }

    public function verify(Request $request, int $id, string $hash)
    {
        $user = User::query()->findOrFail($id);
        abort_unless(hash_equals(sha1($user->getEmailForVerification()), $hash), 403);
        abort_unless(URL::hasValidSignature($request), 403, 'The verification link is invalid or expired.');

        if ($user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        $frontend = rtrim((string) env('FRONTEND_URL', config('app.url')), '/');

        return redirect($frontend.'/email-verified');
    }
}
