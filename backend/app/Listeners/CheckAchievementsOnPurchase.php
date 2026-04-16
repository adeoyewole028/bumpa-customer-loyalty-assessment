<?php

namespace App\Listeners;

use App\Events\PurchaseMade;
use App\Services\AchievementService;

class CheckAchievementsOnPurchase
{
    public function __construct(private AchievementService $achievementService)
    {
    }

    public function handle(PurchaseMade $event): void
    {
        $this->achievementService->checkAndUnlock($event->user);
    }
}
