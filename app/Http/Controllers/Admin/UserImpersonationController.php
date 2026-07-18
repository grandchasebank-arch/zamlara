<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserImpersonationController extends Controller
{
    public function switch(Request $request, User $user): RedirectResponse
    {
        /** @var Admin|null $admin */
        $admin = Auth::guard('admin')->user();

        abort_unless($admin instanceof Admin && $admin->isActive(), 403);

        Auth::guard('web')->loginUsingId($user->id, true);

        return redirect()
            ->route('dashboard')
            ->with('success', "You are logged in as {$user->name}!");
    }
}
