<?php

use App\Enums\Permission;
use App\Models\SiteSetting;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('an administrator sets the full office address, which the website shows', function () {
    $admin = User::factory()->restrictedAdmin([Permission::PublishWebsite])->create();

    $this->actingAs($admin)->put(route('admin.website-settings.update'), [
        'address' => "  12 Example   Street\r\n\r\nUyo, Akwa Ibom State  \nNigeria",
        'email' => 'hello@example.org',
        'phone' => '',
    ])->assertSessionHasNoErrors()->assertRedirect();

    $this->get(route('contact'))->assertInertia(fn (Assert $page) => $page
        ->where('site.contact.address', "12 Example Street\nUyo, Akwa Ibom State\nNigeria")
        ->where('site.contact.email', 'hello@example.org')
        ->where('site.contact.phone', null)
    );
});

test('the contact details need a valid email address', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->put(route('admin.website-settings.update'), ['email' => 'not an email'])
        ->assertSessionHasErrors('email');
});

test('until they are saved, the contact details come from the configuration', function () {
    SiteSetting::query()->delete();
    SiteSetting::store([]);
    config(['chicd.contact.address' => 'Uyo, Akwa Ibom State, Nigeria']);

    $this->get(route('contact'))->assertInertia(fn (Assert $page) => $page
        ->where('site.contact.address', 'Uyo, Akwa Ibom State, Nigeria')
    );
});

test('only administrators who can publish may change the contact details', function () {
    $editor = User::factory()->restrictedAdmin([Permission::EditWebsite])->create();

    $this->actingAs($editor)->get(route('admin.website-settings.edit'))->assertForbidden();
    $this->actingAs($editor)->put(route('admin.website-settings.update'), ['email' => 'x@example.org'])->assertForbidden();
});

test('the website shows the confirmed office address and support email address', function () {
    $this->get(route('contact'))->assertInertia(fn (Assert $page) => $page
        ->where('site.contact.address', "3 Ernest Bassey Street, off Oron Road\nUyo, Akwa Ibom State\nNigeria")
        ->where('site.contact.email', 'support@chicd.org')
    );
});

test('an administrator sets the office entrance pin as Google Maps copies it', function () {
    $admin = User::factory()->restrictedAdmin([Permission::PublishWebsite])->create();

    $this->get(route('contact'))->assertInertia(fn (Assert $page) => $page->where('site.mapPin', null));

    $this->actingAs($admin)->put(route('admin.website-settings.update'), [
        'address' => '3 Ernest Bassey Street',
        'email' => 'support@chicd.org',
        'map_pin' => ' 5.0213489, 7.9301234 ',
    ])->assertSessionHasNoErrors();

    $this->get(route('contact'))->assertInertia(fn (Assert $page) => $page
        ->where('site.mapPin.latitude', 5.0213489)
        ->where('site.mapPin.longitude', 7.9301234)
    );

    $this->actingAs($admin)->get(route('admin.website-settings.edit'))->assertInertia(fn (Assert $page) => $page
        ->where('mapPin', '5.0213489, 7.9301234')
    );

    $this->actingAs($admin)->put(route('admin.website-settings.update'), [
        'address' => '3 Ernest Bassey Street',
        'email' => 'support@chicd.org',
        'map_pin' => '',
    ])->assertSessionHasNoErrors();

    $this->get(route('contact'))->assertInertia(fn (Assert $page) => $page->where('site.mapPin', null));
});

test('the office entrance pin must be a latitude and longitude', function (string $pin) {
    $admin = User::factory()->restrictedAdmin([Permission::PublishWebsite])->create();

    $this->actingAs($admin)->put(route('admin.website-settings.update'), ['map_pin' => $pin])
        ->assertSessionHasErrors('map_pin');
})->with(['Ernest Bassey Street', '95.1, 7.9', '5.02', '5.02, 7.93, 1']);

test('an administrator changes the social media links, and an empty one is hidden', function () {
    $admin = User::factory()->restrictedAdmin([Permission::PublishWebsite])->create();

    $this->actingAs($admin)->put(route('admin.website-settings.update'), [
        'social' => ['facebook' => 'https://facebook.com/new', 'instagram' => '', 'tiktok' => '', 'linkedin' => ''],
    ])->assertSessionHasNoErrors();

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->where('site.social', ['facebook' => 'https://facebook.com/new']));

    $this->put(route('admin.website-settings.update'), ['social' => ['facebook' => 'javascript:alert(1)']])
        ->assertSessionHasErrors('social.facebook');
});
