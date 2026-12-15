<?php

use App\Enums\Permission;
use App\Models\Partner;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('public');
    $this->admin = User::factory()->admin()->create();
});

test('staff cannot manage partners', function () {
    $this->actingAs(User::factory()->create())->get(route('admin.partners.index'))->assertForbidden();
});

test('an admin adds a partner with a logo, which the home and Partnerships pages show', function () {
    $this->actingAs($this->admin)->post(route('admin.partners.store'), [
        'name' => '  The Adams   Project Africa ',
        'logo' => UploadedFile::fake()->image('adams.png', 400, 200),
        'website_url' => 'https://example.org',
        'sort_order' => 1,
        'is_published' => true,
    ])->assertRedirect(route('admin.partners.index'))->assertSessionHasNoErrors();

    $partner = Partner::sole();
    expect($partner->name)->toBe('The Adams Project Africa')
        ->and($partner->isPublished())->toBeTrue();
    Storage::disk('public')->assertExists($partner->logo_path);

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->has('partners', 1)
        ->where('partners.0.name', 'The Adams Project Africa')
        ->where('partners.0.website_url', 'https://example.org')
        ->where('partners.0.logo_url', fn (?string $url) => str_contains((string) $url, $partner->logo_path))
    );

    $this->get(route('get-involved.partnerships'))->assertInertia(fn (Assert $page) => $page
        ->component('site/involved/Partnerships')
        ->has('partners', 1)
    );
});

test('hidden partners are left off the website, and partners are shown in the chosen order', function () {
    Partner::factory()->create(['name' => 'Zeta Foundation', 'sort_order' => 1]);
    Partner::factory()->create(['name' => 'Beta University', 'sort_order' => 2]);
    Partner::factory()->create(['name' => 'Alpha Trust', 'sort_order' => 1]);
    Partner::factory()->unpublished()->create(['name' => 'Draft Partner']);

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->where('partners', fn ($partners) => collect($partners)->pluck('name')->all() === ['Alpha Trust', 'Zeta Foundation', 'Beta University'])
    );
});

test('a partner needs a name, and its website must be a full web address', function () {
    $this->actingAs($this->admin)->post(route('admin.partners.store'), ['website_url' => 'example.org'])
        ->assertSessionHasErrors(['name', 'website_url']);
});

test('removing a partner deletes its logo', function () {
    Storage::disk('public')->put('partners/logo.png', 'logo');
    $partner = Partner::factory()->create(['logo_path' => 'partners/logo.png']);

    $this->actingAs($this->admin)->delete(route('admin.partners.destroy', $partner))
        ->assertRedirect(route('admin.partners.index'));

    expect(Partner::count())->toBe(0);
    Storage::disk('public')->assertMissing('partners/logo.png');
});

test('an admin can replace a logo, which deletes the old one', function () {
    Storage::disk('public')->put('partners/old.png', 'logo');
    $partner = Partner::factory()->create(['logo_path' => 'partners/old.png']);

    $this->actingAs($this->admin)->put(route('admin.partners.update', $partner), [
        'name' => $partner->name,
        'logo' => UploadedFile::fake()->image('new.png'),
        'is_published' => true,
    ])->assertSessionHasNoErrors();

    expect($partner->fresh()->logo_path)->not->toBe('partners/old.png');
    Storage::disk('public')->assertMissing('partners/old.png');
});

test('an editor who cannot publish adds partners as drafts and cannot change live ones', function () {
    $editor = User::factory()->restrictedAdmin([Permission::EditWebsite])->create();
    $live = Partner::factory()->create(['name' => 'Live Partner']);

    $this->actingAs($editor)->post(route('admin.partners.store'), [
        'name' => 'New Partner',
        'is_published' => true,
    ])->assertSessionHasNoErrors();

    expect(Partner::query()->where('name', 'New Partner')->sole()->isPublished())->toBeFalse();

    $this->actingAs($editor)->put(route('admin.partners.update', $live), ['name' => 'Renamed', 'is_published' => true])
        ->assertForbidden();
    $this->actingAs($editor)->delete(route('admin.partners.destroy', $live))->assertForbidden();
    $this->actingAs($editor)->put(route('admin.content.publication', ['partners', $live->id]), ['is_published' => false])
        ->assertForbidden();

    expect($live->fresh()->name)->toBe('Live Partner');
});

test('an administrator who can publish puts a draft partner live', function () {
    $publisher = User::factory()->restrictedAdmin([Permission::EditWebsite, Permission::PublishWebsite])->create();
    $draft = Partner::factory()->unpublished()->create();

    $this->actingAs($publisher)->put(route('admin.content.publication', ['partners', $draft->id]), ['is_published' => true])
        ->assertRedirect();

    expect($draft->fresh()->isPublished())->toBeTrue();
});
