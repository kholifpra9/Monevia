<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('ships a valid web app manifest with installable icons', function () {
    $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true, flags: JSON_THROW_ON_ERROR);

    expect($manifest)->toMatchArray([
        'display' => 'standalone',
        'start_url' => '/dashboard',
        'scope' => '/',
        'lang' => 'id',
    ])
        ->and($manifest['name'])->not->toBeEmpty()
        ->and($manifest['short_name'])->not->toBeEmpty();

    $icons = collect($manifest['icons'])->map(fn ($i) => $i['sizes'].':'.$i['purpose'])->all();

    expect($icons)->toContain('192x192:any', '512x512:any', '512x512:maskable');

    foreach ($manifest['icons'] as $icon) {
        expect(public_path(ltrim($icon['src'], '/')))->toBeFile();
    }
});

it('ships a service worker that only caches build assets and the offline page', function () {
    $sw = file_get_contents(public_path('sw.js'));

    expect($sw)->toContain("request.mode === 'navigate'")
        ->toContain('/offline.html')
        ->toContain('/build/assets/')
        // satu-satunya tempat menulis ke cache adalah cacheFirst() untuk aset berhash
        ->and(substr_count($sw, 'cache.put('))->toBe(1)
        ->and(public_path('offline.html'))->toBeFile();
});

it('declares the manifest, theme color and safe-area viewport in the page head', function () {
    $this->get('/login')
        ->assertOk()
        ->assertSee('rel="manifest"', false)
        ->assertSee('name="theme-color"', false)
        ->assertSee('viewport-fit=cover', false);
});

it('keeps authenticated pages out of shared caches', function () {
    $cache = $this->actingAs(User::factory()->create())->get('/dashboard')->headers->get('Cache-Control');

    expect($cache)->toContain('private')->not->toContain('public');
});

it('does not expose the e2e login route outside the e2e environment', function () {
    $this->get('/_e2e/login')->assertNotFound();
});