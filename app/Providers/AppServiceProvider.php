<?php

namespace App\Providers;

use App\Enums\Permission;
use App\Models\FieldActivity;
use App\Models\OfficeAttendance;
use App\Models\Timesheet;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureStaffPortal();
        $this->configurePaystack();
    }

    /**
     * An HTTP client for the Paystack API, used for donations:
     * Http::paystack()->post('transaction/initialize', [...]).
     */
    protected function configurePaystack(): void
    {
        Http::macro('paystack', fn (): PendingRequest => Http::baseUrl(config('services.paystack.base_url'))
            ->withToken((string) config('services.paystack.secret_key'))
            ->acceptJson()
            ->asJson()
            ->connectTimeout(5)
            ->timeout(20));
    }

    /**
     * Short, stable names for polymorphic records (correction requests and
     * the audit trail), and the gates for the admin pages: one per permission,
     * and one for reaching a staff member's records, which reports staff
     * outside the administrator's units as not found.
     */
    protected function configureStaffPortal(): void
    {
        Relation::enforceMorphMap([
            'office_attendance' => OfficeAttendance::class,
            'field_activity' => FieldActivity::class,
            'timesheet' => Timesheet::class,
            'user' => User::class,
        ]);

        Gate::define('access-admin', fn (User $user): bool => $user->isAdmin() && $user->isActive());

        foreach (Permission::cases() as $permission) {
            Gate::define($permission->value, fn (User $user): bool => $user->isActive() && $user->hasPermission($permission));
        }

        Gate::define('change-website-content', fn (User $user, Model $content): Response => ! $content->isPublished() || $user->hasPermission(Permission::PublishWebsite)
            ? Response::allow()
            : Response::deny('This is live on the website. Only administrators who can publish may change or remove it.'));

        Gate::define('access-staff-member', fn (User $user, User $member): Response => $user->canAccessStaffMember($member)
            ? Response::allow()
            : Response::denyAsNotFound());

        Gate::define('manage-account-of', fn (User $user, User $member): Response => ($reason = $user->protectedAccountReason($member)) === null
            ? Response::allow()
            : Response::deny($reason));

        Gate::define('review-timesheets-of', fn (User $user, User $member): Response => $user->isActive() && $user->canReviewTimesheetsOf($member)
            ? Response::allow()
            : Response::deny($member->is($user) ? 'Your own timesheet is reviewed by your reviewing officer.' : 'You do not review this staff member\'s timesheets.'));
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
