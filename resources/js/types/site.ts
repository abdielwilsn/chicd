export type SiteProps = {
    name: string;
    shortName: string;
    tagline: string;
    contact: {
        email: string | null;
        phone: string | null;
        address: string | null;
    };
    social: Partial<
        Record<'facebook' | 'instagram' | 'tiktok' | 'linkedin', string>
    >;
    /** The office entrance's map pin, or null to search for the address. */
    mapPin: { latitude: number; longitude: number } | null;
    /** Replacement photographs for thematic areas, keyed by area slug. */
    thematicImages: Partial<Record<string, { src: string; alt: string }>>;
    /** Whether the Leadership & Team page is shown to visitors. */
    showTeamPage: boolean;
    /** Published added programmes, as links for the Our Work menu. */
    programmes: ProgrammeNavLink[];
    /** The flagship programmes' names and summaries, in order. */
    flagshipProgrammes: FlagshipProgrammeText[];
    /** Changes to the menus, or null while they are the original ones. */
    menus: SavedMenus | null;
};

export type FlagshipProgrammeText = {
    name: string;
    tagline: string;
    summary: string[];
};

/**
 * A menu link as an administrator saved it. One with a key is built in and
 * keeps its address; one without was added and has its own.
 */
export type SavedMenuLink = {
    key?: string | null;
    title: string;
    description?: string | null;
    href?: string | null;
    hidden: boolean;
    children?: SavedMenuLink[] | null;
};

export type SavedMenus = {
    main: SavedMenuLink[];
    quick: SavedMenuLink[];
    policies: SavedMenuLink[];
};

/** An entry of a list on a designed page. Which fields it has depends on the list. */
export type PageTextItem = {
    title: string;
    description: string;
    heading: string;
    period: string;
    paragraphs: string[];
};

/** A designed page whose wording administrators can change. */
export type EditablePage = {
    key: string;
    label: string;
    note: string | null;
    url: string;
    isChanged: boolean;
};

export type PageTextFieldType =
    | 'text'
    | 'long'
    | 'paragraphs'
    | 'lines'
    | 'items';

export type PageTextField = {
    name: string;
    label: string;
    type: PageTextFieldType;
    hint?: string;
    max?: number;
    fixed?: boolean;
    /** What one entry is called, such as "milestone". */
    item?: string;
    fields?: Record<string, { label: string; type: PageTextFieldType }>;
};

export type PageTextSection = { title: string; fields: PageTextField[] };

/** The standard working hours from a day onwards. */
export type OrganisationHours = {
    days: number[];
    start: string;
    end: string;
    grace_minutes: number;
};

export type OrganisationHoursSettings = {
    current: OrganisationHours;
    changes: (OrganisationHours & {
        from: string;
        label: string;
        canRemove: boolean;
    })[];
    earliest: string;
    today: string;
};

export type ProgrammeNavLink = {
    title: string;
    href: string;
    description: string | null;
    image: { src: string; alt: string };
};

export type Publication = {
    id: number;
    title: string;
    category: string;
    category_label: string;
    year: number;
    summary: string | null;
    file_url: string;
    file_size: string | null;
    cover_image_url: string | null;
};

export type PublicationGroup = {
    category: string;
    label: string;
    items: Publication[];
};

/**
 * A publication as sent by AdminPublicationResource.
 */
export type AdminPublication = Publication & {
    is_published: boolean;
    is_featured: boolean;
    published_on: string | null;
    updated_on: string | null;
};

export type Option = {
    value: string;
    label: string;
};

/**
 * A programme added by an admin, as sent by ProgrammeResource. Summary and
 * body are already split into paragraphs.
 */
export type AddedProgramme = {
    id: number;
    name: string;
    slug: string;
    tagline: string | null;
    summary: string[];
    body: string[];
    image: { src: string; alt: string };
    url: string;
};

export type AdminProgramme = AddedProgramme & {
    summary_text: string;
    body_text: string | null;
    image_alt: string | null;
    sort_order: number;
    is_published: boolean;
    published_on: string | null;
    photo_count: number | null;
    /** The "Show under" value for its photographs. */
    under: string;
};

