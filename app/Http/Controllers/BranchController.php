<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\School;
use App\Models\Branch;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class BranchController extends Controller
{
    /**
     * Display branch management page (or return JSON list for AJAX).
     */
    public function index(Request $request, School $school)
    {
        $query = Branch::where('school_id', $school->id)
            ->when($request->boolean('archived'), fn ($query) => $query->whereNotNull('archived_at'), fn ($query) => $query->whereNull('archived_at'))
            ->withCount(['students', 'instructors'])
            ->orderBy('sort_order')
            ->orderBy('name');

        $isArchivedView = $request->boolean('archived');
        $totalBranchesCount = (clone $query)->count();
        $activeBranchesCount = (clone $query)->where('is_active', true)->count();
        $inactiveBranchesCount = (clone $query)->where('is_active', false)->count();

        $branches = $query->paginate(10);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'branches' => $branches,
            ]);
        }

        $settings = $school->schoolSetting;

        return view('school.admin.branches', array_merge(compact('school', 'branches', 'settings', 'totalBranchesCount', 'activeBranchesCount', 'inactiveBranchesCount', 'isArchivedView'), ['isAjax' => $request->ajax()]));
    }

    /**
     * Store a new branch.
     */
    public function store(Request $request, School $school)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'address' => 'nullable|string|max:500',
            // Array syntax keeps the regex alternation pipes from being read as
            // rule separators (the pipe-delimited string form breaks the regex).
            'contact_number' => ['nullable', 'string', 'max:13', 'regex:/^(09\d{9}|\+639\d{9}|9\d{9})$/'],
            'email' => 'nullable|email|max:255',
            'is_active' => 'sometimes|boolean',
            'sort_order' => 'sometimes|integer|min:0',
        ], [
            'contact_number.regex' => 'Enter a valid PH mobile number, e.g. 9123456789.',
        ]);

        $validated['school_id'] = $school->id;

        if (!isset($validated['is_active'])) {
            $validated['is_active'] = true;
        }

        // Normalize contact number
        if (!empty($validated['contact_number'])) {
            $contact = trim((string) $validated['contact_number']);
            if (preg_match('/^9\d{9}$/', $contact)) {
                $validated['contact_number'] = '+63' . $contact;
            } elseif (preg_match('/^09\d{9}$/', $contact)) {
                $validated['contact_number'] = '+63' . substr($contact, 1);
            }
        }

        try {
            $branch = Branch::create($validated);

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Branch created successfully!',
                    'branch' => $branch,
                ], 201);
            }

            return redirect()->back()->with('success', 'Branch created successfully!');
        }
        catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Failed to create branch', [
                'error' => $e->getMessage(),
                'school_id' => $school->id
            ]);
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to create branch. The system administrator has been notified.',
                ], 500);
            }
            return back()->with('error', 'An error occurred while creating the branch. The system administrator has been notified.');
        }
    }

    /**
     * Update an existing branch.
     */
    public function update(Request $request, School $school, $id)
    {
        $branch = Branch::where('school_id', $school->id)->findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'address' => 'nullable|string|max:500',
            // Array syntax keeps the regex alternation pipes from being read as
            // rule separators (the pipe-delimited string form breaks the regex).
            'contact_number' => ['nullable', 'string', 'max:13', 'regex:/^(09\d{9}|\+639\d{9}|9\d{9})$/'],
            'email' => 'nullable|email|max:255',
            'is_active' => 'sometimes|boolean',
            'sort_order' => 'sometimes|integer|min:0',
        ], [
            'contact_number.regex' => 'Enter a valid PH mobile number, e.g. 9123456789.',
        ]);

        // Normalize contact number
        if (!empty($validated['contact_number'])) {
            $contact = trim((string) $validated['contact_number']);
            if (preg_match('/^9\d{9}$/', $contact)) {
                $validated['contact_number'] = '+63' . $contact;
            } elseif (preg_match('/^09\d{9}$/', $contact)) {
                $validated['contact_number'] = '+63' . substr($contact, 1);
            }
        }

        try {
            $branch->update($validated);

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Branch updated successfully!',
                    'branch' => $branch->fresh(),
                ]);
            }

            return redirect()->back()->with('success', 'Branch updated successfully!');
        }
        catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Failed to update branch', [
                'branch_id' => $branch->id,
                'error' => $e->getMessage()
            ]);
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to update branch. The system administrator has been notified.',
                ], 500);
            }
            return back()->with('error', 'An error occurred while updating the branch. The system administrator has been notified.');
        }
    }

    /**
     * Toggle branch active status.
     */
    public function toggleActive(Request $request, School $school, $id)
    {
        $branch = Branch::where('school_id', $school->id)->findOrFail($id);

        try {
            $branch->update(['is_active' => !$branch->is_active]);

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $branch->is_active ? 'Branch activated.' : 'Branch deactivated.',
                    'branch' => $branch->fresh(),
                ]);
            }

            return redirect()->back()->with('success', 'Branch status updated.');
        }
        catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Failed to toggle branch status', [
                'branch_id' => $branch->id,
                'error' => $e->getMessage()
            ]);
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Failed to toggle status.'], 500);
            }
            return back()->with('error', 'An error occurred. The system administrator has been notified.');
        }
    }

    public function bulkAction(Request $request, School $school)
    {
        $validated = $request->validate([
            'action' => 'required|in:activate,deactivate,archive,restore',
            'ids' => 'required|array|min:1|max:100',
            'ids.*' => 'required|integer|min:1|distinct',
        ]);

        $admin = Auth::guard('admin')->user();
        abort_unless($admin && (int) $admin->school_id === (int) $school->id, 403);

        $ids = array_map('intval', $validated['ids']);
        $query = Branch::where('school_id', $school->id)->whereIn('id', $ids);
        $query = $validated['action'] === 'restore'
            ? $query->whereNotNull('archived_at')
            : $query->whereNull('archived_at');
        $branches = $query->get();

        abort_if($branches->count() !== count($ids), 404, 'One or more selected branches are not available for this action.');

        foreach ($branches as $branch) {
            abort_unless($admin->canAccessBranch((int) $branch->id), 403, 'You do not have permission to manage this branch.');
        }

        DB::transaction(function () use ($branches, $validated): void {
            foreach ($branches as $branch) {
                if ($validated['action'] === 'archive') {
                    $branch->update([
                        'archived_at' => now(),
                        'archived_previous_is_active' => $branch->is_active,
                        'is_active' => false,
                    ]);
                } elseif ($validated['action'] === 'restore') {
                    $branch->update([
                        'archived_at' => null,
                        'is_active' => $branch->archived_previous_is_active ?? true,
                        'archived_previous_is_active' => null,
                    ]);
                } else {
                    $branch->update(['is_active' => $validated['action'] === 'activate']);
                }
            }
        });

        $labels = [
            'activate' => 'activated',
            'deactivate' => 'deactivated',
            'archive' => 'archived',
            'restore' => 'restored',
        ];

        return response()->json([
            'success' => true,
            'updated' => $branches->count(),
            'message' => $branches->count() . ' selected branch(es) ' . $labels[$validated['action']] . '.',
        ]);
    }

    /**
     * Delete a branch (only if no users are assigned).
     */
    public function destroy(Request $request, School $school, $id)
    {
        $branch = Branch::where('school_id', $school->id)->findOrFail($id);

        try {
            $branch->update([
                'archived_at' => now(),
                'archived_previous_is_active' => $branch->is_active,
                'is_active' => false,
            ]);

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Branch archived successfully.',
                ]);
            }

            return redirect()->back()->with('success', 'Branch archived successfully.');
        }
        catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Failed to delete branch', [
                'branch_id' => $branch->id,
                'error' => $e->getMessage()
            ]);
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Failed to delete branch.'], 500);
            }
            return back()->with('error', 'An error occurred while deleting the branch.');
        }
    }

    public function restore(School $school, $id)
    {
        $branch = Branch::where('school_id', $school->id)->whereNotNull('archived_at')->findOrFail($id);
        $branch->update([
            'archived_at' => null,
            'is_active' => $branch->archived_previous_is_active ?? true,
            'archived_previous_is_active' => null,
        ]);
        return back()->with('success', 'Branch restored successfully.');
    }
}
