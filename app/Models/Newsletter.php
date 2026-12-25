<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\NewsletterFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * An update written in the staff portal and emailed to the subscribers. It
 * can be changed until it is sent.
 *
 * @property int $id
 * @property string $subject
 * @property string $body
 * @property int|null $sent_by
 * @property CarbonImmutable|null $sent_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read int|null $delivered_count
 * @property-read int|null $failed_count
 * @property-read int|null $pending_count
 */
#[Fillable(['subject', 'body'])]
class Newsletter extends Model
{
    /** @use HasFactory<NewsletterFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['sent_at' => 'datetime'];
    }

    /**
     * Whether a mail service for newsletters is set up. They never go
     * through the everyday mailbox: its provider does not allow bulk email,
     * and a block would also stop receipts and password links.
     */
    public static function canBeSent(): bool
    {
        return filled(config('mail.mailers.newsletter.host'));
    }

    public function isDraft(): bool
    {
        return $this->sent_at === null;
    }

    /**
     * @return HasMany<NewsletterDelivery, $this>
     */
    public function deliveries(): HasMany
    {
        return $this->hasMany(NewsletterDelivery::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function sentBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }

    /**
     * The body as safe HTML: a paragraph for each block of text, with web
     * addresses made into links.
     */
    public function bodyHtml(): string
    {
        $paragraphs = preg_split('/\R\s*\R/', trim($this->body)) ?: [];

        return implode("\n\n", array_map(function (string $paragraph): string {
            $html = preg_replace('~https?://[^\s<]*[^\s<.,;:!?)]~', '<a href="$0">$0</a>', e(trim($paragraph)));

            return '<p>'.preg_replace('/\s*\R\s*/', '<br>', (string) $html).'</p>';
        }, $paragraphs));
    }
}
