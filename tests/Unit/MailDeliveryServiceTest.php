<?php

namespace Tests\Unit;

use App\Mail\WelcomeMail;
use App\Models\FeatureFlag;
use App\Models\Member;
use App\Models\User;
use App\Services\MailDeliveryService;
use App\Services\NotificationService;
use Database\Seeders\TierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\UnexpectedResponseException;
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
    }

    public function test_welcome_mail_is_sent_when_enabled(): void
    {
        Mail::fake();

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
        Mail::fake();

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

    public function test_smtp_failures_do_not_throw_from_delivery_service(): void
    {
        Mail::shouldReceive('to')->once()->andReturnSelf();
        Mail::shouldReceive('send')->once()->andThrow(
            new UnexpectedResponseException('550 rate limit'),
        );

        $user = User::factory()->create();
        $member = Member::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'tier' => 'Explorer',
        ]);

        app(MailDeliveryService::class)->sendToMember(
            $member,
            new WelcomeMail($member),
        );

        $this->assertTrue(true);
    }
}
