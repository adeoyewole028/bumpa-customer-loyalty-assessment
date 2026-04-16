<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AchievementService;
use Illuminate\Http\JsonResponse;

class UserAchievementController
{
    public function show(User $user, AchievementService $achievementService): JsonResponse
    {
        return response()->json($achievementService->achievementsPayload($user));
    }
}