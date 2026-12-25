<?php

use App\Http\Controllers\Admin\AttendanceOverviewController;
use App\Http\Controllers\Admin\AttendanceRecordController;
use App\Http\Controllers\Admin\AttendanceReportController;
use App\Http\Controllers\Admin\ContentPublicationController;
use App\Http\Controllers\Admin\CorrectionRequestController as AdminCorrectionRequestController;
use App\Http\Controllers\Admin\DeductionTypeController;
use App\Http\Controllers\Admin\DepartmentController;
use App\Http\Controllers\Admin\DonationController as AdminDonationController;
use App\Http\Controllers\Admin\DonationSettingsController;
use App\Http\Controllers\Admin\HomepagePhotoController;
use App\Http\Controllers\Admin\MediaItemController as AdminMediaItemController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\NewsletterController;
use App\Http\Controllers\Admin\NewsletterSubscriberController;
use App\Http\Controllers\Admin\OpportunityController as AdminOpportunityController;
use App\Http\Controllers\Admin\OrganisationHoursController;
use App\Http\Controllers\Admin\OrganisationStatisticController;
use App\Http\Controllers\Admin\PageTextController;
use App\Http\Controllers\Admin\PartnerController as AdminPartnerController;
use App\Http\Controllers\Admin\PayrollController;
use App\Http\Controllers\Admin\PostController as AdminPostController;
use App\Http\Controllers\Admin\ProgrammeController as AdminProgrammeController;
use App\Http\Controllers\Admin\PublicationController as AdminPublicationController;
use App\Http\Controllers\Admin\PublicHolidayController;
use App\Http\Controllers\Admin\RequestReportController;
use App\Http\Controllers\Admin\StaffAccessController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Admin\TeamMemberController as AdminTeamMemberController;
use App\Http\Controllers\Admin\TimesheetController;
use App\Http\Controllers\Admin\TimesheetSettingsController;
use App\Http\Controllers\Admin\WebsiteSettingsController;
use App\Http\Controllers\Admin\WorkLocationController;
use App\Http\Controllers\Admin\WorkScheduleController;
use App\Http\Controllers\AttendanceHistoryController;
use App\Http\Controllers\CorrectionRequestController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DonationController;
use App\Http\Controllers\EnquiryController;
use App\Http\Controllers\FieldActivityController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LeadershipController;
use App\Http\Controllers\LeaveRequestController;
use App\Http\Controllers\LocationReviewController;
use App\Http\Controllers\NewsletterSubscriptionController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OfficeAttendanceController;
use App\Http\Controllers\OpportunityController;
use App\Http\Controllers\PartnershipsController;
use App\Http\Controllers\PayslipController;
use App\Http\Controllers\PaystackWebhookController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\ProgrammeController;
use App\Http\Controllers\PublicationController;
use App\Http\Controllers\RequestCommentController;
use App\Http\Controllers\RequestReviewController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\TimesheetDownloadController;
use App\Http\Controllers\TimesheetReviewController;
use App\Support\PageText;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Website
|--------------------------------------------------------------------------
*/

Route::get('/', HomeController::class)->name('home');

Route::prefix('about')->name('about.')->group(function () {
    Route::inertia('/', 'site/about/Index')->name('index');
    Route::inertia('our-story', 'site/about/Story')->name('story');
    Route::inertia('vision-mission-values', 'site/about/Values')->name('values');
    Route::get('leadership-and-team', LeadershipController::class)->name('leadership');
});

Route::prefix('our-work')->name('work.')->group(function () {
    Route::get('/', [ProgrammeController::class, 'index'])->name('index');
    Route::get('show-up-ready-to-learn', [ProgrammeController::class, 'surl'])->name('surl');
    Route::get('safe-housing', [ProgrammeController::class, 'safeHousing'])->name('safe-housing');
    Route::get('programmes/{programme:slug}', [ProgrammeController::class, 'show'])->name('programme');
});

