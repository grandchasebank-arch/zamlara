<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\UpdateProfileRequest;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('portal/profile');
    }

    public function update(UpdateProfileRequest $request)
    {
        $member = $request->member();
        $member->fill($request->validated());
        $member->save();

        return redirect()
            ->route('portal.profile')
            ->with('success', 'Profile updated.');
    }
}
