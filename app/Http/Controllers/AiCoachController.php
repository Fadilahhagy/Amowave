<?php

namespace App\Http\Controllers;

use App\Services\AmoAiCoachService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Throwable;

class AiCoachController extends Controller
{
    public function __construct(private readonly AmoAiCoachService $coachService)
    {
    }

    public function chat(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'message'       => ['required', 'string', 'max:2000'],
            'focus_task_id' => ['nullable', 'integer', 'exists:focus_tasks,id'],
        ]);

        try {
            $reply = $this->coachService->dailyCoach(
                user: $request->user(),
                prompt: $validated['message'],
                focusTaskId: $validated['focus_task_id'] ?? null,
            );
        } catch (Throwable $e) {
            return $request->expectsJson()
                ? response()->json(['message' => $e->getMessage()], 422)
                : back()->withErrors(['coach' => $e->getMessage()]);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => $reply], 201);
        }

        return back();
    }

    public function breakdown(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'task_title'    => ['required', 'string', 'max:255'],
            'description'   => ['nullable', 'string', 'max:2000'],
            'focus_task_id' => ['nullable', 'integer', 'exists:focus_tasks,id'],
        ]);

        try {
            $reply = $this->coachService->breakDownTask(
                user: $request->user(),
                taskTitle: $validated['task_title'],
                description: $validated['description'] ?? null,
                focusTaskId: $validated['focus_task_id'] ?? null,
            );
        } catch (Throwable $e) {
            return $request->expectsJson()
                ? response()->json(['message' => $e->getMessage()], 422)
                : back()->withErrors(['coach' => $e->getMessage()]);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => $reply], 201);
        }

        return back();
    }

    public function clear(Request $request): JsonResponse|RedirectResponse
    {
        $request->user()->aiCoachMessages()->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Chat history cleared.',
            ]);
        }

        return back();
    }
}