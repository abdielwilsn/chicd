<?php

use App\Enums\Permission;
use App\Jobs\SendNewsletterBatch;
use App\Mail\NewsletterMail;
use App\Models\Newsletter;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    config(['mail.mailers.newsletter.host' => 'smtp.example.org']);
    $this->admin = User::factory()->restrictedAdmin([Permission::PublishWebsite])->create();
    $this->newsletter = Newsletter::factory()->create(['subject' => 'December news']);
});

test('an administrator writes a draft and sends a test to themselves only', function () {
    Mail::fake();
    NewsletterSubscriber::factory()->create();

    $this->actingAs($this->admin)->post(route('admin.newsletters.store'), ['subject' => 'Hello', 'body' => 'News'])->assertSessionHasNoErrors();
    $draft = Newsletter::query()->latest('id')->first();
    $this->post(route('admin.newsletters.test', $draft))->assertRedirect();

    Mail::assertSentCount(1);
    Mail::assertSent(NewsletterMail::class, fn (NewsletterMail $mail) => $mail->hasTo($this->admin->email));
    expect($draft->fresh()->isDraft())->toBeTrue();
});

test('sending reaches each subscriber once, and nobody who unsubscribed', function () {
    Mail::fake();
    NewsletterSubscriber::factory()->count(12)->create();
    $former = NewsletterSubscriber::factory()->create(['unsubscribed_at' => now()]);

    $this->actingAs($this->admin)->post(route('admin.newsletters.send', $this->newsletter))->assertRedirect(route('admin.newsletters.index'));

    Mail::assertSentCount(12);
    Mail::assertNotSent(NewsletterMail::class, fn (NewsletterMail $mail) => $mail->hasTo($former->email));
    $this->get(route('admin.newsletters.index'))->assertInertia(fn (Assert $page) => $page
        ->where('newsletters.0.delivered', 12)->where('newsletters.0.pending', 0)->where('subscriberCount', 12));

    $this->post(route('admin.newsletters.send', $this->newsletter))->assertConflict();
    $this->put(route('admin.newsletters.update', $this->newsletter), ['subject' => 'x', 'body' => 'y'])->assertConflict();
    Mail::assertSentCount(12);
});

test('sending is spread out to stay within the hourly limit', function () {
    Queue::fake();
    Mail::fake();
    config(['chicd.newsletter.per_hour' => 100]);
    NewsletterSubscriber::factory()->count(6)->create();
    $this->actingAs($this->admin)->post(route('admin.newsletters.send', $this->newsletter));

    (new SendNewsletterBatch($this->newsletter))->handle();

    Mail::assertSentCount(5);
    Queue::assertPushed(SendNewsletterBatch::class, 2);
    Queue::assertPushed(SendNewsletterBatch::class, fn (SendNewsletterBatch $job) => $job->delay !== null && now()->diffInSeconds($job->delay) > 170);
});

test('one failure does not stop the others, and can be sent again', function () {
    NewsletterSubscriber::factory()->count(2)->create();
    Mail::shouldReceive('mailer->to->send')->times(3)->andReturnUsing(
        fn () => throw new RuntimeException('Refused'), fn () => null, fn () => null,
    );

    $this->actingAs($this->admin)->post(route('admin.newsletters.send', $this->newsletter));
    expect($this->newsletter->deliveries()->whereNotNull('failed_at')->count())->toBe(1)
        ->and($this->newsletter->deliveries()->whereNotNull('sent_at')->count())->toBe(1);

    $this->post(route('admin.newsletters.retry', $this->newsletter));
    expect($this->newsletter->deliveries()->whereNotNull('sent_at')->count())->toBe(2);
});

test('nothing is sent until a mail service for newsletters is set up', function () {
    Mail::fake();
    config(['mail.mailers.newsletter.host' => null]);
    NewsletterSubscriber::factory()->create();

    $this->actingAs($this->admin)->post(route('admin.newsletters.send', $this->newsletter))->assertConflict();
    $this->post(route('admin.newsletters.test', $this->newsletter))->assertConflict();

    Mail::assertNothingSent();
    expect($this->newsletter->fresh()->isDraft())->toBeTrue();
});

test('the email shows the text safely, with an unsubscribe link', function () {
    $this->newsletter->update(['body' => "First <script>alert(1)</script>\n\nSee https://chicd.org/donate."]);
    $subscriber = NewsletterSubscriber::factory()->create();
    $mail = new NewsletterMail($this->newsletter, $subscriber);

    $mail->assertHasSubject('December news');
    $mail->assertDontSeeInHtml('<script>', false);
    $mail->assertSeeInHtml('href="https://chicd.org/donate"', false);
    $mail->assertSeeInHtml('newsletter/unsubscribe/'.$subscriber->id, false);
    $mail->assertSeeInText($subscriber->unsubscribeUrl());
    expect($mail->headers()->text['List-Unsubscribe'])->toBe('<'.$subscriber->unsubscribeUrl().'>');
});

test('a subscriber unsubscribes from their own link after confirming', function () {
    $subscriber = NewsletterSubscriber::factory()->create(['email' => 'ada@example.com']);
    $url = $subscriber->unsubscribeUrl();

    $this->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page->component('site/Unsubscribe')->where('email', 'ada@example.com')->where('isUnsubscribed', false));
    expect($subscriber->fresh()->unsubscribed_at)->toBeNull();

    $this->from($url)->post($url)->assertRedirect($url);
    expect($subscriber->fresh()->unsubscribed_at)->not->toBeNull();

    $other = NewsletterSubscriber::factory()->create();
    $this->post($other->unsubscribeUrl(), ['List-Unsubscribe' => 'One-Click'])->assertNoContent();
    expect($other->fresh()->unsubscribed_at)->not->toBeNull();
});

test('an unsubscribe link cannot be guessed', function () {
    $subscriber = NewsletterSubscriber::factory()->create();

    $this->get("/newsletter/unsubscribe/{$subscriber->id}")->assertForbidden();
    $this->post("/newsletter/unsubscribe/{$subscriber->id}")->assertForbidden();
});

test('the subscriber list is downloaded without formulas, and people can be removed', function () {
    $subscriber = NewsletterSubscriber::factory()->create(['email' => 'ada@example.com', 'name' => '=1+1']);

    $csv = $this->actingAs($this->admin)->get(route('admin.newsletter-subscribers.export'))->assertOk()->streamedContent();
    expect($csv)->toContain("ada@example.com,'=1+1");

    $this->delete(route('admin.newsletter-subscribers.destroy', $subscriber))->assertRedirect();
    $this->assertDatabaseEmpty('newsletter_subscribers');
});

test('only administrators who can publish the website may use the newsletter', function () {
    $editor = User::factory()->restrictedAdmin([Permission::EditWebsite])->create();

    $this->actingAs($editor)->get(route('admin.newsletters.index'))->assertForbidden();
    $this->actingAs($editor)->get(route('admin.newsletter-subscribers.export'))->assertForbidden();
    $this->actingAs($editor)->post(route('admin.newsletters.send', $this->newsletter))->assertForbidden();
});
