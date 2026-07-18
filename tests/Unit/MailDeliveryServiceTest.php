<?php

namespace Tests\Unit;

use App\Mail\WelcomeMail;
use App\Models\FeatureFlag;
use App\Models\Member;
use App\Models\User;
use App\Services\NotificationService;
use Database\Seeders\TierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MailDeliveryServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(TierSeeder::class);

        FeatureFlag::query()->updateOrCreate(
            ['key' => 'email_notifications'],
            [
                'label' => 'Email notifications',
                'description' => 'Send member and admin emails for domain events and bulk messages',
                'category' => 'ADMIN',
                'enabled' => true,
            ],
        );

        Mail::fake();
    }

    public function test_welcome_mail_is_sent_when_enabled(): void
    {
        $user = User::factory()->create();

        $member = Member::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'tier' => 'Explorer',
        ]);

        app(NotificationService::class)->notifyWelcome($member);

        Mail::assertQueued(WelcomeMail::class, fn (WelcomeMail $mail): bool => $mail->hasTo($member->email));
    }

    public function test_welcome_mail_is_skipped_when_feature_flag_disabled(): void
    {
        FeatureFlag::query()->where('key', 'email_notifications')->update(['enabled' => false]);

        $user = User::factory()->create();

        $member = Member::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'tier' => 'Explorer',
        ]);

        app(NotificationService::class)->notifyWelcome($member);

        Mail::assertNothingQueued();
    }
}
