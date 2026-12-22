<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AccountDeletionService;
use App\Services\OtpService;
use Illuminate\Http\Request;

/**
 * maqsusi.care/delete-account: the web link for Google Play's Data safety
 * form. People confirm their phone number with an SMS code and delete the
 * account without opening the app.
 */
class AccountDeletionController extends Controller
{
    private const SESSION_KEY = 'delete_account_user_id';

    public function index(Request $request)
    {
        $user = $this->signedIn($request);

        return view('site.delete-account', [
            'user' => $user,
            'deleted' => (bool) $request->session()->get('account_deleted'),
        ]);
    }

    public function sendOtp(Request $request, OtpService $otp)
    {
        $data = $request->validate(['mobile_number' => 'required|digits_between:10,15']);

        $user = $this->findUser($data['mobile_number']);
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'No Mcare+ or Mcare+ Partner account uses this number.',
            ], 404);
        }

        if ($error = $otp->send($data['mobile_number'])) {
            return response()->json(['success' => false, 'message' => $error[0]], $error[2]);
        }

        return response()->json(['success' => true]);
    }

    public function verifyOtp(Request $request, OtpService $otp)
    {
        $data = $request->validate([
            'mobile_number' => 'required|digits_between:10,15',
            'otp' => 'required|digits:4',
        ]);

        $result = $otp->check($data['mobile_number'], $data['otp']);
        if ($result !== 'ok') {
            $messages = [
                'invalid' => 'That code is not right. Please try again.',
                'expired' => 'That code has expired. Please ask for a new one.',
                'locked' => 'Too many wrong attempts. Please ask for a new code.',
            ];

            return response()->json(['success' => false, 'message' => $messages[$result]], $result === 'locked' ? 429 : 401);
        }

        $user = $this->findUser($data['mobile_number']);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'No Mcare+ or Mcare+ Partner account uses this number.'], 404);
        }

        $request->session()->regenerate();
        $request->session()->put(self::SESSION_KEY, $user->id);

        return response()->json(['success' => true]);
    }

    public function confirm(Request $request, AccountDeletionService $deletion)
    {
        $request->validate(['confirm' => 'accepted']);

        $user = $this->signedIn($request);
        if (!$user) {
            return redirect('/delete-account')->withErrors(['confirm' => 'Please confirm your phone number first.']);
        }

        $deletion->delete($user);

        $request->session()->forget(self::SESSION_KEY);
        if ((int) $request->session()->get('plan_user_id') === $user->id) {
            $request->session()->forget('plan_user_id');
        }

        return redirect('/delete-account')->with('account_deleted', true);
    }

    public function cancel(Request $request)
    {
        $request->session()->forget(self::SESSION_KEY);

        return redirect('/delete-account');
    }

    private function findUser(string $mobile): ?User
    {
        return User::where('mobile_number', $mobile)
            ->whereIn('role', ['user', 'vendor'])
            ->whereNull('account_deleted_at')
            ->first();
    }

    private function signedIn(Request $request): ?User
    {
        $id = $request->session()->get(self::SESSION_KEY);
        $user = $id ? User::find($id) : null;

        return $user && !$user->account_deleted_at && in_array($user->role, ['user', 'vendor'], true) ? $user : null;
    }
}
