<?php

namespace Tests\Unit;

use App\Models\Member;
use App\Models\User;
use App\Support\PortalTheme;
use Database\Seeders\TierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalThemeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(TierSeeder::class);
    }

    public function test_hex_to_hsl_css_converts_sky_primary(): void
    {
        $css = PortalTheme::hexToHslCss('#0ea5e9');

        $this->assertMatchesRegularExpression('/^hsl\(\d+, \d+%, \d+%\)$/', $css);
        $this->assertStringContainsString('hsl(199,', $css);
    }

    public function test_hex_to_hsl_accepts_short_hex(): void
    {
        $css = PortalTheme::hexToHslCss('#fff');

        $this->assertSame('hsl(0, 0%, 100%)', $css);
    }

    public function test_css_variables_block_scopes_portal_theme(): void
    {
        $css = PortalTheme::cssVariablesBlock();

        $this->assertStringContainsString('.portal-theme {', $css);
        $this->assertStringContainsString('--primary:', $css);
        $this->assertStringContainsString('.dark .portal-theme', $css);
    }

    public function test_inertia_array_filters_feature_flagged_items(): void
    {
        $user = User::factory()->create();
        $member = Member::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'tier' => 'Explorer',
        ]);

        $withoutFlag = PortalTheme::toInertiaArray($member, []);
        $receiptKeys = collect($withoutFlag['dashboard']['quick_actions'])->pluck('key');
        $this->assertFalse($receiptKeys->contains('receipts'));

        $withFlag = PortalTheme::toInertiaArray($member, ['receipt_upload' => true]);
        $receiptKeysWithFlag = collect($withFlag['dashboard']['quick_actions'])->pluck('key');
        $this->assertTrue($receiptKeysWithFlag->contains('receipts'));
    }

    public function test_inertia_array_without_member_keeps_home_and_account_in_nav(): void
    {
        $theme = PortalTheme::toInertiaArray(null, []);

        $this->assertSame(['home', 'account'], collect($theme['mobile_nav']['items'])->pluck('key')->all());
        $this->assertContains('portal/dashboard', $theme['mobile_nav']['visible_on_components']);
        $this->assertContains('portal/account', $theme['mobile_nav']['visible_on_components']);
        $this->assertNotContains('portal/deposits-receipt', $theme['mobile_nav']['visible_on_components']);
        $this->assertNotContains('portal/notifications', $theme['mobile_nav']['visible_on_components']);
        $this->assertNotContains('portal/profile', $theme['mobile_nav']['visible_on_components']);
        $this->assertSame('flat', $theme['mobile_nav']['variant']);
        $this->assertSame([], $theme['dashboard']['quick_actions']);
        $this->assertSame('4xl', $theme['layout']['pages']['upgrades']);
        $this->assertSame('8xl', $theme['layout']['pages']['dashboard']);
    }
}
