<?php

namespace App\Http\Controllers;

use App\Models\Opportunity;
use App\Models\Post;
use App\Models\Programme;
use App\Models\SiteSetting;
use Carbon\CarbonInterface;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    /**
     * The website's fixed pages, by route name.
     *
     * @var list<string>
     */
    private const array Pages = [
        'home', 'about.index', 'about.story', 'about.values',
        'work.index', 'work.surl', 'work.safe-housing',
        'resources.research', 'resources.publications', 'resources.news', 'resources.gallery',
        'get-involved.index', 'get-involved.partnerships', 'get-involved.volunteer', 'get-involved.opportunities', 'get-involved.support',
        'contact', 'donate',
        'policies.index', 'policies.privacy', 'policies.safeguarding', 'policies.terms', 'policies.feedback',
    ];

    /**
     * List every page visitors can open, for search engines.
     */
    public function __invoke(): Response
    {
        $pages = SiteSetting::showsTeamPage() ? [...self::Pages, 'about.leadership'] : self::Pages;
        $entries = array_map(fn (string $page): string => $this->entry(route($page)), $pages);

        foreach (Programme::query()->published()->ordered()->get() as $programme) {
            $entries[] = $this->entry(route('work.programme', $programme), $programme->updated_at);
        }

        foreach (Post::query()->published()->latest('published_at')->get() as $post) {
            $entries[] = $this->entry(route('resources.post', $post), $post->updated_at);
        }

        foreach (Opportunity::query()->published()->open()->latest('published_at')->get() as $opportunity) {
            $entries[] = $this->entry(route('get-involved.opportunity', $opportunity), $opportunity->updated_at);
        }

        return response(
            '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n"
            .implode("\n", $entries)."\n</urlset>\n",
            headers: ['Content-Type' => 'application/xml; charset=UTF-8'],
        );
    }

    private function entry(string $url, ?CarbonInterface $changedAt = null): string
    {
        return '<url><loc>'.e($url).'</loc>'.($changedAt ? '<lastmod>'.$changedAt->toDateString().'</lastmod>' : '').'</url>';
    }
}
