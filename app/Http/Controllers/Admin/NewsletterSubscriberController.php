<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class NewsletterSubscriberController extends Controller
{
    /**
     * Download the people subscribed as a CSV file, for use in another
     * newsletter service.
     */
    public function export(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $output = fopen('php://output', 'w');

            if ($output === false) {
                throw new RuntimeException('Could not open the output stream for the subscribers CSV.');
            }

            // A byte-order mark so Excel opens the file as UTF-8.
            fwrite($output, "\u{FEFF}");
            fputcsv($output, ['Email', 'Name', 'Subscribed on'], escape: '');

            foreach (NewsletterSubscriber::query()->subscribed()->lazyById() as $subscriber) {
                fputcsv($output, array_map($this->asText(...), [
                    $subscriber->email,
                    (string) $subscriber->name,
                    (string) $subscriber->created_at?->setTimezone(config('chicd.timezone'))->format('Y-m-d'),
                ]), escape: '');
            }

            fclose($output);
        }, 'chicd-newsletter-subscribers.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Delete a subscriber's details, for example when they ask by email.
     */
    public function destroy(NewsletterSubscriber $subscriber): RedirectResponse
    {
        $subscriber->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':email was removed from the list.', ['email' => $subscriber->email])]);

        return back();
    }

    /**
     * Visitors typed these values, so stop a spreadsheet from running one
     * that looks like a formula.
     */
    private function asText(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
