import type { UserRoleValue } from './auth';

/**
 * An office session as sent by OfficeAttendanceResource. Times are already
 * formatted in the organisation timezone.
 */
export type OfficeAttendance = {
    id: number;
    date: string;
    office: string | null;
    clocked_in_time: string;
    clocked_in_within_geofence: boolean;
    clocked_out_time: string | null;
    clocked_out_within_geofence: boolean | null;
    minutes: number | null;
    /**
     * For a session outside an approved location: whether it is still open,
     * awaiting review, approved (counts) or declined (does not count).
     */
    location_review: 'open' | 'awaiting' | 'approved' | 'declined' | null;
    location_review_note: string | null;
};

/**
 * A field activity as sent by FieldActivityResource. Times are already
 * formatted in the organisation timezone.
 */
export type FieldActivity = {
    id: number;
    date: string;
    programme: string;
    activity: string;
    description: string | null;
    location: string;
    started_time: string;
    ended_time: string | null;
    minutes: number | null;
};

export type WorkMode = 'office' | 'field';

export type TimesheetTotals = {
    officeMinutes: number;
    fieldMinutes: number;
    officeDays: number;
    fieldDays: number;
    daysWorked: number;
    flaggedClockings: number;
    awaitingLocationReview: number;
    openRecords: number;
};

export type TimesheetStatusValue =
    | 'pending'
    | 'returned'
    | 'approved'
    | 'submitted'
    | 'finalised';

/**
 * Where a monthly timesheet is in review, as sent by TimesheetStatusResource.
 */
export type TimesheetReviewStatus = {
    status: TimesheetStatusValue;
    label: string;
    /** Approved or further on, so its records cannot change. */
    isLocked: boolean;
    returnNote: string | null;
    returnedBy: string | null;
    returnedAt: string | null;
    approvedBy: string | null;
    approvedAt: string | null;
    submittedBy: string | null;
    submittedAt: string | null;
    finalisedBy: string | null;
    finalisedAt: string | null;
};

export type CorrectionStatusValue = 'pending' | 'resolved' | 'declined';

export type CorrectableRecordType = 'office_attendance' | 'field_activity';

/**
 * A request to correct attendance, as sent by CorrectionRequestResource.
 */
export type CorrectionRequest = {
    id: number;
    work_date: string;
    work_date_label: string;
    record: string;
    record_type: CorrectableRecordType | null;
    record_id: number | null;
    details: string;
    status: CorrectionStatusValue;
    status_label: string;
    resolution_note: string | null;
    resolved_by: string | null;
    requested_at: string;
    staff_name: string | null;
    staff_id: number;
};

/**
 * The record a correction request is about, chosen in the staff portal.
 */
export type CorrectableRecord = {
    type: CorrectableRecordType;
    id: number;
    summary: string;
};

export type CapturedLocation = {
    latitude: number;
    longitude: number;
    accuracy_metres: number | null;
    distance_metres: number | null;
};

export type AdminOfficeAttendance = OfficeAttendance & {
    flagged: boolean;
    location_reviewed_by?: string | null;
    location_reviewed_on: string | null;
    clock_in_location: CapturedLocation;
    clock_out_location: CapturedLocation | null;
    edit: { clocked_in_at: string; clocked_out_at: string | null };
};

export type AdminFieldActivity = FieldActivity & {
    start_location: CapturedLocation;
    end_location: CapturedLocation | null;
    edit: {
        started_at: string;
        ended_at: string | null;
        programme: string;
        activity: string;
        location: string;
        description: string | null;
    };
};

/**
 * An audit trail entry, as sent by RecordChangeResource.
 */
export type RecordChange = {
    id: number;
    action: string;
    record: string;
    reason: string;
    changed_by: string;
    changed_at: string;
    changes: { field: string; from: string; to: string }[];
    correction_request_id: number | null;
};

