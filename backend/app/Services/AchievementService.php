<?php

namespace App\Services;

use App\Events\AchievementUnlocked;
use App\Events\BadgeUnlocked;
use App\Models\User;
use App\Models\UserAchievement;

class AchievementService
{
    /**
     * All achievements ordered by purchase threshold.
     * [name => purchase_count_required]
     */
    public static function achievements(): array
    {
        return [
            'First Purchase' => 1,
            '5 Purchases'    => 5,
            '10 Purchases'   => 10,
            '25 Purchases'   => 25,
            '50 Purchases'   => 50,
        ];
    }

    /**
     * All badges ordered by minimum achievements required.
     * [name => achievements_count_required]
     */
    public static function badges(): array
    {
        return [
            'Beginner' => 0,
            'Bronze'   => 2,
            'Silver'   => 4,
            'Gold'     => 5,
        ];
    }

    /**
     * Check and unlock any new achievements/badges after a purchase.
     */
    public function checkAndUnlock(User $user): void
    {
        $purchaseCount  = $user->purchases()->count();
        $unlockedBefore = $this->orderedAchievementNames(
            $user->userAchievements()->pluck('achievement_name')->all()
        );

        // Unlock new achievements
        foreach (self::achievements() as $name => $required) {
            if ($purchaseCount >= $required && ! in_array($name, $unlockedBefore)) {
                UserAchievement::create([
                    'user_id'          => $user->id,
                    'achievement_name' => $name,
                ]);

                event(new AchievementUnlocked($name, $user));
            }
        }

        $newUnlockedCount = $user->userAchievements()->count();

        foreach ($this->newBadgesBetween(count($unlockedBefore), $newUnlockedCount) as $badgeName) {
            event(new BadgeUnlocked($badgeName, $user));
        }
    }

    /**
     * Return achievement names in the configured progression order.
     */
    private function orderedAchievementNames(array $achievementNames): array
    {
        $orderedNames = [];

        foreach (array_keys(self::achievements()) as $name) {
            if (in_array($name, $achievementNames, true)) {
                $orderedNames[] = $name;
            }
        }

        return $orderedNames;
    }

    /**
     * Return every badge crossed between two achievement counts.
     */
    private function newBadgesBetween(int $previousAchievementCount, int $newAchievementCount): array
    {
        $badges = [];

        foreach (self::badges() as $name => $required) {
            if ($required > $previousAchievementCount && $required <= $newAchievementCount) {
                $badges[] = $name;
            }
        }

        return $badges;
    }

    /**
     * The badge name for a given achievement count.
     */
    public function badgeForCount(int $count): string
    {
        $badges = self::badges();
        arsort($badges); // highest first

        foreach ($badges as $name => $required) {
            if ($count >= $required) {
                return $name;
            }
        }

        return 'Beginner';
    }

    /**
     * The badge the user currently holds.
     */
    public function currentBadgeForUser(User $user): string
    {
        return $this->badgeForCount($user->userAchievements()->count());
    }

    /**
     * Build the achievements API response payload.
     */
    public function achievementsPayload(User $user): array
    {
        $unlocked        = $this->orderedAchievementNames(
            $user->userAchievements()->pluck('achievement_name')->all()
        );
        $allAchievements = self::achievements();

        $nextAvailable = array_values(array_diff(array_keys($allAchievements), $unlocked));

        $badges       = self::badges();
        $badgeNames   = array_keys($badges);
        $currentBadge = $this->currentBadgeForUser($user);
        $currentIdx   = array_search($currentBadge, $badgeNames, true);
        $nextBadge    = $badgeNames[$currentIdx + 1] ?? '';

        $remainingToNextBadge = 0;
        if ($nextBadge !== '') {
            $remainingToNextBadge = max(0, $badges[$nextBadge] - count($unlocked));
        }

        return [
            'unlocked_achievements'          => $unlocked,
            'next_available_achievements'    => $nextAvailable,
            'current_badge'                  => $currentBadge,
            'next_badge'                     => $nextBadge,
            'remaining_to_unlock_next_badge' => $remainingToNextBadge,
        ];
    }
}
