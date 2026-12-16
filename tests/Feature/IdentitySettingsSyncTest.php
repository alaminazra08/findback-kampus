<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\User;
use App\Support\AdminSettings;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class IdentitySettingsSyncTest extends TestCase
{
    use DatabaseMigrations;

    public function test_empty_tagline_removes_old_slogan_and_footer_keeps_official_email(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('<meta property="og:title" content="FindBack Kampus">', false)
            ->assertSee('mailto:' . AdminSettings::DEFAULT_CONTACT_EMAIL, false)
            ->assertSee('Email FST')
            ->assertDontSee('Lost &amp; Found', false)
            ->assertDontSee('class="splash-tagline', false)
            ->assertDontSee('class="brand-caption', false);

        foreach (['login', 'register'] as $route) {
            $this->get(route($route))->assertOk()
                ->assertDontSee('LOST &amp; FOUND', false);
        }
    }

    public function test_admin_saves_tagline_and_contact_for_home_and_both_auth_emails(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $payload = array_replace(AdminSettings::DEFAULTS, [
            'site_tagline' => 'Layanan Barang Kampus',
            'contact_email' => 'support@example.test',
        ]);

        $this->actingAs($admin)->put(route('admin.settings.update'), $payload)
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('Layanan Barang Kampus', AdminSettings::tagline(AdminSettings::all()));
        $this->assertSame('support@example.test', AdminSettings::contactEmail(AdminSettings::all()));

        $this->get('/')->assertOk()
            ->assertSee('<meta property="og:title" content="FindBack Kampus | Layanan Barang Kampus">', false)
            ->assertSee('mailto:support@example.test', false)
            ->assertSee('Email FST')
            ->assertSee('class="splash-tagline fb-wrap-anywhere">Layanan Barang Kampus', false);

        foreach ([new VerifyEmail, new ResetPassword('test-token')] as $notification) {
            $mail = $notification->toMail($admin);
            $data = $mail->data();
            $this->assertSame('Layanan Barang Kampus', $data['tagline']);
            $this->assertSame('support@example.test', $data['contactEmail']);
            $this->assertStringContainsString('mailto:support@example.test', view($mail->view['html'], $data)->render());
            $plain = view($mail->view['text'], $data)->render();
            $this->assertStringContainsString('support@example.test', $plain);
            $this->assertStringContainsString('Layanan Barang Kampus', $plain);
        }

        $payload['site_tagline'] = '';
        $payload['contact_email'] = '';
        $this->put(route('admin.settings.update'), $payload)->assertSessionHasNoErrors()->assertRedirect();
        $this->get('/')->assertOk()
            ->assertSee('<meta property="og:title" content="FindBack Kampus">', false)
            ->assertDontSee('Layanan Barang Kampus')
            ->assertSee('mailto:' . AdminSettings::DEFAULT_CONTACT_EMAIL, false);
        $this->assertSame('', AdminSettings::tagline(AdminSettings::all()));
    }

    public function test_banner_upload_and_reset_reuse_existing_settings_table(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $payload = array_replace(AdminSettings::DEFAULTS, [
            'social_banner_upload' => new UploadedFile(
                public_path('images/findback-social-preview.jpg'), 'banner.jpg', 'image/jpeg', null, true
            ),
        ]);
        $this->actingAs($admin)->put(route('admin.settings.update'), $payload)
            ->assertSessionHasNoErrors()->assertRedirect();

        $path = (string) AppSetting::where('setting_key', 'social_banner')->value('setting_value');
        $this->assertTrue(AdminSettings::isSocialBannerPath($path));
        Storage::disk('public')->assertExists($path);
        $url = AdminSettings::socialBannerUrl(AdminSettings::all());
        $this->get('/')->assertOk()
            ->assertSee('<meta property="og:image" content="' . e($url) . '">', false)
            ->assertSee('<meta property="og:image:width" content="1200">', false);

        $this->put(route('admin.settings.update'), array_replace(AdminSettings::DEFAULTS, [
            'social_banner_reset' => '1',
        ]))->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('', AdminSettings::all()['social_banner']);
        Storage::disk('public')->assertMissing($path);
        $this->get('/')->assertOk()->assertSee('findback-social-preview.jpg?v=2', false);
    }

    public function test_tagline_validation_and_user_cannot_change_identity(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $payload = array_replace(AdminSettings::DEFAULTS, ['site_tagline' => str_repeat('A', 61)]);
        $this->actingAs($admin)->put(route('admin.settings.update'), $payload)
            ->assertSessionHasErrors('site_tagline');

        $user = User::factory()->create();
        $user->forceFill(['role' => 'user'])->save();
        $this->actingAs($user)->put(route('admin.settings.update'), AdminSettings::DEFAULTS)
            ->assertForbidden();
    }
}
