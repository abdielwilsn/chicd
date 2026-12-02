<?php

use App\Enums\Permission;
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
