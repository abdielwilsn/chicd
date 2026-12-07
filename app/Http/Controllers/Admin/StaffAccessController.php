<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateStaffAccessRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class StaffAccessController extends Controller
{
    /**
     * Change a staff member's level of access and, for a restricted
     * administrator, the permissions they have.
     */
    public function update(UpdateStaffAccessRequest $request, User $user): RedirectResponse
    {
        $user->forceFill([
            'role' => $request->role(),
            'permissions' => $request->permissionValues(),
        ])->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name is now :role.', ['name' => $user->name, 'role' => $user->role->label()])]);

        return back();
    }
}
