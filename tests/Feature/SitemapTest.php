<?php

use App\Models\Post;
use App\Models\Programme;
use App\Models\SiteSetting;

test('the sitemap lists the public pages and published content only', function () {
    $published = Post::factory()->create(['published_at' => now()->subDay()]);
    $draft = Post::factory()->create(['published_at' => null]);
    $programme = Programme::factory()->create(['published_at' => now()->subDay()]);

    $response = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
    $xml = simplexml_load_string($response->getContent());
    $urls = array_map(strval(...), iterator_to_array($xml->url, false) ? array_map(fn ($url) => $url->loc, iterator_to_array($xml->url, false)) : []);

    expect($urls)->toContain(route('home'), route('donate'), route('resources.post', $published), route('work.programme', $programme))
        ->not->toContain(route('resources.post', $draft))
        ->not->toContain(route('about.leadership'));

    foreach ($urls as $url) {
        $this->get($url)->assertOk();
    }
});

test('the team page is listed once it is shown', function () {
    SiteSetting::store([SiteSetting::ShowTeamPage => true]);

    expect($this->get('/sitemap.xml')->getContent())->toContain(route('about.leadership'));
});
