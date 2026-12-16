<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AuthEmailTemplateTest extends TestCase
{
    use DatabaseMigrations;

    public function test_verification_uses_existing_signed_route_and_shared_template(): void
    {
        $user = User::factory()->create(['name' => 'Amin <uji>', 'email_verified_at' => null]);
        config(['auth.verification.expire' => 45]);

        $mail = (new VerifyEmail)->toMail($user);
        $data = $mail->data();
        $this->assertStringContainsString('Verifikasi email Anda', $mail->subject);
        $this->assertSame('emails.auth-action', $mail->view['html']);
        $this->assertSame('emails.auth-action-text', $mail->view['text']);
        $this->assertTrue(URL::hasValidSignature(Request::create($data['actionUrl'])));
        $this->assertStringContainsString('/' . $user->id . '/' . sha1($user->email), $data['actionUrl']);
        $this->assertSame('Tautan berlaku selama 45 menit.', $data['expiry']);

        $html = view($mail->view['html'], $data)->render();
        $this->assertStringContainsString('Amin &lt;uji&gt;', $html);
        $this->assertStringContainsString(e($data['actionUrl']), $html);
        $this->assertStringContainsString($data['actionUrl'], view($mail->view['text'], $data)->render());
    }

    public function test_reset_uses_original_token_expiry_and_identity_settings(): void
    {
        $user = User::factory()->create();
        config(['auth.passwords.users.expire' => 3]);
        AppSetting::updateOrCreate(['setting_key' => 'site_name'], ['setting_value' => 'FindBack Uji']);
        AppSetting::updateOrCreate(['setting_key' => 'brand_color'], ['setting_value' => '#ffcc00']);
        $token = 'original-broker-token';
        $mail = (new ResetPassword($token))->toMail($user);
        $data = $mail->data();

        $this->assertSame('Atur ulang kata sandi | FindBack Uji', $mail->subject);
        $this->assertSame('emails.auth-action', $mail->view['html']);
        $this->assertSame(url(route('password.reset', ['token' => $token, 'email' => $user->email], false)), $data['actionUrl']);
        $this->assertSame('Tautan berlaku selama 3 menit.', $data['expiry']);
        $this->assertNotSame('#850c2d', $data['accent']);
        $this->assertStringContainsString('Atur Ulang Kata Sandi', view($mail->view['html'], $data)->render());
        $this->assertStringContainsString($data['actionUrl'], view($mail->view['text'], $data)->render());
    }
}
