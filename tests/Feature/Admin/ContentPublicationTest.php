<?php

use App\Enums\Permission;
use App\Models\MediaItem;
use App\Models\Post;
use App\Models\Programme;
use App\Models\User;

test('an administrator unpublishes news without deleting it, and publishes it again', function () {
    $admin = User::factory()->restrictedAdmin([Permission::PublishWebsite])->create();
    $post = Post::factory()->create();
    $publishedAt = $post->published_at;

    $this->actingAs($admin)->put(route('admin.content.publication', ['news', $post->id]), ['is_published' => false])
        ->assertRedirect();

    expect($post->refresh()->isPublished())->toBeFalse();
    $this->get(route('resources.post', $post->slug))->assertNotFound();

    $this->actingAs($admin)->put(route('admin.content.publication', ['news', $post->id]), ['is_published' => true]);

    expect($post->refresh()->isPublished())->toBeTrue()
        ->and($post->published_at->isAfter($publishedAt))->toBeTrue();
    $this->get(route('resources.post', $post->slug))->assertOk();
});

test('gallery items can be unpublished from the list', function () {
    $admin = User::factory()->admin()->create();
    $item = MediaItem::factory()->create();

    $this->actingAs($admin)->put(route('admin.content.publication', ['gallery', $item->id]), ['is_published' => false]);

    expect($item->refresh()->isPublished())->toBeFalse();
});

test('only administrators who can publish may publish or unpublish', function () {
    $editor = User::factory()->restrictedAdmin([Permission::EditWebsite])->create();
    $post = Post::factory()->unpublished()->create();

    $this->actingAs($editor)->put(route('admin.content.publication', ['news', $post->id]), ['is_published' => true])
        ->assertForbidden();

    expect($post->refresh()->isPublished())->toBeFalse();
});

test('publishing a programme also needs the programmes permission', function () {
    $publisher = User::factory()->restrictedAdmin([Permission::PublishWebsite])->create();
    $programme = Programme::factory()->unpublished()->create();

    $this->actingAs($publisher)->put(route('admin.content.publication', ['programmes', $programme->id]), ['is_published' => true])
        ->assertForbidden();

    expect($programme->refresh()->isPublished())->toBeFalse();
});

test('unknown kinds of content and missing items are not found', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->put('/admin/published/users/1', ['is_published' => false])->assertNotFound();
    $this->actingAs($admin)->put(route('admin.content.publication', ['news', 999]), ['is_published' => false])->assertNotFound();
});
