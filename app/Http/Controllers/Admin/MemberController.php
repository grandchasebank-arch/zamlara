<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateMemberRequest;
use App\Models\Member;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MemberController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $search = $request->string('search')->trim();

        $members = Member::query()
            ->with('badge')
            ->when($search->isNotEmpty(), function ($query) use ($search): void {
                $term = '%'.$search->toString().'%';
                $query->where(function ($query) use ($term): void {
                    $query->where('name', 'like', $term)
                        ->orWhere('email', 'like', $term);
                });
            })
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (Member $member) => $member->toApiArray())
            ->values()
            ->all();

        return ApiResponse::success($members);
    }

    public function update(UpdateMemberRequest $request, Member $member): JsonResponse
    {
        $member->fill($request->validated());
        $member->save();
        $member->load('badge');

        return ApiResponse::success($member->toApiArray());
    }
}
