<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreNewsletterSubscriptionRequest;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

class NewsletterSubscriptionController extends Controller
{
    /**
     * Subscribe an email address to CHICD updates.
     *
     * Existing subscribers receive the same response so the form does not
     * reveal which addresses are already on the list.
     */
    public function store(StoreNewsletterSubscriptionRequest $request): RedirectResponse
    {
        $subscriber = NewsletterSubscriber::firstOrCreate(
            ['email' => strtolower($request->validated('email'))],
            ['name' => $request->validated('name')],
        );

        if ($subscriber->unsubscribed_at !== null) {
            $subscriber->forceFill(['unsubscribed_at' => null])->save();
        }

        return back();
    }

    /**
     * Ask the subscriber to confirm. Opening the link changes nothing,
     * because mail scanners open links too.
     */
    public function confirmUnsubscribe(Request $request, NewsletterSubscriber $subscriber): Response
    {
        return Inertia::render('site/Unsubscribe', [
            'email' => $subscriber->email,
            'isUnsubscribed' => $subscriber->unsubscribed_at !== null,
            'action' => $request->getRequestUri(),
        ]);
    }

    /**
     * Unsubscribe, from the page or from a mail app's own button.
     */
    public function unsubscribe(Request $request, NewsletterSubscriber $subscriber): RedirectResponse|HttpResponse
    {
        if ($subscriber->unsubscribed_at === null) {
            $subscriber->forceFill(['unsubscribed_at' => now()])->save();
        }

        return $request->has('List-Unsubscribe') ? response()->noContent() : back();
    }
}
