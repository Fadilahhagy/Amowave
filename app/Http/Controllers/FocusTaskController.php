<?php

namespace App\Http\Controllers;

use App\Models\FocusTask;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class FocusTaskController extends Controller
{
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'title'               => ['required', 'string', 'max:255'],
            'description'         => ['nullable', 'string', 'max:2000'],
            'parent_id'           => ['nullable', 'integer', 'exists:focus_tasks,id'],
            'estimated_pomodoros' => ['nullable', 'integer', 'min:1', 'max:50'],
            'target_date'         => ['nullable', 'date'],
        ]);

        $user = $request->user();

        $parentId = null;
        if (! empty($validated['parent_id'])) {
            $parent = $user->focusTasks()->findOrFail($validated['parent_id']);
            $parentId = $parent->id;
        }

        $maxOrder = (int) $user->focusTasks()
            ->where('parent_id', $parentId)
            ->max('sort_order');

        $task = FocusTask::create([
            'user_id'             => $user->id,
            'parent_id'           => $parentId,
            'title'               => trim($validated['title']),
            'description'         => $validated['description'] ?? null,
            'estimated_pomodoros' => $validated['estimated_pomodoros'] ?? 1,
            'completed_pomodoros' => 0,
            'is_completed'        => false,
            'is_ai_generated'     => false,
            'sort_order'          => $maxOrder + 1,
            'target_date'         => $validated['target_date'] ?? today()->toDateString(),
        ]);

        if ($request->expectsJson()) {
            return response()->json(['task' => $task->load('subtasks')], 201);
        }

        return back()->with('status', 'Task added.');
    }

    public function update(Request $request, FocusTask $task): RedirectResponse|JsonResponse
    {
        Gate::authorize('update', $task);

        $validated = $request->validate([
            'title'               => ['sometimes', 'required', 'string', 'max:255'],
            'description'         => ['nullable', 'string', 'max:2000'],
            'estimated_pomodoros' => ['sometimes', 'integer', 'min:1', 'max:50'],
            'is_completed'        => ['sometimes', 'boolean'],
            'sort_order'          => ['sometimes', 'integer', 'min:0'],
            'target_date'         => ['nullable', 'date'],
        ]);

        if (array_key_exists('is_completed', $validated)) {
            $isCompleted = (bool) $validated['is_completed'];
            $validated['completed_at'] = $isCompleted ? now() : null;
        }

        $task->update($validated);

        if ($request->expectsJson()) {
            return response()->json(['task' => $task->fresh('subtasks')]);
        }

        return back()->with('status', 'Task updated.');
    }

    public function destroy(Request $request, FocusTask $task): RedirectResponse|JsonResponse
    {
        Gate::authorize('delete', $task);

        $task->delete();

        if ($request->expectsJson()) {
            return response()->json(['deleted' => true]);
        }

        return back()->with('status', 'Task deleted.');
    }

    /**
     * Save the list of subtasks broken down by Amo AI Coach to the database.
     */
    public function storeSubtasksBatch(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'parent_id'                      => ['nullable', 'integer', 'exists:focus_tasks,id'],
            'parent_title'                   => ['nullable', 'string', 'max:255'],
            'subtasks'                       => ['required', 'array', 'min:1', 'max:15'],
            'subtasks.*.title'               => ['required', 'string', 'max:255'],
            'subtasks.*.estimated_pomodoros' => ['nullable', 'integer', 'min:1', 'max:20'],
        ]);

        $user = $request->user();
        $parent = null;

        if (! empty($validated['parent_id'])) {
            $parent = $user->focusTasks()->findOrFail($validated['parent_id']);
        } elseif (! empty($validated['parent_title'])) {
            $totalEst = array_sum(array_map(
                fn ($s) => (int) ($s['estimated_pomodoros'] ?? 1),
                $validated['subtasks']
            ));

            $parent = FocusTask::create([
                'user_id'             => $user->id,
                'parent_id'           => null,
                'title'               => trim($validated['parent_title']),
                'estimated_pomodoros' => max(1, $totalEst),
                'completed_pomodoros' => 0,
                'is_completed'        => false,
                'is_ai_generated'     => true,
                'target_date'         => today()->toDateString(),
            ]);
        }

        $created = [];
        $currentOrder = (int) $user->focusTasks()
            ->where('parent_id', $parent?->id)
            ->max('sort_order');

        foreach ($validated['subtasks'] as $item) {
            $currentOrder++;
            $created[] = FocusTask::create([
                'user_id'             => $user->id,
                'parent_id'           => $parent?->id,
                'title'               => trim($item['title']),
                'estimated_pomodoros' => (int) ($item['estimated_pomodoros'] ?? 1),
                'completed_pomodoros' => 0,
                'is_completed'        => false,
                'is_ai_generated'     => true,
                'sort_order'          => $currentOrder,
                'target_date'         => today()->toDateString(),
            ]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'parent'   => $parent?->fresh('subtasks'),
                'subtasks' => $created,
            ], 201);
        }

        return back()->with('status', 'Subtasks from Amo successfully added.');
    }
}