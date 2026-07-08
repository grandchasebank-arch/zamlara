<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AssignMemberBadgeRequest;
use App\Models\Member;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class MemberBadgeController extends Controller
{
    public function assign(AssignMemberBadgeRequest $request, Member $member): JsonResponse
    {
        $member->update([
            'badge_id' => $request->validated('badge_id'),
        ]);

        $member->load('badge');

        return ApiResponse::success($member->toApiArray());
    }

    public function clear(Member $member): JsonResponse
    {
        $member->update([
            'badge_id' => null,
        ]);

        $member->load('badge');

        return ApiResponse::success($member->toApiArray());
    }
}
