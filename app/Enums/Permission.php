<?php

namespace App\Enums;

/**
 * What an administrator may do, ticked one by one by the Owner, a Chief
 * Admin or an administrator who manages permissions. The Owner and Chief
 * Admins have every permission.
 *
 * Apart from "All units", permissions that touch staff records apply only to
 * staff in the units the administrator belongs to or heads, and to the staff
 * who report to them.
 */
enum Permission: string
{
    case ViewStaff = 'staff.view';
    case ManageStaff = 'staff.manage';
    case AccessAllUnits = 'staff.all-units';
    case ViewSalaries = 'salaries.view';
    case ConfigureSalaries = 'salaries.configure';
    case ManagePayAdjustments = 'payroll.adjustments';
    case RunPayroll = 'payroll.run';
    case ReviewAttendance = 'attendance.review';
    case FinaliseTimesheets = 'timesheets.finalise';
    case ConfigureTimesheets = 'timesheets.configure';
    case ManageWorkingHours = 'working-hours.manage';
    case ManageWorkLocations = 'work-locations.manage';
    case ReviewRequests = 'requests.review';
    case RecommendLeave = 'requests.leave.recommend';
    case ApproveLeave = 'requests.leave.approve';
    case RecommendAbsence = 'requests.absence.recommend';
    case ApproveAbsence = 'requests.absence.approve';
    case RecommendPermission = 'requests.permission.recommend';
    case ApprovePermission = 'requests.permission.approve';
    case ManageDonations = 'donations.manage';
    case EditWebsite = 'website.edit';
    case PublishWebsite = 'website.publish';
    case ManageProgrammes = 'programmes.manage';
    case ManageStatistics = 'statistics.manage';
    case DownloadReports = 'reports.download';
    case ManagePermissions = 'permissions.manage';

    /**
     * Human-readable label shown next to the checkbox.
     */
    public function label(): string
    {
        return match ($this) {
            self::ViewStaff => 'View staff records',
            self::ManageStaff => 'Add and manage staff accounts',
            self::AccessAllUnits => 'All units (not only their own)',
            self::ViewSalaries => 'View salary and payroll information',
            self::ConfigureSalaries => 'Configure salaries',
            self::ManagePayAdjustments => 'Manage deductions and additional payments',
            self::RunPayroll => 'Run payroll (approve and mark as paid)',
            self::ReviewAttendance => 'Review attendance records and timesheets',
            self::FinaliseTimesheets => 'Finalise submitted timesheets',
            self::ConfigureTimesheets => 'Set timesheet deadlines and reminders',
            self::ManageWorkingHours => 'Manage working hours and public holidays',
            self::ManageWorkLocations => 'Manage approved work locations',
            self::ReviewRequests => 'Review all leave, absence and permission requests',
            self::RecommendLeave => 'Recommend leave applications',
            self::ApproveLeave => 'Approve or decline leave applications',
            self::RecommendAbsence => 'Recommend absence requests',
            self::ApproveAbsence => 'Approve or decline absence requests',
            self::RecommendPermission => 'Recommend permission requests',
            self::ApprovePermission => 'Approve or decline permission requests',
            self::ManageDonations => 'Manage donations',
            self::EditWebsite => 'Edit website content (drafts)',
            self::PublishWebsite => 'Publish website content',
            self::ManageProgrammes => 'Manage programmes',
            self::ManageStatistics => 'Manage organisational statistics',
            self::DownloadReports => 'Download reports',
            self::ManagePermissions => 'Manage administrative permissions',
        };
    }

    /**
     * The heading the permission is listed under.
     */
    public function group(): string
    {
        return match ($this) {
            self::ViewStaff, self::ManageStaff, self::AccessAllUnits => 'Staff records',
            self::ViewSalaries, self::ConfigureSalaries, self::ManagePayAdjustments, self::RunPayroll => 'Salaries and payroll (confidential)',
            self::ReviewAttendance, self::FinaliseTimesheets, self::ConfigureTimesheets,
            self::ManageWorkingHours, self::ManageWorkLocations => 'Attendance',
            self::ReviewRequests, self::RecommendLeave, self::ApproveLeave, self::RecommendAbsence,
            self::ApproveAbsence, self::RecommendPermission, self::ApprovePermission => 'Requests',
            self::ManageDonations, self::EditWebsite, self::PublishWebsite, self::ManageProgrammes,
            self::ManageStatistics => 'Website and donations',
            self::DownloadReports, self::ManagePermissions => 'Reports and administration',
        };
    }

    /**
     * Other permissions this one cannot work without, which are granted with
     * it. Configuring salaries, for example, means seeing them.
     *
     * @return list<self>
     */
    public function implies(): array
    {
        return match ($this) {
            self::ManageStaff, self::ManageWorkingHours, self::ManageWorkLocations => [self::ViewStaff],
            self::ConfigureSalaries, self::ManagePayAdjustments, self::RunPayroll => [self::ViewSalaries],
            self::FinaliseTimesheets => [self::ReviewAttendance],
            self::ApproveLeave => [self::RecommendLeave],
            self::ApproveAbsence => [self::RecommendAbsence],
            self::ApprovePermission => [self::RecommendPermission],
            self::PublishWebsite => [self::EditWebsite],
            default => [],
        };
    }

    /**
     * The permission to recommend requests of a category.
     */
    public static function recommendFor(RequestCategory $category): self
    {
        return match ($category) {
            RequestCategory::Leave => self::RecommendLeave,
            RequestCategory::Absence => self::RecommendAbsence,
            RequestCategory::Permission => self::RecommendPermission,
        };
    }

    /**
     * The permission to give the final decision on requests of a category.
     */
    public static function approveFor(RequestCategory $category): self
    {
        return match ($category) {
            RequestCategory::Leave => self::ApproveLeave,
            RequestCategory::Absence => self::ApproveAbsence,
            RequestCategory::Permission => self::ApprovePermission,
        };
    }

    /**
     * The given permissions with the ones they imply, in a stable order.
     *
     * @param  iterable<self>  $permissions
     * @return list<string>
     */
    public static function withImplied(iterable $permissions): array
    {
        $granted = [];

        foreach ($permissions as $permission) {
            $granted[$permission->value] = true;

            foreach ($permission->implies() as $implied) {
                $granted[$implied->value] = true;
            }
        }

        return array_values(array_filter(
            array_map(fn (self $permission): string => $permission->value, self::cases()),
            fn (string $value): bool => isset($granted[$value]),
        ));
    }

    /**
     * Every permission, grouped for the permissions form.
     *
     * @return list<array{group: string, permissions: list<array{value: string, label: string, implies: list<string>}>}>
     */
    public static function catalogue(): array
    {
        return collect(self::cases())
            ->groupBy(fn (self $permission): string => $permission->group())
            ->map(fn ($permissions, string $group): array => [
                'group' => $group,
                'permissions' => $permissions->map(fn (self $permission): array => [
                    'value' => $permission->value,
                    'label' => $permission->label(),
                    'implies' => array_map(fn (self $implied): string => $implied->value, $permission->implies()),
                ])->values()->all(),
            ])
            ->values()
            ->all();
    }
}
