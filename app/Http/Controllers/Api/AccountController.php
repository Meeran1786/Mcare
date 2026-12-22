<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AccountDeletionService;
use Illuminate\Http\Request;

/** In-app "Delete account" for the Mcare+ and Mcare+ Partner apps. */
class AccountController extends Controller
{
    public function destroy(Request $request, AccountDeletionService $deletion)
    {
        $user = $request->user();
        if (!in_array($user->role, ['user', 'vendor'], true)) {
            return response()->json(['success' => false, 'message' => 'This account cannot be deleted here.'], 403);
        }

        $deletion->delete($user);

        return response()->json(['success' => true, 'message' => 'Your account has been deleted.']);
    }
}
