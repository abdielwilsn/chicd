<?php

use App\Enums\Permission;
use App\Models\User;
use App\Support\PageText;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->admin = User::factory()->restrictedAdmin([Permission::PublishWebsite])->create();
});

test('each page can be opened, and saving it unchanged is accepted and changes no wording', function (string $page) {
    $original = PageText::of($page);

    $this->actingAs($this->admin)->get(route('admin.page-text.edit', $page))
        ->assertOk()
        ->assertInertia(fn (Assert $inertia) => $inertia->component('admin/page-text/Edit')->where('text', $original));

    $this->put(route('admin.page-text.update', $page), ['text' => $original])->assertSessionHasNoErrors();

    expect(PageText::of($page))->toBe($original)->and(PageText::isChanged($page))->toBeTrue();
})->with(fn () => array_keys(require __DIR__.'/../../../config/site_pages.php'));

test('the website shows changed wording, and the original once it is put back', function () {
    $original = PageText::of('about');

    $this->actingAs($this->admin)
        ->put(route('admin.page-text.update', 'about'), ['text' => [...$original, 'title' => '  A new   heading ']])
        ->assertSessionHasNoErrors();

    $this->get(route('about.index'))->assertInertia(fn (Assert $page) => $page->where('pageText.about.title', 'A new heading'));

    $this->delete(route('admin.page-text.destroy', 'about'))->assertRedirect(route('admin.page-text.edit', 'about'));

    $this->get(route('about.index'))->assertInertia(fn (Assert $page) => $page->where('pageText.about', $original));
    expect(PageText::isChanged('about'))->toBeFalse();
});

test('the flagship programmes\' names and summaries can be changed everywhere they appear', function () {
    $text = PageText::of('programmes');
    $text['programmes'][1]['tagline'] = 'Changed wording';

    $this->actingAs($this->admin)
        ->put(route('admin.page-text.update', 'programmes'), ['text' => $text])
        ->assertSessionHasNoErrors();

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->count('site.flagshipProgrammes', 2)
        ->where('site.flagshipProgrammes.1.tagline', 'Changed wording')
    );
});

test('nothing on a page may be left empty', function () {
    $this->actingAs($this->admin)
        ->put(route('admin.page-text.update', 'about'), ['text' => [...PageText::of('about'), 'title' => ' ']])
        ->assertSessionHasErrors(['text.title' => 'Please fill this in.']);

    expect(PageText::isChanged('about'))->toBeFalse();
});

test('a list the design depends on keeps its number of entries', function () {
    foreach (array_keys(PageText::pages()) as $page) {
        foreach (PageText::fields($page) as $name => $field) {
            if ($field['type'] === 'items' && ($field['fixed'] ?? false)) {
                $this->actingAs($this->admin)
                    ->put(route('admin.page-text.update', $page), ['text' => [...PageText::of($page), $name => array_slice($field['default'], 1)]])
                    ->assertSessionHasErrors("text.{$name}");
            }
        }
    }
});

test('only administrators who can publish the website may change its text', function () {
    $editor = User::factory()->restrictedAdmin([Permission::EditWebsite])->create();

    $this->actingAs($editor)->get(route('admin.page-text.index'))->assertForbidden();
    $this->actingAs($editor)->put(route('admin.page-text.update', 'about'), ['text' => PageText::of('about')])->assertForbidden();
    $this->actingAs($this->admin)->get(route('admin.page-text.index'))->assertOk();
    $this->actingAs($this->admin)->get('/admin/page-text/no-such-page')->assertNotFound();
});
