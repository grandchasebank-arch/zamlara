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
        abort_unless($member, 403);

        $data = $request->safe()->only(['first_name', 'last_name', 'title', 'location']);

        if ($request->hasFile('avatar')) {
            $data['avatar_url'] = $request->file('avatar')->store('avatars', 'public');
        }

        $member->fill($data);
        $member->save();

        return redirect()
            ->route('portal.profile')
            ->with('success', 'Profile updated.');
    }
}
