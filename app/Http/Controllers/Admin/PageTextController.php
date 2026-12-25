<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdatePageTextRequest;
use App\Support\PageText;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The wording of the website's designed pages, such as About Us and the
 * policy summaries.
 */
class PageTextController extends Controller
{
    /**
     * The pages whose wording can be changed.
     */
    public function index(): Response
    {
        return Inertia::render('admin/page-text/Index', [
            'pages' => collect(PageText::pages())->map(fn (array $page, string $key): array => [
                'key' => $key,
                'label' => $page['label'],
                'note' => $page['note'] ?? null,
                'url' => route($page['route'], absolute: false),
                'isChanged' => PageText::isChanged($key),
            ])->values(),
        ]);
    }

    /**
     * The form for one page's wording.
     */
    public function edit(string $page): Response
    {
        $details = PageText::pages()[$page];

        return Inertia::render('admin/page-text/Edit', [
            'page' => [
                'key' => $page,
                'label' => $details['label'],
                'note' => $details['note'] ?? null,
                'url' => route($details['route'], absolute: false),
                'isChanged' => PageText::isChanged($page),
            ],
            'sections' => collect($details['sections'])->map(fn (array $fields, string $title): array => [
                'title' => $title,
                'fields' => collect($fields)->map(fn (array $field, string $name): array => [
                    'name' => $name,
                    ...collect($field)->except('default')->all(),
                ])->values(),
            ])->values(),
            'text' => PageText::of($page),
        ]);
    }

    /**
     * Save a page's wording, which the website shows straight away.
     */
    public function update(UpdatePageTextRequest $request, string $page): RedirectResponse
    {
        PageText::save($page, $request->pageText());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Text saved. The website shows it now.')]);

        return back();
    }

    /**
     * Return a page to its original wording.
     */
    public function destroy(string $page): RedirectResponse
    {
        PageText::save($page, null);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('The original text is back on the website.')]);

        return to_route('admin.page-text.edit', $page);
    }
}
