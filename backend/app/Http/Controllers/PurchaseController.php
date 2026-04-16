<?php

namespace App\Http\Controllers;

use App\Events\PurchaseMade;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PurchaseController
{
    public function store(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
        ]);

        $user->purchases()->create($validated);

        event(new PurchaseMade($user->fresh()));

        return response()->json([
            'message' => 'Purchase recorded.',
        ], 201);
    }
}