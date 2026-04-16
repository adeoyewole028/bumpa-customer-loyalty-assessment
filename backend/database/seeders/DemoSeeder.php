<?php

namespace Database\Seeders;

use App\Models\Purchase;
use App\Models\User;
use App\Services\AchievementService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Event;

class DemoSeeder extends Seeder
{
    public function run(AchievementService $achievementService): void
    {
        Event::fake(); // Suppress event noise during seeding

        $this->seedDemoUser($achievementService, 'Alice Beginner', 'alice@example.com');
        $this->seedDemoUser($achievementService, 'Bob First Purchase', 'bob@example.com', 1);
        $this->seedDemoUser($achievementService, 'Carol Bronze', 'carol@example.com', 5);
        $this->seedDemoUser($achievementService, 'Dave Gold', 'dave@example.com', 50);
    }

    private function seedDemoUser(
        AchievementService $achievementService,
        string $name,
        string $email,
        int $purchaseCount = 0,
    ): void {
        $user = User::query()->updateOrCreate(
            ['email' => $email],
            ['name' => $name, 'password' => 'password']
        );

        $user->userAchievements()->delete();
        $user->purchases()->delete();

        if ($purchaseCount > 0) {
            Purchase::factory()->count($purchaseCount)->create(['user_id' => $user->id]);
            $achievementService->checkAndUnlock($user->fresh());
        }
    }
}
