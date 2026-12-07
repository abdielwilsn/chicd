<?php

namespace App\Enums;

/**
 * What happened to a request, in its history.
 */
enum RequestAction: string
{
    case Submitted = 'submitted';
    case RecommendedApproval = 'recommended_approval';
    case RecommendedRejection = 'recommended_rejection';
    case Approved = 'approved';
    case Declined = 'declined';
    case ClarificationRequested = 'clarification_requested';
    case Commented = 'commented';
    case Replied = 'replied';
    case Cancelled = 'cancelled';

    /**
     * Human-readable label shown in the request's history.
     */
    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'Submitted',
            self::RecommendedApproval => 'Recommended for approval',
            self::RecommendedRejection => 'Recommended for rejection',
            self::Approved => 'Approved',
            self::Declined => 'Declined',
            self::ClarificationRequested => 'Requested clarification',
            self::Commented => 'Commented',
            self::Replied => 'Replied',
            self::Cancelled => 'Cancelled by the applicant',
        };
    }

    /**
     * Whether this moves the request along. The applicant always learns that
     * a step happened and who took it, even when the note is not for them.
     */
    public function isStep(): bool
    {
        return match ($this) {
            self::Submitted, self::RecommendedApproval, self::RecommendedRejection,
            self::Approved, self::Declined, self::Cancelled => true,
            default => false,
        };
    }

    /**
     * Whether this is a recommendation that forwards the request.
     */
    public function isRecommendation(): bool
    {
        return $this === self::RecommendedApproval || $this === self::RecommendedRejection;
    }
}