export type TeamMember = {
    id: number;
    name: string;
    position: string;
    section: string;
    bio: string | null;
    photo_url: string | null;
    initials: string;
};

export type TeamSectionGroup = {
    section: string;
    label: string;
    members: TeamMember[];
};

/** An organisation shown under "Our Partners". */
export type Partner = {
    id: number;
    name: string;
    logo_url: string | null;
    website_url: string | null;
};

export type AdminPartner = Partner & {
    sort_order: number;
    is_published: boolean;
};

export type AdminTeamMember = TeamMember & {
    section_label: string;
    sort_order: number;
    is_published: boolean;
};

export type Opportunity = {
    id: number;
    title: string;
    slug: string;
    type: string;
    type_label: string;
    location: string | null;
    summary: string;
    body: string[];
    closes_on: string | null;
    is_closed: boolean;
    application_url: string | null;
    /** Where the application link leads, e.g. "Google Forms". */
    application_platform: string | null;
    attachment_url: string | null;
    attachment_size: string | null;
    url: string;
};

export type AdminOpportunity = Opportunity & {
    body_text: string | null;
    closes_on_date: string | null;
    is_published: boolean;
    published_on: string | null;
};

/**
 * A story, news article, event or announcement, as sent by PostResource.
 * Dates are already formatted in the organisation timezone.
 */
export type Post = {
    id: number;
    title: string;
    slug: string;
    type: string;
    type_label: string;
    excerpt: string;
    body: string[];
    cover_image: { src: string; alt: string } | null;
    event_starts: string | null;
    event_day: string | null;
    event_month: string | null;
    event_location: string | null;
    published_on: string | null;
    url: string;
};

export type AdminPost = Post & {
    excerpt_text: string | null;
    body_text: string;
    cover_image_alt: string | null;
    event_starts_at: string | null;
    is_published: boolean;
};

export type MediaItem = {
    id: number;
    type: 'photo' | 'video';
    caption: string | null;
    alt: string;
    url: string;
    poster_url: string | null;
    /** The programme it is shown under, if that programme is public. */
    shown_under: string | null;
    shown_under_label: string | null;
};

export type AdminMediaItem = MediaItem & {
    type_label: string;
    alt_text: string | null;
    file_size: string | null;
    /** The "Show under" value: '' for the Media Gallery only. */
    show_under: string;
    show_under_name: string | null;
    show_in_gallery: boolean;
    is_cover: boolean;
    show_in_hero: boolean;
    sort_order: number;
    is_published: boolean;
};

/** Main photographs chosen for the flagship programme pages, by programme. */
export type FlagshipCovers = Partial<
    Record<'surl' | 'safe-housing', { src: string; alt: string }>
>;

export type Pagination = {
    currentPage: number;
    lastPage: number;
    previousUrl: string | null;
    nextUrl: string | null;
};

export type DonationFrequencyValue = 'one_time' | 'monthly' | 'annually';

export type DonationStatusValue =
    | 'pending'
    | 'successful'
    | 'failed'
    | 'abandoned';

/** A donation as sent by AdminDonationResource. Amounts are formatted. */
export type AdminDonation = {
    id: number;
    reference: string;
    donor_name: string;
    donor_email: string;
    donor_phone: string | null;
    fund: string;
    frequency: string;
    is_recurring: boolean;
    is_renewal: boolean;
    amount: string;
    fees: string | null;
    channel: string | null;
    status: DonationStatusValue;
    status_label: string;
    paid_on: string | null;
    started_on: string | null;
};

/** A figure in the home page's "at a glance" strip. */
export type OrganisationStatistic = {
    id: number;
    value: string;
    unit: string | null;
    label: string;
};

/** A figure as the admin page shows it, with how it is set. */
export type AdminOrganisationStatistic = OrganisationStatistic & {
    /** The figure entered, for figures not counted automatically. */
    entered_value: string | null;
    source: string | null;
    source_label: string | null;
    sort_order: number;
    is_visible: boolean;
};

/** Website records a figure can be counted from, with the current count. */
export type StatisticSourceOption = {
    value: string;
    label: string;
    count: number;
};
