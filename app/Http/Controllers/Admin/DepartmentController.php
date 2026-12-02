<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveDepartmentRequest;
use App\Models\Department;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class DepartmentController extends Controller
{
    /**
     * Add a department or unit.
     */
    public function store(SaveDepartmentRequest $request): RedirectResponse
    {
        $department = Department::create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name was added.', ['name' => $department->name])]);

        return back();
    }

    /**
     * Rename a unit or change its head.
     */
    public function update(SaveDepartmentRequest $request, Department $department): RedirectResponse
    {
        $department->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name was saved.', ['name' => $department->name])]);

        return back();
    }

    /**
     * Remove a unit. Its staff stay, without a unit.
     */
    public function destroy(Department $department): RedirectResponse
    {
        $department->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name was removed. Its staff no longer belong to a unit.', ['name' => $department->name])]);

        return back();
    }
}
