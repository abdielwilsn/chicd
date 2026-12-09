<?php

use App\Enums\FlagshipProgramme;
use App\Enums\MediaType;
use App\Enums\Permission;
use App\Models\MediaItem;
use App\Models\Programme;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('public');
    $this->admin = User::factory()->admin()->create();
});

test('staff cannot manage the gallery', function () {
    $this->actingAs(User::factory()->create())->get(route('admin.gallery.index'))->assertForbidden();
});

test('an admin adds a photograph for the home page hero', function () {
    $this->actingAs($this->admin)->post(route('admin.gallery.store'), [
        'type' => 'photo',
        'items' => [['file' => UploadedFile::fake()->image('outreach.jpg', 1600, 900), 'alt_text' => 'A nurse talking with mothers', 'caption' => 'Health outreach in Uyo']],
        'show_in_hero' => true,
        'is_published' => true,
    ])->assertRedirect(route('admin.gallery.index'))->assertSessionHasNoErrors();

    $item = MediaItem::sole();
    expect($item->type)->toBe(MediaType::Photo)
        ->and($item->show_in_hero)->toBeTrue()
        ->and($item->show_in_gallery)->toBeTrue()
        ->and($item->isPublished())->toBeTrue();
    Storage::disk('public')->assertExists($item->file_path);
});

test('a photograph uploads with the empty poster field the form always sends', function () {
    $this->actingAs($this->admin)->post(route('admin.gallery.store'), [
        'type' => 'photo',
        'items' => [['file' => UploadedFile::fake()->image('outreach.jpg', 1600, 900), 'alt_text' => 'A nurse talking with mothers', 'caption' => '']],
        'show_under' => '',
        'poster' => '',
        'show_in_gallery' => '1',
        'is_cover' => '0',
        'show_in_hero' => '0',
        'is_published' => '1',
    ])->assertRedirect(route('admin.gallery.index'))->assertSessionHasNoErrors();

    expect(MediaItem::sole()->isPublished())->toBeTrue();
});

test('a photograph cannot be given a poster', function () {
    $this->actingAs($this->admin)->post(route('admin.gallery.store'), [
        'type' => 'photo',
        'items' => [['file' => UploadedFile::fake()->image('outreach.jpg'), 'alt_text' => 'A nurse talking with mothers']],
        'poster' => UploadedFile::fake()->image('poster.jpg'),
    ])->assertSessionHasErrors('poster');

    expect(MediaItem::count())->toBe(0);
});

test('an admin adds several photographs under a programme, after the ones already there', function () {
    $programme = Programme::factory()->create();
    $existing = MediaItem::factory()->create(['programme_id' => $programme->id, 'sort_order' => 4]);

    $this->actingAs($this->admin)->post(route('admin.gallery.store'), [
        'type' => 'photo',
        'show_under' => 'programme-'.$programme->id,
        'show_in_gallery' => false,
        'is_published' => true,
        'items' => [
            ['file' => UploadedFile::fake()->image('one.jpg'), 'alt_text' => 'Pupils in new uniforms'],
            ['file' => UploadedFile::fake()->image('two.jpg'), 'alt_text' => 'A teacher with her class', 'caption' => 'Ikot Ekpene'],
        ],
    ])->assertRedirect(route('admin.gallery.index', ['under' => 'programme-'.$programme->id]))->assertSessionHasNoErrors();

    $added = MediaItem::query()->whereKeyNot($existing->id)->orderBy('sort_order')->get();
    expect($added)->toHaveCount(2)
        ->and($added->pluck('programme_id')->unique()->all())->toBe([$programme->id])
        ->and($added->pluck('show_in_gallery')->unique()->all())->toBe([false])
        ->and($added->pluck('sort_order')->all())->toBe([5, 6])
        ->and($added[1]->caption)->toBe('Ikot Ekpene');

    $this->get(route('work.programme', $programme->slug))->assertInertia(fn (Assert $page) => $page
        ->has('photos', 3)
        ->where('photos.0.id', $existing->id)
        ->where('photos.2.alt', 'A teacher with her class')
    );
    $this->get(route('resources.gallery'))->assertInertia(fn (Assert $page) => $page
        ->has('items', 1)
        ->where('items.0.id', $existing->id)
    );
});

test('each photograph needs a description, and the choice of where it shows must exist', function () {
    $this->actingAs($this->admin)->post(route('admin.gallery.store'), [
        'type' => 'photo',
        'show_under' => 'programme-999',
        'items' => [['file' => UploadedFile::fake()->image('outreach.jpg')]],
    ])->assertSessionHasErrors([
        'items.0.alt_text' => 'Describe each photo for people who cannot see it.',
        'show_under' => 'Choose where the photo or video should appear.',
    ]);
});

