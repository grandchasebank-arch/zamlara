<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SetMemberFeatureOverrideRequest;
use App\Models\FeatureFlag;
use App\Models\Member;
use App\Models\MemberFeatureOverride;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MemberFeatureOverrideController extends Controller
{
    public function index(Member $member): JsonResponse
    {
        $items = MemberFeatureOverride::query()
            ->where('member_id', $member->id)
            ->orderBy('flag_key')
            ->get()
            ->map(fn (MemberFeatureOverride $override) => $override->toApiArray())
            ->values()
            ->all();

        return ApiResponse::success($items);
    }

    public function upsert(
        SetMemberFeatureOverrideRequest $request,
        Member $member,
        string $flagKey,
    ): JsonResponse {
        if (! FeatureFlag::query()->whereKey($flagKey)->exists()) {
            return ApiResponse::error('Feature flag not found.', 'NOT_FOUND', 404);
        }

        $override = MemberFeatureOverride::query()->updateOrCreate(
            [
                'member_id' => $member->id,
                'flag_key' => $flagKey,
            ],
            [
                'enabled' => $request->boolean('enabled'),
                'note' => $request->validated('note'),
                'set_by' => $request->member()->id,
                'created_at' => now(),
            ],
        );

        return ApiResponse::success($override->fresh()->toApiArray());
    }

    public function destroy(Request $request, Member $member, string $flagKey): JsonResponse
    {
        $override = MemberFeatureOverride::query()
            ->where('member_id', $member->id)
            ->where('flag_key', $flagKey)
            ->first();

        if ($override === null) {
            return ApiResponse::error('Feature override not found.', 'NOT_FOUND', 404);
        }

        $override->delete();

        return ApiResponse::success(['ok' => true]);
    }
}
