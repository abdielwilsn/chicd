<?php

use App\Enums\Permission;
use App\Enums\StaffCategory;
use App\Enums\StatisticSource;
use App\Models\OrganisationStatistic;
use App\Models\Programme;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->admin = User::factory()->restrictedAdmin([Permission::ManageStatistics, Permission::PublishWebsite])->create();
});

test('the home page keeps the figures it showed before they could be edited', function () {
    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->component('site/Home')
        ->has('statistics', 4)
        ->where('statistics.0.value', '7')
        ->where('statistics.0.unit', 'years')
        ->where('statistics.3.unit', 'programmes')
    );
});

test('an administrator adds a figure, which the home page shows in the chosen position', function () {
    OrganisationStatistic::query()->delete();
    OrganisationStatistic::factory()->create(['value' => '5', 'unit' => 'areas', 'sort_order' => 2]);

    $this->actingAs($this->admin)->post(route('admin.statistics.store'), [
        'value' => ' 1,500+ ',
        'unit' => 'children',
        'label' => 'Children reached   through school feeding',
        'sort_order' => 1,
    ])->assertSessionHasNoErrors()->assertRedirect();

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->where('statistics.0.value', '1,500+')
        ->where('statistics.0.label', 'Children reached through school feeding')
        ->where('statistics.1.unit', 'areas')
    );
});

test('a figure needs a value and what it counts', function () {
    $this->actingAs($this->admin)->post(route('admin.statistics.store'), [
        'value' => '',
        'label' => '',
    ])->assertSessionHasErrors([
        'value' => 'Enter the figure, for example 12 or 1,500+.',
        'label' => 'Say what the figure counts.',
    ]);
});

test('an administrator changes and removes figures', function () {
    $statistic = OrganisationStatistic::factory()->create(['value' => '2', 'unit' => 'states']);

    $this->actingAs($this->admin)->put(route('admin.statistics.update', $statistic), [
        'value' => '3',
        'unit' => '',
        'label' => 'States where we work',
    ])->assertSessionHasNoErrors();

    $statistic->refresh();
    expect($statistic->value)->toBe('3')
        ->and($statistic->unit)->toBeNull()
        ->and($statistic->label)->toBe('States where we work');

    $this->actingAs($this->admin)->delete(route('admin.statistics.destroy', $statistic))->assertRedirect();

    expect(OrganisationStatistic::query()->whereKey($statistic->id)->exists())->toBeFalse();
});

test('editing the website does not by itself allow changing the statistics', function () {
    $editor = User::factory()->restrictedAdmin([Permission::EditWebsite, Permission::PublishWebsite])->create();
    $statistic = OrganisationStatistic::query()->first();

    $this->actingAs($editor)->get(route('admin.statistics.index'))->assertForbidden();
    $this->actingAs($editor)->post(route('admin.statistics.store'), ['value' => '9', 'label' => 'Anything'])->assertForbidden();
    $this->actingAs($editor)->delete(route('admin.statistics.destroy', $statistic))->assertForbidden();

    expect($statistic->fresh())->not->toBeNull();
});

test('the statistics page lists the figures in page order', function () {
    $this->actingAs($this->admin)->get(route('admin.statistics.index'))->assertInertia(fn (Assert $page) => $page
        ->component('admin/statistics/Index')
        ->has('statistics', 4)
        ->where('statistics.0.value', '7')
    );
});

test('the programmes figure counts the programmes on the website by itself', function () {
    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->where('statistics.3.unit', 'programmes')
        ->where('statistics.3.value', '2')
    );

    Programme::factory()->create();
    Programme::factory()->unpublished()->create();

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->where('statistics.3.value', '3'));
});

test('an administrator adds a counted figure without entering a value', function () {
    $this->actingAs($this->admin)->post(route('admin.statistics.store'), [
        'source' => StatisticSource::StaffMembers->value,
        'unit' => 'staff',
        'label' => 'People working at CHICD',
    ])->assertSessionHasNoErrors();

    $statistic = OrganisationStatistic::query()->latest('id')->first();
    expect($statistic->source)->toBe(StatisticSource::StaffMembers)
        ->and($statistic->value)->toBeNull()
        ->and($statistic->displayValue())->toBe('1');
});

test('a hidden figure is kept but not shown on the home page', function () {
    $statistic = OrganisationStatistic::query()->ordered()->first();

    $this->actingAs($this->admin)->put(route('admin.statistics.update', $statistic), [
        'value' => $statistic->value,
        'unit' => $statistic->unit,
        'label' => $statistic->label,
        'is_visible' => false,
    ])->assertSessionHasNoErrors();

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->has('statistics', 3)
        ->where('statistics.0.unit', 'states')
    );
    $this->actingAs($this->admin)->get(route('admin.statistics.index'))->assertInertia(fn (Assert $page) => $page
        ->has('statistics', 4)
        ->where('statistics.0.is_visible', false)
    );
});

test('the volunteers figure counts active staff portal accounts in the Volunteers category', function () {
    User::factory()->count(2)->create(['staff_category' => StaffCategory::Volunteers]);
    User::factory()->create(['staff_category' => StaffCategory::Volunteers, 'deactivated_at' => now()]);
    User::factory()->create(['staff_category' => StaffCategory::Technical]);

    $this->actingAs($this->admin)->post(route('admin.statistics.store'), [
        'source' => StatisticSource::Volunteers->value,
        'unit' => 'volunteers',
        'label' => 'Volunteers supporting our work',
    ])->assertSessionHasNoErrors();

    $volunteers = fn ($statistics): ?string => collect($statistics)->firstWhere('unit', 'volunteers')['value'] ?? null;

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->where('statistics', fn ($statistics) => $volunteers($statistics) === '2'));

    User::factory()->create(['staff_category' => StaffCategory::Volunteers]);

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->where('statistics', fn ($statistics) => $volunteers($statistics) === '3'));
});

test('an administrator who cannot publish adds figures hidden and cannot change live ones', function () {
    $manager = User::factory()->restrictedAdmin([Permission::ManageStatistics])->create();
    $live = OrganisationStatistic::factory()->create(['value' => '12', 'label' => 'Communities reached', 'is_visible' => true]);

    $this->actingAs($manager)->post(route('admin.statistics.store'), [
        'value' => '1,500+',
        'label' => 'People reached',
        'is_visible' => true,
    ])->assertSessionHasNoErrors();

    $added = OrganisationStatistic::query()->where('label', 'People reached')->sole();
    expect($added->is_visible)->toBeFalse();

    $this->actingAs($manager)->put(route('admin.statistics.update', $added), [
        'value' => '2,000+',
        'label' => 'People reached',
        'is_visible' => true,
    ])->assertSessionHasNoErrors();

    $added->refresh();
    expect($added->value)->toBe('2,000+')
        ->and($added->is_visible)->toBeFalse();

    $this->actingAs($manager)->put(route('admin.statistics.update', $live), ['value' => '99', 'label' => 'Communities reached'])
        ->assertForbidden();
    $this->actingAs($manager)->delete(route('admin.statistics.destroy', $live))->assertForbidden();

    expect($live->fresh()->value)->toBe('12');
});
