<?php

use App\Enums\Permission;
use App\Models\SiteSetting;
use App\Models\User;

test('an administrator sets the suggested amounts, smallest first on the Donate page', function () {
    $admin = User::factory()->restrictedAdmin([Permission::ManageDonations])->create();

    $this->actingAs($admin)->put(route('admin.donation-settings.update'), ['suggested' => [20000, 2000, 7500]])
        ->assertSessionHasNoErrors();

    expect(SiteSetting::donationAmounts()['suggested'])->toBe([2000, 7500, 20000]);
    expect(json_encode($this->get(route('donate'))->inertiaProps()))->toContain('[2000,7500,20000]');
});

test('the suggested amounts must be ones the Donate page accepts', function (array $amounts) {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->put(route('admin.donation-settings.update'), ['suggested' => $amounts])->assertSessionHasErrors();
})->with([[[5000]], [[50, 5000]], [[5000, 5000]], [[1000.5, 5000]]]);

test('only administrators who manage donations may change the amounts', function () {
    $other = User::factory()->restrictedAdmin([Permission::PublishWebsite])->create();

    $this->actingAs($other)->put(route('admin.donation-settings.update'), ['suggested' => [1000, 2000]])->assertForbidden();
});
