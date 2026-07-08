<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\UpdateMemberProfileRequest;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MemberProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $member = $request->member()->load('badge');

        return ApiResponse::success($member->toApiArray());
    }

    public function update(UpdateMemberProfileRequest $request): JsonResponse
    {
        $member = $request->member();
        $member->fill($request->validated());
        $member->save();
        $member->load('badge');

        return ApiResponse::success($member->toApiArray());
    }
}
