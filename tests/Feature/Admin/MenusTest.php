<?php

use App\Enums\Permission;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @param  array<string, mixed>  $link
 * @return array<string, mixed>
 */
function menusWith(array $link): array
{
    $builtIn = ['key' => 'home', 'title' => 'Home', 'hidden' => false];

    return ['main' => [$builtIn, ['hidden' => false, ...$link]], 'quick' => [$builtIn], 'policies' => [$builtIn]];
}

beforeEach(function () {
    $this->admin = User::factory()->restrictedAdmin([Permission::PublishWebsite])->create();
});

test('an administrator changes the menus and puts the original ones back', function () {
    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->where('site.menus', null));

    $this->actingAs($this->admin)->put(route('admin.menus.update'), menusWith(['title' => 'Annual report', 'href' => 'https://example.org/report']))
        ->assertSessionHasNoErrors();

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->where('site.menus.main.0.key', 'home')
        ->where('site.menus.main.1.title', 'Annual report')
        ->where('site.menus.main.1.href', 'https://example.org/report')
    );

    $this->delete(route('admin.menus.destroy'))->assertRedirect(route('admin.menus.edit'));

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->where('site.menus', null));
});

test('an added link must lead to a page on this website or a web address', function (?string $href, bool $isAccepted) {
    $response = $this->actingAs($this->admin)->put(route('admin.menus.update'), menusWith(['title' => 'Link', 'href' => $href]));

    $isAccepted ? $response->assertSessionHasNoErrors() : $response->assertSessionHasErrors('main.1.href');
})->with([
    ['/donate', true],
    ['https://example.org', true],
    ['javascript:alert(1)', false],
    ['//example.org', false],
    ['/\\example.org', false],
    ['example.org', false],
    [null, false],
]);

test('two links in one menu cannot share a name', function () {
    $this->actingAs($this->admin)->put(route('admin.menus.update'), menusWith(['title' => 'home', 'href' => '/donate']))
        ->assertSessionHasErrors('main');
});

test('only administrators who can publish the website may change the menus', function () {
    $editor = User::factory()->restrictedAdmin([Permission::EditWebsite])->create();

    $this->actingAs($editor)->get(route('admin.menus.edit'))->assertForbidden();
    $this->actingAs($editor)->put(route('admin.menus.update'), menusWith(['title' => 'Link', 'href' => '/donate']))->assertForbidden();
    $this->actingAs($editor)->delete(route('admin.menus.destroy'))->assertForbidden();
});
