<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveNewsletterRequest;
use App\Jobs\SendNewsletterBatch;
use App\Mail\NewsletterMail;
use App\Models\Newsletter;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class NewsletterController extends Controller
{
    /**
     * Every newsletter with its progress, and the people subscribed.
     */
    public function index(): Response
    {
        $timezone = config('chicd.timezone');
        $subscribers = NewsletterSubscriber::query()->subscribed()->latest()->latest('id')->paginate(50);

        return Inertia::render('admin/newsletters/Index', [
            'newsletters' => Newsletter::query()
                ->with('sentBy:id,name')
                ->withCount([
                    'deliveries as delivered_count' => fn ($query) => $query->whereNotNull('sent_at'),
                    'deliveries as failed_count' => fn ($query) => $query->whereNotNull('failed_at'),
                    'deliveries as pending_count' => fn ($query) => $query->whereNull('sent_at')->whereNull('failed_at'),
                ])
                ->orderByRaw('sent_at is not null')->latest('sent_at')->latest('id')
                ->get()
                ->map(fn (Newsletter $newsletter): array => [
                    'id' => $newsletter->id,
                    'subject' => $newsletter->subject,
                    'sent_on' => $newsletter->sent_at?->setTimezone($timezone)->format('j M Y, H:i'),
                    'sent_by' => $newsletter->sentBy?->name,
                    'delivered' => $newsletter->delivered_count,
                    'failed' => $newsletter->failed_count,
                    'pending' => $newsletter->pending_count,
                ]),
            'subscribers' => $subscribers->getCollection()->map(fn (NewsletterSubscriber $subscriber): array => [
                'id' => $subscriber->id,
                'email' => $subscriber->email,
                'joined_on' => $subscriber->created_at?->setTimezone($timezone)->format('j M Y'),
            ]),
            'subscriberCount' => $subscribers->total(),
            'pagination' => [
                'previousUrl' => $subscribers->previousPageUrl(),
                'nextUrl' => $subscribers->nextPageUrl(),
            ],
            'canSend' => Newsletter::canBeSent(),
        ]);
    }

    /**
     * The form for a new newsletter.
     */
    public function create(): Response
    {
        return Inertia::render('admin/newsletters/Form', ['newsletter' => null, 'canSend' => Newsletter::canBeSent(), 'subscriberCount' => 0]);
    }

    /**
     * Save a new newsletter as a draft.
     */
    public function store(SaveNewsletterRequest $request): RedirectResponse
    {
        $newsletter = Newsletter::create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Draft saved. Send yourself a test before sending it out.')]);

        return to_route('admin.newsletters.edit', $newsletter);
    }

    /**
     * The form for a draft.
     */
    public function edit(Newsletter $newsletter): Response
    {
        $this->ensureDraft($newsletter);

        return Inertia::render('admin/newsletters/Form', [
            'newsletter' => $newsletter->only(['id', 'subject', 'body']),
            'canSend' => Newsletter::canBeSent(),
            'subscriberCount' => NewsletterSubscriber::query()->subscribed()->count(),
        ]);
    }

    /**
     * Save changes to a draft.
     */
    public function update(SaveNewsletterRequest $request, Newsletter $newsletter): RedirectResponse
    {
        $this->ensureDraft($newsletter);

        $newsletter->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Draft saved.')]);

        return back();
    }

    /**
     * Delete a draft. Sent newsletters are kept as a record.
     */
    public function destroy(Newsletter $newsletter): RedirectResponse
    {
        $this->ensureDraft($newsletter);

        $newsletter->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Draft deleted.')]);

        return to_route('admin.newsletters.index');
    }

    /**
     * Email a copy to the administrator only.
     */
    public function test(Request $request, Newsletter $newsletter): RedirectResponse
    {
        $this->ensureConnected();

        try {
            Mail::mailer('newsletter')->to($request->user()->email)->send(new NewsletterMail($newsletter));
        } catch (Throwable $exception) {
            report($exception);
            Inertia::flash('toast', ['type' => 'error', 'message' => __('The test could not be sent. Ask your developer to check the newsletter mail service.')]);

            return back();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('A test was sent to :email.', ['email' => $request->user()->email])]);

        return back();
    }

    /**
     * Send a draft to everyone subscribed. They are listed first, so each
     * gets one copy even if sending is interrupted.
     */
    public function send(Request $request, Newsletter $newsletter): RedirectResponse
    {
        $this->ensureConnected();

        $recipients = DB::transaction(function () use ($request, $newsletter): int {
            $draft = Newsletter::query()->lockForUpdate()->findOrFail($newsletter->id);
            $this->ensureDraft($draft);

            $recipients = 0;

            NewsletterSubscriber::query()->subscribed()->select('id')->chunkById(500, function ($subscribers) use ($draft, &$recipients): void {
                $draft->deliveries()->getQuery()->insert($subscribers->map(fn (NewsletterSubscriber $subscriber): array => [
                    'newsletter_id' => $draft->id,
                    'newsletter_subscriber_id' => $subscriber->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ])->all());
                $recipients += $subscribers->count();
            });

            abort_if($recipients === 0, 409, 'Nobody is subscribed yet.');

            $draft->forceFill(['sent_at' => now(), 'sent_by' => $request->user()->id])->save();

            return $recipients;
        });

        SendNewsletterBatch::dispatch($newsletter);

        Inertia::flash('toast', ['type' => 'success', 'message' => trans_choice('{1} Sending to 1 subscriber.|[2,*] Sending to :count subscribers. It goes out a few at a time.', $recipients)]);

        return to_route('admin.newsletters.index');
    }

    /**
     * Try again for the subscribers it could not be sent to.
     */
    public function retry(Newsletter $newsletter): RedirectResponse
    {
        $this->ensureConnected();

        if ($newsletter->deliveries()->whereNotNull('failed_at')->update(['failed_at' => null]) > 0) {
            SendNewsletterBatch::dispatch($newsletter);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Sending again to those it did not reach.')]);

        return back();
    }

    private function ensureDraft(Newsletter $newsletter): void
    {
        abort_unless($newsletter->isDraft(), 409, 'This newsletter has already been sent.');
    }

    private function ensureConnected(): void
    {
        abort_unless(Newsletter::canBeSent(), 409, 'The newsletter mail service is not set up yet.');
    }
}