test('an item shown under no programme is always in the Media Gallery', function () {
    $this->actingAs($this->admin)->post(route('admin.gallery.store'), [
        'type' => 'photo',
        'show_under' => '',
        'show_in_gallery' => false,
        'items' => [['file' => UploadedFile::fake()->image('outreach.jpg'), 'alt_text' => 'Outreach']],
    ])->assertSessionHasNoErrors();

    expect(MediaItem::sole()->show_in_gallery)->toBeTrue();
});

test('an admin uploads a video with a poster image', function () {
    $this->actingAs($this->admin)->post(route('admin.gallery.store'), [
        'type' => 'video',
        'items' => [['file' => UploadedFile::fake()->create('event.mp4', 2000, 'video/mp4')]],
        'poster' => UploadedFile::fake()->image('poster.jpg'),
    ])->assertSessionHasNoErrors();

    $item = MediaItem::sole();
    expect($item->type)->toBe(MediaType::Video);
    Storage::disk('public')->assertExists([$item->file_path, $item->poster_path]);
});

test('a video must be an MP4 or WebM file, added one at a time', function () {
    $this->actingAs($this->admin)->post(route('admin.gallery.store'), [
        'type' => 'video',
        'items' => [['file' => UploadedFile::fake()->image('not-a-video.jpg')]],
    ])->assertSessionHasErrors('items.0.file');

    $this->actingAs($this->admin)->post(route('admin.gallery.store'), [
        'type' => 'video',
        'items' => [
            ['file' => UploadedFile::fake()->create('one.mp4', 100, 'video/mp4')],
            ['file' => UploadedFile::fake()->create('two.mp4', 100, 'video/mp4')],
        ],
    ])->assertSessionHasErrors(['items' => 'Add up to 20 photos at a time, or one video.']);

    expect(MediaItem::count())->toBe(0);
});

test('editing an item changes its details and where it shows, keeping its file', function () {
    $item = MediaItem::factory()->create(['file_path' => 'gallery/photo.jpg']);

    $this->actingAs($this->admin)->put(route('admin.gallery.update', $item), [
        'alt_text' => 'New description',
        'show_under' => FlagshipProgramme::Surl->value,
        'show_in_gallery' => true,
        'show_in_hero' => true,
    ])->assertSessionHasNoErrors();

    $item->refresh();
    expect($item->alt_text)->toBe('New description')
        ->and($item->flagship_programme)->toBe(FlagshipProgramme::Surl)
        ->and($item->show_in_hero)->toBeTrue()
        ->and($item->file_path)->toBe('gallery/photo.jpg')
        ->and($item->isPublished())->toBeTrue();
});

test('replacing a photograph keeps its place and deletes the old file', function () {
    Storage::disk('public')->put('gallery/old.jpg', 'old');
    $item = MediaItem::factory()->create(['file_path' => 'gallery/old.jpg', 'sort_order' => 3, 'caption' => 'Graduation day']);

    $this->actingAs($this->admin)->put(route('admin.gallery.update', $item), [
        'alt_text' => 'Graduates with their certificates',
        'caption' => 'Graduation day',
        'file' => UploadedFile::fake()->image('new.jpg'),
    ])->assertSessionHasNoErrors();

    $item->refresh();
    expect($item->file_path)->not->toBe('gallery/old.jpg')
        ->and($item->sort_order)->toBe(3)
        ->and($item->caption)->toBe('Graduation day');
    Storage::disk('public')->assertMissing('gallery/old.jpg');
    Storage::disk('public')->assertExists($item->file_path);
});

test('a photograph can only be replaced by a photograph', function () {
    $item = MediaItem::factory()->create();

    $this->actingAs($this->admin)->put(route('admin.gallery.update', $item), [
        'alt_text' => 'A photo',
        'file' => UploadedFile::fake()->create('clip.mp4', 100, 'video/mp4'),
    ])->assertSessionHasErrors('file');
});

test('an admin rearranges photographs', function () {
    [$first, $second, $third] = MediaItem::factory()->count(3)->sequence(
        ['sort_order' => 1], ['sort_order' => 2], ['sort_order' => 3],
    )->create();

    $this->actingAs($this->admin)->put(route('admin.gallery.order'), ['ids' => [$third->id, $first->id, $second->id]])
        ->assertRedirect();

    $this->get(route('resources.gallery'))->assertInertia(fn (Assert $page) => $page
        ->where('items.0.id', $third->id)
        ->where('items.1.id', $first->id)
        ->where('items.2.id', $second->id)
    );
});