/** A staff portal account as sent by AdminStaffMemberResource. */
export type AdminStaffMember = {
    id: number;
    name: string;
    email: string;
    staff_number: string | null;
    job_title: string | null;
    department_id: number | null;
    department: string | null;
    line_manager_id: number | null;
    line_manager: string | null;
    supervisor_id: number | null;
    supervisor: string | null;
    timesheet_reviewer_id: number | null;
    employment_type: string | null;
    employment_type_label: string | null;
    employment_started_on: string | null;
    staff_category: string | null;
    staff_category_label: string | null;
    role: UserRoleValue;
    role_label: string;
    permissions: string[];
    has_own_hours: boolean;
    weekly_schedule: WeeklySchedule;
    schedule_exceptions?: ScheduleException[];
    is_current_user: boolean;
    /** An Owner or Chief Admin account the signed-in administrator cannot change. */
    is_protected: boolean;
    has_two_factor: boolean;
    added_on: string | null;
    is_active: boolean;
    deactivated_on: string | null;
    deactivated_by?: string | null;
    /** Left out for administrators who may not see salaries. */
    monthly_salary?: number | null;
    /** How each deduction applies; left out for administrators who may not see salaries. */
    deductions?: StaffDeductionSetup[];
};

/** How one deduction applies to a staff member. */
export type StaffDeductionSetup = {
    deduction_type_id: number;
    method: 'not_applicable' | 'percentage' | 'fixed';
    /** The rate in percent or the amount in naira; null when not applicable. */
    value: string | null;
};

/** A kind of deduction from pay. */
export type DeductionType = {
    id: number;
    name: string;
    /** PAYE, pension, NHF and health insurance: set up for everyone, never removed. */
    is_statutory: boolean;
};

/** Working hours keyed by ISO day (1 = Monday); null for a day off. */
export type WeeklySchedule = Record<
    number,
    { start: string; end: string } | null
>;

/** A single day whose hours differ from the weekly hours. */
export type ScheduleException = {
    id: number;
    date: string;
    label: string;
    /** For example "14:00–22:00"; null for a day off. */
    hours: string | null;
    note: string | null;
};

/** A department or unit, as listed on the Staff accounts page. */
export type Department = {
    id: number;
    name: string;
    head_id: number | null;
    head_name: string | null;
    members_count: number;
    is_mine: boolean;
};

/** A colleague who can be chosen as a manager, supervisor or officer. */
export type Colleague = {
    id: number;
    name: string;
    detail: string;
};

/** The permission checkboxes, grouped (App\\Enums\\Permission::catalogue). */
export type PermissionGroup = {
    group: string;
    permissions: { value: string; label: string; implies: string[] }[];
};

/** Lateness, absence and leave for a month, from SummariseAttendance. */
export type AttendanceSummary = {
    workingDays: number;
    lateDays: {
        date: string;
        label: string;
        startedAt: string;
        scheduledStart: string;
    }[];
    absentDays: { date: string; label: string }[];
    leaveDays: { date: string; label: string; type: string }[];
    holidays: { date: string; label: string; name: string }[];
};

export type AttendanceCounts = {
    workingDays: number;
    lateDays: number;
    absentDays: number;
    leaveDays: number;
};

export type LeaveStatusValue =
    | 'pending'
    | 'approved'
    | 'declined'
    | 'cancelled';

export type RequestCategoryValue = 'leave' | 'absence' | 'permission';

/** A leave, absence or permission request, as sent by LeaveRequestResource. */
export type LeaveRequest = {
    id: number;
    reference: string;
    category: RequestCategoryValue;
    category_label: string;
    type: string | null;
    custom_type: string | null;
    type_label: string;
    starts_on: string;
    ends_on: string;
    starts_at_time: string | null;
    ends_at_time: string | null;
    dates: string;
    calendar_days: number;
    reason: string | null;
    status: LeaveStatusValue;
    status_label: string;
    decision_note: string | null;
    decided_by: string | null;
    decided_at: string | null;
    current_officer: string | null;
    requested_at: string | null;
    staff_name: string | null;
    staff_number: string | null;
    staff_job_title: string | null;
    staff_department: string | null;
    staff_id: number;
    /** On the staff member's own list: comments waiting for their reply. */
    awaiting_my_response?: number;
};