Route::prefix('resources')->name('resources.')->group(function () {
    Route::get('research-and-insights', [PublicationController::class, 'research'])->name('research');
    Route::get('publications-and-reports', [PublicationController::class, 'index'])->name('publications');
    Route::get('news-and-stories', [PostController::class, 'index'])->name('news');
    Route::get('news-and-stories/{post:slug}', [PostController::class, 'show'])->name('post');
    Route::get('media-gallery', GalleryController::class)->name('gallery');
});

Route::prefix('get-involved')->name('get-involved.')->group(function () {
    Route::inertia('/', 'site/involved/Index')->name('index');
    Route::get('partnerships', PartnershipsController::class)->name('partnerships');
    Route::get('volunteer', [OpportunityController::class, 'volunteer'])->name('volunteer');
    Route::get('opportunities', [OpportunityController::class, 'index'])->name('opportunities');
    Route::get('opportunities/{opportunity:slug}', [OpportunityController::class, 'show'])->name('opportunity');
    Route::inertia('support-our-programmes', 'site/involved/Support')->name('support');
});

Route::inertia('contact', 'site/Contact')->name('contact');
Route::get('donate', [DonationController::class, 'create'])->name('donate');
Route::get('donate/thank-you', [DonationController::class, 'callback'])->name('donations.callback');

Route::prefix('policies')->name('policies.')->group(function () {
    Route::get('/', [PublicationController::class, 'accountability'])->name('index');
    Route::inertia('privacy', 'site/policies/Policy', ['policy' => 'privacy'])->name('privacy');
    Route::inertia('safeguarding', 'site/policies/Policy', ['policy' => 'safeguarding'])->name('safeguarding');
    Route::inertia('terms-of-use', 'site/policies/Policy', ['policy' => 'terms'])->name('terms');
    Route::inertia('complaints-and-feedback', 'site/policies/Feedback')->name('feedback');
});

Route::middleware('throttle:6,1')->group(function () {
    Route::post('enquiries', [EnquiryController::class, 'store'])->name('enquiries.store');
    Route::post('newsletter', [NewsletterSubscriptionController::class, 'store'])->name('newsletter.store');
    Route::post('donations', [DonationController::class, 'store'])->name('donations.store');
});

// Each subscriber's own signed link. Mail apps post to it directly, so it is also excluded from CSRF protection.
Route::middleware(['signed:relative', 'throttle:30,1'])->group(function () {
    Route::get('newsletter/unsubscribe/{subscriber}', [NewsletterSubscriptionController::class, 'confirmUnsubscribe'])->name('newsletter.unsubscribe');
    Route::post('newsletter/unsubscribe/{subscriber}', [NewsletterSubscriptionController::class, 'unsubscribe']);
});

Route::get('sitemap.xml', SitemapController::class)->name('sitemap');

// Paystack payment events. Excluded from CSRF protection in bootstrap/app.php; the controller checks Paystack's signature instead.
Route::post('webhooks/paystack', PaystackWebhookController::class)->name('webhooks.paystack');