test('a flagship programme page uses the main photograph chosen for it, one at a time', function () {
    $previous = MediaItem::factory()->under(FlagshipProgramme::SafeHousing)->create(['is_cover' => true]);
    $other = MediaItem::factory()->under(FlagshipProgramme::SafeHousing)->create();

    $this->actingAs($this->admin)->post(route('admin.gallery.store'), [
        'type' => 'photo',
        'show_under' => FlagshipProgramme::SafeHousing->value,
        'is_cover' => true,
        'is_published' => true,
        'items' => [['file' => UploadedFile::fake()->image('house.jpg'), 'alt_text' => 'The front of the house']],
    ])->assertSessionHasNoErrors();

    expect($previous->refresh()->is_cover)->toBeFalse();

    $this->get(route('work.safe-housing'))->assertInertia(fn (Assert $page) => $page
        ->component('site/work/SafeHousing')
        ->where('cover.alt', 'The front of the house')
        ->has('photos', 2)
        ->where('photos.0.id', $other->id)
    );
    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->where('flagshipCovers.safe-housing.alt', 'The front of the house')
    );
});

test('only flagship programme pages take a main photograph from the gallery', function () {
    $programme = Programme::factory()->create();

    $this->actingAs($this->admin)->post(route('admin.gallery.store'), [
        'type' => 'photo',
        'show_under' => 'programme-'.$programme->id,
        'is_cover' => true,
        'items' => [['file' => UploadedFile::fake()->image('one.jpg'), 'alt_text' => 'Pupils']],
    ])->assertSessionHasNoErrors();

    expect(MediaItem::sole()->is_cover)->toBeFalse();
});

test('draft photographs are not shown anywhere on the website', function () {
    MediaItem::factory()->unpublished()->under(FlagshipProgramme::Surl)->inHero()->create(['is_cover' => true]);

    $this->get(route('resources.gallery'))->assertInertia(fn (Assert $page) => $page->has('items', 0));
    $this->get(route('work.surl'))->assertInertia(fn (Assert $page) => $page->where('cover', null)->has('photos', 0));
    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->has('heroMedia', 0));
});

test('editors who cannot publish add photographs as drafts and cannot change live ones', function () {
    $editor = User::factory()->restrictedAdmin([Permission::EditWebsite])->create();
    $live = MediaItem::factory()->create();

    $this->actingAs($editor)->post(route('admin.gallery.store'), [
        'type' => 'photo',
        'is_published' => true,
        'items' => [['file' => UploadedFile::fake()->image('one.jpg'), 'alt_text' => 'Pupils']],
    ])->assertSessionHasNoErrors();

    expect(MediaItem::query()->whereKeyNot($live->id)->sole()->isPublished())->toBeFalse();

    $this->actingAs($editor)->put(route('admin.gallery.update', $live), ['alt_text' => 'Changed'])->assertForbidden();
    $this->actingAs($editor)->put(route('admin.gallery.order'), ['ids' => [$live->id]])->assertForbidden();
    $this->actingAs($editor)->delete(route('admin.gallery.destroy', $live))->assertForbidden();
});

test('removing a programme keeps its photographs, in the Media Gallery', function () {
    $programme = Programme::factory()->create();
    $photo = MediaItem::factory()->create(['programme_id' => $programme->id, 'show_in_gallery' => false]);

    $this->actingAs($this->admin)->delete(route('admin.programmes.destroy', $programme))->assertRedirect();

    $photo->refresh();
    expect($photo->programme_id)->toBeNull()
        ->and($photo->show_in_gallery)->toBeTrue();
});

test('the gallery can be listed by where items are shown', function () {
    $underSurl = MediaItem::factory()->under(FlagshipProgramme::Surl)->create();
    MediaItem::factory()->create();

    $this->actingAs($this->admin)->get(route('admin.gallery.index', ['under' => 'surl']))->assertInertia(fn (Assert $page) => $page
        ->component('admin/gallery/Index')
        ->where('under', 'surl')
        ->has('items', 1)
        ->where('items.0.id', $underSurl->id)
    );
});

test('removing an item deletes its files', function () {
    Storage::disk('public')->put('gallery/video.mp4', 'video');
    Storage::disk('public')->put('gallery/posters/poster.jpg', 'poster');
    $item = MediaItem::factory()->video()->create(['file_path' => 'gallery/video.mp4', 'poster_path' => 'gallery/posters/poster.jpg']);

    $this->actingAs($this->admin)->delete(route('admin.gallery.destroy', $item))->assertRedirect(route('admin.gallery.index'));

    expect(MediaItem::count())->toBe(0);
    Storage::disk('public')->assertMissing(['gallery/video.mp4', 'gallery/posters/poster.jpg']);
});
