<?php

namespace App\Enums;

/**
 * Who can see a comment, clarification request or recommendation note on a
 * request. Enforced wherever the request's history is read: pages,
 * notifications and downloads.
 */
enum CommentVisibility: string
{
    case AllParties = 'all';
    case ReviewingOfficers = 'reviewers';
    case RecommendingOfficer = 'recommender';
    case Applicant = 'applicant';
    case SelectedOfficers = 'selected';

    /**
     * Human-readable label shown when choosing who can see a comment.
     */
    public function label(): string
    {
        return match ($this) {
            self::AllParties => 'All parties',
            self::ReviewingOfficers => 'Reviewing officers only',
            self::RecommendingOfficer => 'Recommending officer only',
            self::Applicant => 'Applicant only',
            self::SelectedOfficers => 'Selected officer(s)',
        };
    }

    /**
     * What the option means.
     */
    public function description(): string
    {
        return match ($this) {
            self::AllParties => 'The applicant and every authorised officer involved in the request.',
            self::ReviewingOfficers => 'Only the authorised officers reviewing the request, not the applicant.',
            self::RecommendingOfficer => 'Only the officer who forwarded the request to you.',
            self::Applicant => 'Only the staff member who made the request.',
            self::SelectedOfficers => 'Only the officers you choose.',
        };
    }

    /**
     * Whether the comment is addressed to particular people, who can be
     * asked to respond.
     */
    public function isAddressed(): bool
    {
        return match ($this) {
            self::RecommendingOfficer, self::Applicant, self::SelectedOfficers => true,
            default => false,
        };
    }
}