/*
|--------------------------------------------------------------------------
| Staff Portal
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('my-attendance', [AttendanceHistoryController::class, 'index'])->name('attendance.index');

    Route::get('location-reviews', [LocationReviewController::class, 'index'])->name('location-reviews.index');
    Route::patch('location-reviews/{officeAttendance}', [LocationReviewController::class, 'update'])
        ->middleware('throttle:60,1')
        ->name('location-reviews.update');

    Route::post('office-attendances', [OfficeAttendanceController::class, 'store'])->name('office-attendances.store');
    Route::patch('office-attendances/{officeAttendance}', [OfficeAttendanceController::class, 'update'])
        ->can('update', 'officeAttendance')
        ->name('office-attendances.update');

    Route::post('field-activities', [FieldActivityController::class, 'store'])->name('field-activities.store');
    Route::patch('field-activities/{fieldActivity}', [FieldActivityController::class, 'update'])
        ->can('update', 'fieldActivity')
        ->name('field-activities.update');

    Route::post('my-attendance/corrections', [CorrectionRequestController::class, 'store'])
        ->middleware('throttle:20,1')
        ->name('attendance.corrections.store');
    Route::get('my-leave', [LeaveRequestController::class, 'index'])->name('leave.index');
    Route::post('my-leave', [LeaveRequestController::class, 'store'])->middleware('throttle:20,1')->name('leave.store');
    Route::get('my-leave/history.{format}', [LeaveRequestController::class, 'history'])->where('format', 'pdf|csv')->name('leave.history');
    Route::get('my-leave/{leaveRequest}', [LeaveRequestController::class, 'show'])->can('viewOwn', 'leaveRequest')->name('leave.show');
    Route::delete('my-leave/{leaveRequest}', [LeaveRequestController::class, 'cancel'])
        ->can('cancel', 'leaveRequest')
        ->name('leave.cancel');
    Route::get('requests/{leaveRequest}/decision.pdf', [LeaveRequestController::class, 'decision'])->can('view', 'leaveRequest')->name('leave.decision');
    Route::post('requests/{leaveRequest}/comments/{requestEvent}/replies', [RequestCommentController::class, 'reply'])
        ->can('view', 'leaveRequest')
        ->middleware('throttle:30,1')
        ->name('requests.replies.store');

    Route::get('reviews', [RequestReviewController::class, 'index'])->name('reviews.index');
    Route::get('reviews/{leaveRequest}', [RequestReviewController::class, 'show'])->can('review', 'leaveRequest')->name('reviews.show');
    Route::post('reviews/{leaveRequest}/recommendation', [RequestReviewController::class, 'recommend'])->can('recommend', 'leaveRequest')->name('reviews.recommend');
    Route::post('reviews/{leaveRequest}/decision', [RequestReviewController::class, 'decide'])->can('decide', 'leaveRequest')->name('reviews.decide');
    Route::post('reviews/{leaveRequest}/comments', [RequestCommentController::class, 'store'])
        ->can('comment', 'leaveRequest')
        ->middleware('throttle:30,1')
        ->name('reviews.comments.store');

    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('notifications/{notification}', [NotificationController::class, 'show'])->name('notifications.show');
    Route::post('notifications/read', [NotificationController::class, 'markAllRead'])->name('notifications.read');

    Route::get('my-attendance/{month}/timesheet.{format}', TimesheetDownloadController::class)
        ->where(['month' => '\d{4}-\d{2}', 'format' => 'pdf|csv'])
        ->name('attendance.timesheet.download');
    Route::post('my-attendance/{month}/resubmission', [AttendanceHistoryController::class, 'resubmit'])
        ->where('month', '\d{4}-\d{2}')
        ->name('attendance.timesheet.resubmit');

    Route::get('my-payslips', [PayslipController::class, 'index'])->name('payslips.index');
    Route::get('my-payslips/{month}', [PayslipController::class, 'show'])->where('month', '\d{4}-\d{2}')->name('payslips.show');
    Route::get('my-payslips/{month}/payslip.pdf', [PayslipController::class, 'download'])->where('month', '\d{4}-\d{2}')->name('payslips.download');

    Route::get('timesheet-reviews', [TimesheetReviewController::class, 'index'])->name('timesheet-reviews.index');
    Route::post('timesheet-reviews/{month}/submission', [TimesheetReviewController::class, 'submitAll'])
        ->where('month', '\d{4}-\d{2}')
        ->name('timesheet-reviews.submit-all');
    Route::prefix('timesheet-reviews/{user}/{month}')->where(['month' => '\d{4}-\d{2}'])->middleware('can:review-timesheets-of,user')->name('timesheet-reviews.')->group(function () {
        Route::get('/', [TimesheetReviewController::class, 'show'])->name('show');
        Route::post('return', [TimesheetReviewController::class, 'returnForCorrection'])->name('return');
        Route::post('approval', [TimesheetReviewController::class, 'approve'])->name('approve');
        Route::post('submission', [TimesheetReviewController::class, 'submit'])->name('submit');
        Route::get('timesheet.{format}', [TimesheetReviewController::class, 'download'])->where('format', 'pdf|csv')->name('download');
    });
});

/*
|--------------------------------------------------------------------------
| Staff Portal: Admin
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'verified', 'can:access-admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::middleware('can:attendance.review')->group(function () {
        Route::get('attendance', [AttendanceOverviewController::class, 'index'])->name('attendance.index');

        Route::prefix('staff/{user}/timesheets/{month}')->where(['month' => '\d{4}-\d{2}'])->middleware('can:access-staff-member,user')->name('timesheets.')->group(function () {
            Route::get('/', [TimesheetController::class, 'show'])->name('show');
            Route::middleware('can:review-timesheets-of,user')->group(function () {
                Route::post('return', [TimesheetController::class, 'returnForCorrection'])->name('return');
                Route::post('approval', [TimesheetController::class, 'approve'])->name('approve');
                Route::post('submission', [TimesheetController::class, 'submit'])->name('submit');
            });
            Route::post('finalisation', [TimesheetController::class, 'finalise'])->middleware('can:timesheets.finalise')->name('finalise');
            Route::delete('approval', [TimesheetController::class, 'reopen'])->name('reopen');
        });

        Route::post('timesheets/{month}/finalisation', [TimesheetController::class, 'finaliseAll'])
            ->where('month', '\d{4}-\d{2}')
            ->middleware('can:timesheets.finalise')
            ->name('timesheets.finalise-all');

        Route::patch('office-attendances/{officeAttendance}', [AttendanceRecordController::class, 'updateOfficeAttendance'])->name('office-attendances.update');
        Route::patch('field-activities/{fieldActivity}', [AttendanceRecordController::class, 'updateFieldActivity'])->name('field-activities.update');

        Route::get('corrections', [AdminCorrectionRequestController::class, 'index'])->name('corrections.index');

        Route::get('attendance-reports', [AttendanceReportController::class, 'index'])->name('attendance-reports.index');
        Route::patch('corrections/{correctionRequest}', [AdminCorrectionRequestController::class, 'update'])->name('corrections.update');
    });

    Route::middleware(['can:attendance.review', 'can:reports.download'])->group(function () {
        Route::get('attendance-reports/{user}/report.{format}', [AttendanceReportController::class, 'download'])
            ->where('format', 'pdf|csv')
            ->middleware('can:access-staff-member,user')
            ->name('attendance-reports.download');
        Route::get('timesheets/{month}/consolidated.{format}', [TimesheetController::class, 'consolidated'])
            ->where(['month' => '\d{4}-\d{2}', 'format' => 'pdf|csv'])
            ->name('timesheets.consolidated');
        Route::get('staff/{user}/timesheets/{month}/timesheet.{format}', [TimesheetController::class, 'download'])
            ->where(['month' => '\d{4}-\d{2}', 'format' => 'pdf|csv'])
            ->middleware('can:access-staff-member,user')
            ->name('timesheets.download');
    });

    Route::get('requests/export.{format}', [RequestReportController::class, 'export'])
        ->where('format', 'pdf|csv')
        ->middleware('can:reports.download')
        ->name('requests.export');

    Route::middleware('can:working-hours.manage')->group(function () {
        Route::post('public-holidays', [PublicHolidayController::class, 'store'])->name('holidays.store');
        Route::delete('public-holidays/{publicHoliday}', [PublicHolidayController::class, 'destroy'])->name('holidays.destroy');
        Route::post('organisation-hours', [OrganisationHoursController::class, 'store'])->name('organisation-hours.store');
        Route::delete('organisation-hours/{from}', [OrganisationHoursController::class, 'destroy'])->where('from', '\d{4}-\d{2}-\d{2}')->name('organisation-hours.destroy');
        Route::put('field-programmes', [OrganisationHoursController::class, 'updateFieldProgrammes'])->name('field-programmes.update');
    });

    Route::middleware('can:timesheets.configure')->group(function () {
        Route::get('timesheet-settings', [TimesheetSettingsController::class, 'edit'])->name('timesheet-settings.edit');
        Route::put('timesheet-settings', [TimesheetSettingsController::class, 'update'])->name('timesheet-settings.update');
    });

    Route::get('attendance-settings', [WorkLocationController::class, 'index'])->name('attendance-settings.index');
    Route::middleware('can:work-locations.manage')->group(function () {
        Route::post('work-locations', [WorkLocationController::class, 'store'])->name('work-locations.store');
        Route::put('work-locations/{office}', [WorkLocationController::class, 'update'])->name('work-locations.update');
        Route::delete('work-locations/{office}', [WorkLocationController::class, 'destroy'])->name('work-locations.destroy');
    });

    Route::get('payroll', [PayrollController::class, 'index'])->middleware('can:salaries.view')->name('payroll.index');
    Route::middleware('can:salaries.configure')->group(function () {
        Route::post('deduction-types', [DeductionTypeController::class, 'store'])->name('deduction-types.store');
        Route::patch('deduction-types/{deductionType}', [DeductionTypeController::class, 'update'])->name('deduction-types.update');
        Route::delete('deduction-types/{deductionType}', [DeductionTypeController::class, 'destroy'])->name('deduction-types.destroy');
    });
    Route::prefix('staff/{user}/payroll/{month}')->where(['month' => '\d{4}-\d{2}'])->middleware('can:access-staff-member,user')->name('payroll.')->group(function () {
        Route::patch('/', [PayrollController::class, 'update'])->middleware('can:payroll.adjustments')->name('update');
        Route::get('payslip.pdf', [PayrollController::class, 'payslip'])->middleware('can:salaries.view')->name('payslip');
        Route::middleware('can:payroll.run')->group(function () {
            Route::post('approval', [PayrollController::class, 'approve'])->name('approve');
            Route::delete('approval', [PayrollController::class, 'reopen'])->name('reopen');
            Route::post('payment', [PayrollController::class, 'markPaid'])->name('pay');
        });
    });

    Route::get('staff', [StaffController::class, 'index'])->middleware('can:staff.view')->name('staff.index');
    Route::post('staff', [StaffController::class, 'store'])->middleware(['can:staff.manage', 'throttle:20,1'])->name('staff.store');
    Route::middleware('can:access-staff-member,user')->group(function () {
        Route::middleware('can:staff.manage')->group(function () {
            // The Owner's account can only be changed by an Owner, and a Chief Admin's only by a Chief Admin or the Owner.
            Route::middleware('can:manage-account-of,user')->group(function () {
                Route::patch('staff/{user}', [StaffController::class, 'update'])->name('staff.update');
                Route::post('staff/{user}/password-link', [StaffController::class, 'sendPasswordLink'])
                    ->middleware('throttle:10,1')
                    ->name('staff.password-link');
                Route::delete('staff/{user}/deactivation', [StaffController::class, 'reactivate'])->name('staff.reactivate');
                Route::delete('staff/{user}', [StaffController::class, 'destroy'])->middleware('throttle:10,1')->name('staff.destroy');
            });
            Route::post('staff/{user}/deactivation', [StaffController::class, 'deactivate'])->name('staff.deactivate');
        });
        Route::put('staff/{user}/salary', [StaffController::class, 'updateSalary'])->middleware('can:salaries.configure')->name('staff.salary');
        Route::put('staff/{user}/access', [StaffAccessController::class, 'update'])->middleware('can:permissions.manage')->name('staff.access');
        Route::middleware('can:working-hours.manage')->scopeBindings()->group(function () {
            Route::put('staff/{user}/working-hours', [WorkScheduleController::class, 'update'])->name('staff.working-hours');
            Route::post('staff/{user}/schedule-exceptions', [WorkScheduleController::class, 'storeException'])->name('staff.schedule-exceptions.store');
            Route::delete('staff/{user}/schedule-exceptions/{workScheduleException}', [WorkScheduleController::class, 'destroyException'])->name('staff.schedule-exceptions.destroy');
        });
    });

    Route::middleware(['can:staff.manage', 'can:staff.all-units'])->group(function () {
        Route::post('departments', [DepartmentController::class, 'store'])->name('departments.store');
        Route::patch('departments/{department}', [DepartmentController::class, 'update'])->name('departments.update');
        Route::delete('departments/{department}', [DepartmentController::class, 'destroy'])->name('departments.destroy');
    });

    Route::put('published/{contentType}/{id}', [ContentPublicationController::class, 'update'])
        ->middleware('can:website.publish')
        ->whereIn('contentType', array_keys(ContentPublicationController::ContentTypes))
        ->whereNumber('id')
        ->name('content.publication');

    Route::middleware('can:website.publish')->group(function () {
        Route::put('team/page-visibility', [AdminTeamMemberController::class, 'updatePageVisibility'])->name('team.page-visibility');
        Route::get('website-settings', [WebsiteSettingsController::class, 'edit'])->name('website-settings.edit');
        Route::put('website-settings', [WebsiteSettingsController::class, 'update'])->name('website-settings.update');
        Route::get('page-text', [PageTextController::class, 'index'])->name('page-text.index');
        Route::prefix('page-text/{page}')->whereIn('page', array_keys(PageText::pages()))->name('page-text.')->group(function () {
            Route::get('/', [PageTextController::class, 'edit'])->name('edit');
            Route::put('/', [PageTextController::class, 'update'])->name('update');
            Route::delete('/', [PageTextController::class, 'destroy'])->name('destroy');
        });
        Route::resource('newsletters', NewsletterController::class)->except('show');
        Route::post('newsletters/{newsletter}/test', [NewsletterController::class, 'test'])->middleware('throttle:10,1')->name('newsletters.test');
        Route::post('newsletters/{newsletter}/send', [NewsletterController::class, 'send'])->name('newsletters.send');
        Route::post('newsletters/{newsletter}/retry', [NewsletterController::class, 'retry'])->name('newsletters.retry');
        Route::get('newsletter-subscribers.csv', [NewsletterSubscriberController::class, 'export'])->name('newsletter-subscribers.export');
        Route::delete('newsletter-subscribers/{subscriber}', [NewsletterSubscriberController::class, 'destroy'])->name('newsletter-subscribers.destroy');
        Route::get('menus', [MenuController::class, 'edit'])->name('menus.edit');
        Route::put('menus', [MenuController::class, 'update'])->name('menus.update');
        Route::delete('menus', [MenuController::class, 'destroy'])->name('menus.destroy');
        Route::get('homepage-photos', [HomepagePhotoController::class, 'edit'])->name('homepage-photos.edit');
        Route::post('homepage-photos/{area}', [HomepagePhotoController::class, 'update'])->name('homepage-photos.update');
        Route::delete('homepage-photos/{area}', [HomepagePhotoController::class, 'destroy'])->name('homepage-photos.destroy');
    });

    Route::middleware('can:website.edit')->group(function () {
        Route::resource('publications', AdminPublicationController::class)->except('show');
        Route::put('team/order', [AdminTeamMemberController::class, 'reorder'])->name('team.order');
        Route::resource('team', AdminTeamMemberController::class)->parameters(['team' => 'teamMember'])->except('show');
        Route::resource('opportunities', AdminOpportunityController::class)->except('show');
        Route::resource('news', AdminPostController::class)->parameters(['news' => 'post'])->except('show');
        Route::put('gallery/order', [AdminMediaItemController::class, 'reorder'])->name('gallery.order');
        Route::resource('gallery', AdminMediaItemController::class)->parameters(['gallery' => 'mediaItem'])->except('show');
        Route::resource('partners', AdminPartnerController::class)->except('show');
    });

    Route::resource('programmes', AdminProgrammeController::class)->middleware('can:programmes.manage')->except('show');

    Route::resource('statistics', OrganisationStatisticController::class)
        ->middleware('can:statistics.manage')
        ->parameters(['statistics' => 'statistic'])
        ->only(['index', 'store', 'update', 'destroy']);

    Route::middleware('can:donations.manage')->group(function () {
        Route::get('donations', [AdminDonationController::class, 'index'])->name('donations.index');
        Route::put('donation-settings', [DonationSettingsController::class, 'update'])->name('donation-settings.update');
        Route::get('donations/{month}/donations.csv', [AdminDonationController::class, 'export'])
            ->where('month', '\d{4}-\d{2}')
            ->name('donations.export');
    });
});

require __DIR__.'/settings.php';
