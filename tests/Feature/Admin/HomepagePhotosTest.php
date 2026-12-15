<?php

use App\Enums\Permission;
use App\Models\MediaItem;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('public');
    $this->publisher = User::factory()->restrictedAdmin([Permission::PublishWebsite])->create();
});

test('an administrator who can publish replaces a thematic area photograph, which the website shows', function () {
    $this->actingAs($this->publisher)->post(route('admin.homepage-photos.update', 'research-evidence'), [
        'photo' => UploadedFile::fake()->image('research.jpg', 1600, 1000),
        'alt' => '  Researchers   at a community meeting ',
    ])->assertSessionHasNoErrors()->assertRedirect();

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->has('site.thematicImages', 1)
        ->where('site.thematicImages.research-evidence.alt', 'Researchers at a community meeting')
        ->where('site.thematicImages.research-evidence.src', fn (string $src) => str_contains($src, '/storage/thematic-areas/'))
    );

    expect(Storage::disk('public')->files('thematic-areas'))->toHaveCount(1);
});

test('replacing a photograph again deletes the previous upload, and the original can be restored', function () {
    $this->actingAs($this->publisher)->post(route('admin.homepage-photos.update', 'health-innovation'), [
        'photo' => UploadedFile::fake()->image('first.jpg'),
        'alt' => 'First photograph',
    ]);
    $this->actingAs($this->publisher)->post(route('admin.homepage-photos.update', 'health-innovation'), [
        'photo' => UploadedFile::fake()->image('second.jpg'),
        'alt' => 'Second photograph',
    ]);

    expect(Storage::disk('public')->files('thematic-areas'))->toHaveCount(1);

    $this->actingAs($this->publisher)->delete(route('admin.homepage-photos.destroy', 'health-innovation'))
        ->assertRedirect();

    expect(Storage::disk('public')->files('thematic-areas'))->toBeEmpty();
    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->where('site.thematicImages', []));
});

test('a replacement photograph needs an image and a description', function () {
    $this->actingAs($this->publisher)->post(route('admin.homepage-photos.update', 'education-skills'), [
        'photo' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'),
    ])->assertSessionHasErrors(['photo', 'alt']);
});

test('only the five thematic areas can be given a photograph', function () {
    $this->actingAs($this->publisher)->post(route('admin.homepage-photos.update', 'not-an-area'), [
        'photo' => UploadedFile::fake()->image('x.jpg'),
        'alt' => 'x',
    ])->assertNotFound();
});

test('editors who cannot publish cannot change the homepage photographs', function () {
    $editor = User::factory()->restrictedAdmin([Permission::EditWebsite])->create();

    $this->actingAs($editor)->get(route('admin.homepage-photos.edit'))->assertForbidden();
    $this->actingAs($editor)->post(route('admin.homepage-photos.update', 'research-evidence'), [
        'photo' => UploadedFile::fake()->image('x.jpg'),
        'alt' => 'x',
    ])->assertForbidden();
});

test('the page says when gallery items are shown in the hero instead', function () {
    MediaItem::factory()->create(['show_in_hero' => true]);

    $this->actingAs($this->publisher)->get(route('admin.homepage-photos.edit'))->assertInertia(fn (Assert $page) => $page
        ->component('admin/homepage-photos/Edit')
        ->where('heroMediaCount', 1)
    );
});
