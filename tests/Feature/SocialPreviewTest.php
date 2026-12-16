<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;

class SocialPreviewTest extends TestCase
{
    use DatabaseMigrations;

    public function test_public_home_has_one_canonical_landscape_social_preview(): void
    {
        config(['app.url' => 'https://findback.example.test']);
        $response = $this->get('/')->assertOk();
        $html = $response->getContent();

        foreach (['og:type', 'og:site_name', 'og:title', 'og:description', 'og:url', 'og:image'] as $property) {
            $this->assertSame(1, substr_count($html, 'property="' . $property . '"'));
        }

        $imageUrl = 'https://findback.example.test/images/findback-social-preview.jpg?v=2';
        $response->assertSee('<link rel="canonical" href="https://findback.example.test/">', false)
            ->assertSee('<meta property="og:image" content="' . $imageUrl . '">', false)
            ->assertSee('<meta property="og:image:width" content="1200">', false)
            ->assertSee('<meta property="og:image:height" content="630">', false)
            ->assertSee('<meta name="twitter:card" content="summary_large_image">', false)
            ->assertSee('<meta name="twitter:image" content="' . $imageUrl . '">', false);

        $size = getimagesize(public_path('images/findback-social-preview.jpg'));
        $this->assertSame(1200, $size[0]);
        $this->assertSame(630, $size[1]);
        $this->assertSame('image/jpeg', $size['mime']);
    }

    public function test_custom_name_with_default_logo_uses_neutral_landscape_banner(): void
    {
        AppSetting::updateOrCreate(['setting_key' => 'site_name'], ['setting_value' => 'Fakultas Sains dan Teknologi']);
        $this->get('/')->assertOk()
            ->assertSee('findback-social-preview-neutral.jpg', false)
            ->assertSee('<meta property="og:title" content="Fakultas Sains dan Teknologi">', false)
            ->assertSee('<meta property="og:image:width" content="1200">', false);
    }

    public function test_social_preview_respects_custom_identity_without_false_image_dimensions(): void
    {
        AppSetting::updateOrCreate(['setting_key' => 'site_name'], ['setting_value' => 'FindBack Uji']);
        AppSetting::updateOrCreate(['setting_key' => 'brand_logo'], ['setting_value' => 'branding/Custom123.png']);
        AppSetting::updateOrCreate(['setting_key' => 'site_description'], ['setting_value' => 'Deskripsi uji']);

        $this->get('/')->assertOk()
            ->assertSee('<meta property="og:site_name" content="FindBack Uji">', false)
            ->assertSee('<meta property="og:description" content="Deskripsi uji">', false)
            ->assertSee('branding/Custom123.png', false)
            ->assertSee('<meta name="twitter:card" content="summary">', false)
            ->assertDontSee('findback-social-preview.jpg', false)
            ->assertDontSee('property="og:image:width"', false)
            ->assertDontSee('property="og:image:height"', false);
    }
}
