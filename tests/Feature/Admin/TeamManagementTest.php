<?php

use App\Enums\Permission;
use App\Enums\TeamSection;
use App\Models\SiteSetting;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    $this->admin = User::factory()->admin()->create();
});

test('staff cannot manage the team page', function () {
    $this->actingAs(User::factory()->create())->get(route('admin.team.index'))->assertForbidden();
});

test('an admin adds someone to the leadership with a photograph', function () {
    $this->actingAs($this->admin)->post(route('admin.team.store'), [
        'name' => 'Ada Okon',
        'position' => 'Executive Director',
        'section' => 'leadership',
        'bio' => 'Ada leads CHICD.',
        'photo' => UploadedFile::fake()->image('ada.jpg'),
        'is_published' => true,
    ])->assertRedirect(route('admin.team.index'))->assertSessionHasNoErrors();

    $member = TeamMember::sole();
    expect($member->section)->toBe(TeamSection::Leadership)
        ->and($member->isPublished())->toBeTrue();
    Storage::disk('public')->assertExists($member->photo_path);
});

test('a person needs a name, role and section', function () {
    $this->actingAs($this->admin)->post(route('admin.team.store'), [])
        ->assertSessionHasErrors(['name', 'position', 'section']);
});

test('an admin can remove a photograph without replacing it', function () {
    Storage::disk('public')->put('team/photo.jpg', 'photo');
    $member = TeamMember::factory()->create(['photo_path' => 'team/photo.jpg']);

    $this->actingAs($this->admin)->put(route('admin.team.update', $member), [
        'name' => $member->name,
        'position' => $member->position,
        'section' => 'team',
        'remove_photo' => true,
        'is_published' => true,
    ])->assertSessionHasNoErrors();

    expect($member->fresh()->photo_path)->toBeNull();
    Storage::disk('public')->assertMissing('team/photo.jpg');
});

test('removing someone deletes their photograph', function () {
    Storage::disk('public')->put('team/photo.jpg', 'photo');
    $member = TeamMember::factory()->create(['photo_path' => 'team/photo.jpg']);

    $this->actingAs($this->admin)->delete(route('admin.team.destroy', $member))->assertRedirect(route('admin.team.index'));

    expect(TeamMember::count())->toBe(0);
    Storage::disk('public')->assertMissing('team/photo.jpg');
});

test('an administrator shows and hides the whole Leadership & Team page', function () {
    $this->actingAs($this->admin)->get(route('admin.team.index'))->assertInertia(fn ($page) => $page->where('isPageVisible', false));

    $this->actingAs($this->admin)->put(route('admin.team.page-visibility'), ['is_visible' => true])->assertRedirect();

    expect(SiteSetting::showsTeamPage())->toBeTrue();
    $this->get(route('about.leadership'))->assertOk();

    $this->actingAs($this->admin)->put(route('admin.team.page-visibility'), ['is_visible' => false]);

    expect(SiteSetting::showsTeamPage())->toBeFalse();
});

test('only administrators who can publish may show or hide the page', function () {
    $editor = User::factory()->restrictedAdmin([Permission::EditWebsite])->create();

    $this->actingAs($editor)->put(route('admin.team.page-visibility'), ['is_visible' => true])->assertForbidden();

    expect(SiteSetting::showsTeamPage())->toBeFalse();
});

test('an administrator rearranges people', function () {
    $first = TeamMember::factory()->leadership()->create(['sort_order' => 1]);
    $second = TeamMember::factory()->leadership()->create(['sort_order' => 2]);

    $this->actingAs($this->admin)->put(route('admin.team.order'), ['ids' => [$second->id, $first->id]])->assertRedirect();

    expect($second->refresh()->sort_order)->toBe(1)
        ->and($first->refresh()->sort_order)->toBe(2);
});

test('editors who cannot publish cannot rearrange people already on the website', function () {
    $editor = User::factory()->restrictedAdmin([Permission::EditWebsite])->create();
    $member = TeamMember::factory()->create(['sort_order' => 5]);

    $this->actingAs($editor)->put(route('admin.team.order'), ['ids' => [$member->id]])->assertForbidden();

    expect($member->refresh()->sort_order)->toBe(5);
});
