<?php

namespace App\Modules\Clients\Http\Controllers;

use App\Modules\Clients\Enums\TeamRole;
use App\Modules\Clients\Http\Requests\TeamMemberRequest;
use App\Modules\Clients\Http\Resources\TeamMemberResource;
use App\Modules\Clients\Services\BusinessTeam;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/** /api/v1/team: the business's members (admins only; ids of another business's members → 404). */
class TeamController
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $business = $request->user()->account();

        return TeamMemberResource::collection(collect([$business])->concat($business->members()->orderBy('name')->get()));
    }

    public function store(TeamMemberRequest $request, BusinessTeam $team): JsonResponse
    {
        $member = $team->add($request->user()->account(), $request->validated('phone'), $request->validated('name'), TeamRole::from($request->validated('role')));

        return (new TeamMemberResource($member))->response()->setStatusCode(201);
    }

    public function update(TeamMemberRequest $request, int $member, BusinessTeam $team): TeamMemberResource
    {
        return new TeamMemberResource($team->changeRole($request->user()->account(), $member, TeamRole::from($request->validated('role'))));
    }

    public function destroy(Request $request, int $member, BusinessTeam $team): Response
    {
        $team->remove($request->user()->account(), $member);

        return response()->noContent();
    }
}
