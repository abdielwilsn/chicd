<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Organisation Details
    |--------------------------------------------------------------------------
    |
    | Public contact details shown across the website (header, footer and
    | contact page). Leave a value empty to hide it on the website.
    |
    */

    'name' => 'Centre for Health Innovation and Community Development',

    'short_name' => 'CHICD',

    'tagline' => 'Innovating for Health, Empowering for Life.',

    'contact' => [
        'email' => env('CHICD_CONTACT_EMAIL', 'support@chicd.org'),
        'phone' => env('CHICD_CONTACT_PHONE'),
        'address' => env('CHICD_CONTACT_ADDRESS', "3 Ernest Bassey Street, off Oron Road\nUyo, Akwa Ibom State\nNigeria"),
    ],

    /*
    | The office entrance's map pin, used by the Contact page map and its
    | "Get directions" button. Administrators set it under Contact details;
    | until a pin is set, the map searches for the address.
    */

    'map' => [
        'latitude' => env('CHICD_MAP_LATITUDE'),
        'longitude' => env('CHICD_MAP_LONGITUDE'),
    ],

    'social' => [
        'facebook' => env('CHICD_SOCIAL_FACEBOOK', 'https://www.facebook.com/profile.php?id=61563665696031'),
        'instagram' => env('CHICD_SOCIAL_INSTAGRAM', 'https://www.instagram.com/chicdorg'),
        'tiktok' => env('CHICD_SOCIAL_TIKTOK', 'https://www.tiktok.com/@chicdorg7'),
        'linkedin' => env('CHICD_SOCIAL_LINKEDIN', 'https://www.linkedin.com/company/centre-for-health-innovation-and-community-development-chicd/'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Notifications
    |--------------------------------------------------------------------------
    |
    | Website enquiries go to one of two inboxes, by type (see
    | EnquiryType::isForSupport): general enquiries, complaints and
    | confidential Safe Housing enquiries to support; partnership, volunteer,
    | research and donation enquiries to the administrators' inbox, which also
    | hears about each donation. An empty value falls back to the next one.
    |
    */

    'support_email' => env('CHICD_SUPPORT_EMAIL') ?: env('CHICD_CONTACT_EMAIL') ?: 'support@chicd.org',

    'admin_email' => env('CHICD_ADMIN_EMAIL') ?: env('CHICD_SUPPORT_EMAIL') ?: env('CHICD_CONTACT_EMAIL') ?: 'support@chicd.org',

    'donations_email' => env('CHICD_DONATIONS_EMAIL') ?: env('CHICD_ADMIN_EMAIL') ?: env('CHICD_SUPPORT_EMAIL') ?: env('CHICD_CONTACT_EMAIL') ?: 'support@chicd.org',

    /*
    |--------------------------------------------------------------------------
    | Donations
    |--------------------------------------------------------------------------
    |
    | Donations are taken through Paystack (see config/services.php). A donor
    | gives to CHICD generally or to one of these funds; published programmes
    | added by an admin are offered after them, keyed by their page slug.
    |
    | Amounts are whole naira.
    |
    */

    'donation_funds' => [
        'general' => 'Donate to CHICD (where it is needed most)',
        'surl' => 'Show Up Ready to Learn (SURL)',
        'safe-housing' => 'Safe Housing Programme',
    ],

    'donation_amounts' => [
        'suggested' => [5000, 10000, 25000, 50000],
        'minimum' => 100,
        'maximum' => 50000000,
    ],

    /*
    |--------------------------------------------------------------------------
    | Staff Portal
    |--------------------------------------------------------------------------
    |
    | Times are stored in UTC. The organisation timezone decides where a
    | working day and a month begin and end for attendance and timesheets.
    |
    | Field activities are recorded against one of these programmes. The list
    | will move to the database when programmes become admin-managed.
    |
    */

    'timezone' => env('CHICD_TIMEZONE', 'Africa/Lagos'),

    /*
    | The organisation's working days (ISO day numbers, 1 = Monday) and hours.
    | They apply to every staff member without their own hours (set on the
    | Staff accounts page). A working day with no office or field record, no
    | approved leave and no public holiday counts as an absence. Starting work
    | after the scheduled start plus the grace period counts as late.
    */

    'working_hours' => [
        'days' => [1, 2, 3, 4, 5],
        'start' => env('CHICD_WORKDAY_START', '08:00'),
        'end' => env('CHICD_WORKDAY_END', '17:00'),
        'grace_minutes' => (int) env('CHICD_LATENESS_GRACE_MINUTES', 15),
    ],

    'field_programmes' => [
        'Show Up Ready to Learn (SURL)',
        'Safe Housing Programme for Vulnerable Adults',
        'Organisational (not programme-specific)',
    ],

];
