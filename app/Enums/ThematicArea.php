<?php

namespace App\Enums;

/**
 * CHICD's five thematic areas, by the slug the website uses for each. Their
 * photographs take turns in the home page hero and illustrate them under Our
 * Work; an administrator can replace any of them.
 */
enum ThematicArea: string
{
    case HealthInnovation = 'health-innovation';
    case ResearchEvidence = 'research-evidence';
    case EducationSkills = 'education-skills';
    case SocialInclusion = 'social-inclusion';
    case AgricultureEnvironment = 'agriculture-environment';

    /**
     * The thematic area's title.
     */
    public function label(): string
    {
        return match ($this) {
            self::HealthInnovation => 'Health Innovation and Community Well-being',
            self::ResearchEvidence => 'Research, Evidence and Behavioural Change',
            self::EducationSkills => 'Education, Skills and Economic Empowerment',
            self::SocialInclusion => 'Social Inclusion and Community Development',
            self::AgricultureEnvironment => 'Sustainable Agriculture and Environment',
        };
    }
}