/** A reply in a request's history. */
export type TimelineReply = {
    id: number;
    author: string;
    at: string;
    body: string | null;
};

/** One entry in a request's history, as BuildRequestTimeline sends it. */
export type TimelineEntry = {
    id: number;
    action: string;
    label: string;
    author: string;
    at: string;
    forwardedTo: string | null;
    body: string | null;
    /** A note exists but the viewer may not read it. */
    isRestricted: boolean;
    /** Who can see it, for officers. */
    visibility: string | null;
    recipients: string[];
    allowsReplies: boolean;
    responseRequired: boolean;
    respondedAt: string | null;
    awaitingMyResponse: boolean;
    canReply: boolean;
    replies: TimelineReply[];
};

/** A comment visibility option (App\\Enums\\CommentVisibility). */
export type VisibilityOption = {
    value: string;
    label: string;
    description: string;
    isAddressed: boolean;
};

/** A notification in the staff portal. */
export type PortalNotification = {
    id: string;
    message: string;
    url: string | null;
    kind: string | null;
    at: string | null;
    is_read: boolean;
};

export type PayrollStatusValue = 'pending' | 'approved' | 'paid';

/** One staff member's pay for a month, as sent by PayrollController. */
export type PayrollRow = {
    id: number;
    name: string;
    email: string;
    timesheetStatus: TimesheetStatusValue;
    timesheetLabel: string;
    attendance: AttendanceCounts;
    monthlySalary: string | null;
    adjustment: number | null;
    adjustmentLabel: string | null;
    adjustmentNote: string | null;
    /** The salary with the attendance adjustment, before deductions. */
    grossPay: string | null;
    deductions: { name: string; basis: string | null; amount: string }[];
    totalDeductions: string | null;
    netPay: string | null;
    status: PayrollStatusValue;
    statusLabel: string;
    approvedBy: string | null;
    approvedOn: string | null;
    paidBy: string | null;
    paidOn: string | null;
    approvalBlockers: string[];
};

/** An approved work location with its geofence. */
export type WorkLocation = {
    id: number;
    name: string;
    address: string | null;
    latitude: number;
    longitude: number;
    geofence_radius_metres: number;
    is_for_everyone: boolean;
    staff: { id: number; name: string }[];
    attendances_count: number;
};

/** A public holiday, which is not a working day for anyone. */
export type PublicHoliday = {
    id: number;
    date: string;
    label: string;
    name: string;
};

/**
 * One month's payslip, as sent by BuildPayslip.
 */
export type Payslip = {
    month: string;
    monthLabel: string;
    reference: string;
    status: 'approved' | 'paid';
    statusLabel: string;
    approvedOn: string | null;
    paidOn: string | null;
    organisation: { name: string; address: string | null };
    employee: {
        name: string;
        email: string;
        staffNumber: string | null;
        jobTitle: string | null;
        department: string | null;
        employmentType: string | null;
        staffCategory: string | null;
    };
    salary: string;
    adjustment: {
        label: string;
        amount: string;
        isDeduction: boolean;
        note: string | null;
    } | null;
    /** The salary with the attendance adjustment, before deductions. */
    grossPay: string;
    /** Each deduction that applies, on its own line. */
    deductions: { name: string; basis: string | null; amount: string }[];
    totalDeductions: string;
    netPay: string;
    attendance: {
        workingDays: number;
        daysWorked: number;
        lateDays: number;
        absentDays: number;
        leaveDays: number;
        holidays: number;
    };
};

/**
 * A month in the staff member's list of payslips.
 */
export type PayslipSummary = {
    month: string;
    monthLabel: string;
    status: 'approved' | 'paid';
    statusLabel: string;
    netPay: string;
    paidOn: string | null;
};
