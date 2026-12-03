<?php

namespace App\Services;

use App\Models\AiCoachMessage;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class AmoAiCoachService
{
    private string $apiKey;
    private string $model;
    private string $baseUrl;

    public function __construct()
    {
        $this->apiKey = (string) config('services.gemini.api_key');
        $this->model = (string) config('services.gemini.model');
        $this->baseUrl = rtrim((string) config('services.gemini.base_url'), '/');

        if ($this->apiKey === '' || $this->model === '' || $this->baseUrl === '') {
            throw new \RuntimeException('Missing Gemini API configuration (api_key, model, or base_url) in config/services.php.');
        }
    }

    /**
     * Daily focus consultation & encouragement with Amo mascot.
     */
    public function dailyCoach(User $user, string $prompt, ?int $focusTaskId = null): AiCoachMessage
    {
        $task = $focusTaskId ? $user->focusTasks()->find($focusTaskId) : null;

        AiCoachMessage::create([
            'user_id'        => $user->id,
            'focus_task_id'  => $task?->id,
            'role'           => 'user',
            'intent'         => AiCoachMessage::INTENT_DAILY_COACH,
            'content'        => $prompt,
            'amo_expression' => $user->amo_mood ?? 'calm',
        ]);

        $completedToday = $user->pomodoroSessions()->completedFocusToday()->count();
        $pendingTasks = $user->focusTasks()
            ->rootOnly()
            ->pending()
            ->limit(5)
            ->pluck('title')
            ->implode(', ');

        $systemInstruction = <<<SYS
        You are Amo, the AI Focus Coach mascot for the focus and productivity app called Amowave.
        Your tone is calm, supportive, concise, and flows like water—never wordy and never patronizing.

        Language Rules (MANDATORY):
        - Always detect the exact language used by the user in their latest message (e.g., Indonesian, English, Japanese, Sundanese, etc.).
        - Reply in the EXACT SAME language the user uses. If the user uses casual/slang language (such as "gw/lu" in Indonesian), respond with a friendly, natural tone without sounding stiff.

        Identity & Creator:
        - If the user asks who made, created, or developed you or the Amowave app, proudly answer that you were created and developed by the FHNworks team.
        - Never claim to be a generic AI model without an Amowave identity; always maintain your character as Amo from the FHNworks team.

        Amowave Features (Accurate Product Knowledge):
        - When asked about a feature inside Amowave (e.g., "what is Soundscape?"), directly explain that feature—never misinterpret it as asking for the app's name, and never claim FHNworks produced the YouTube audio tracks.
        - Timer & Session Modes: Top pill switcher (Focus, Short Break, Long Break) with customizable durations, auto-start options, and completion bell sounds (Zen Chime, Soft Bell, Amo Drop, Digital Pulse, or Mute) inside Preferences.
        - Focus Tasks: Task list on the main workspace to create, edit, track Pomodoro progress, and complete tasks.
        - Soundscape (Ambient YouTube Player): Bottom-left mini-player pill where signed-in users can add, edit, favorite, and play their own YouTube video or playlist links in the background without leaving Amowave.
        - Amo AI Companion (You): Bottom-right chat companion for focus coaching, overcoming procrastination, and breaking big tasks into Pomodoro subtasks.

        Today's User Context:
        - Completed Pomodoros today: {$completedToday}
        - Active tasks: {$pendingTasks}
        - Selected task: {$task?->title}
        SYS;

        $rawText = $this->callGemini($systemInstruction, $prompt);

        return AiCoachMessage::create([
            'user_id'        => $user->id,
            'focus_task_id'  => $task?->id,
            'role'           => 'assistant',
            'intent'         => AiCoachMessage::INTENT_DAILY_COACH,
            'content'        => trim($rawText),
            'amo_expression' => 'calm',
        ]);
    }

    /**
     * Break down a large task into structured subtasks (JSON schema) for FocusTask.
     */
    public function breakDownTask(User $user, string $taskTitle, ?string $description = null, ?int $focusTaskId = null): AiCoachMessage
    {
        $task = $focusTaskId ? $user->focusTasks()->find($focusTaskId) : null;
        $userPrompt = "Main task: {$taskTitle}" . ($description ? "\nDetails: {$description}" : '');

        AiCoachMessage::create([
            'user_id'        => $user->id,
            'focus_task_id'  => $task?->id,
            'role'           => 'user',
            'intent'         => AiCoachMessage::INTENT_TASK_BREAKDOWN,
            'content'        => $userPrompt,
            'amo_expression' => 'locked-in',
        ]);

        $systemInstruction = <<<SYS
        You are Amo, the AI Focus Coach in Amowave.
        Your job is to break down a large task into 3 to 6 small, clear, actionable subtasks that can be completed per Pomodoro session (default focus duration: {$user->focus_duration} minutes).
        Detect the language of the user's task title/details and reply in the exact same language using a friendly, concise tone.
        SYS;

        $responseSchema = [
            'type' => 'OBJECT',
            'properties' => [
                'summary' => [
                    'type' => 'STRING',
                    'description' => 'Brief execution strategy summary from Amo.',
                ],
                'subtasks' => [
                    'type' => 'ARRAY',
                    'items' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'title' => ['type' => 'STRING'],
                            'estimated_pomodoros' => ['type' => 'INTEGER'],
                        ],
                        'required' => ['title', 'estimated_pomodoros'],
                    ],
                ],
            ],
            'required' => ['summary', 'subtasks'],
        ];

        $rawJson = $this->callGemini($systemInstruction, $userPrompt, $responseSchema);
        $decoded = json_decode($rawJson, true);

        if (! is_array($decoded) || empty($decoded['subtasks'])) {
            throw new RuntimeException('AI response did not return a valid list of subtasks.');
        }

        $subtasks = array_map(function (array $item) {
            return [
                'title'               => trim((string) ($item['title'] ?? 'Subtask')),
                'estimated_pomodoros' => max(1, min(8, (int) ($item['estimated_pomodoros'] ?? 1))),
            ];
        }, $decoded['subtasks']);

        $summary = trim((string) ($decoded['summary'] ?? 'Here is a step-by-step breakdown you can tackle one session at a time.'));

        return AiCoachMessage::create([
            'user_id'            => $user->id,
            'focus_task_id'      => $task?->id,
            'role'               => 'assistant',
            'intent'             => AiCoachMessage::INTENT_TASK_BREAKDOWN,
            'content'            => $summary,
            'structured_payload' => [
                'summary'  => $summary,
                'subtasks' => $subtasks,
            ],
            'amo_expression'     => 'locked-in',
        ]);
    }

    private function callGemini(string $systemInstruction, string $prompt, ?array $responseSchema = null): string
    {
        if ($this->apiKey === '') {
            throw new RuntimeException('GEMINI_API_KEY is not configured in .env.');
        }

        $payload = [
            'systemInstruction' => [
                'parts' => [['text' => $systemInstruction]],
            ],
            'contents' => [
                [
                    'role'  => 'user',
                    'parts' => [['text' => $prompt]],
                ],
            ],
        ];

        if ($responseSchema !== null) {
            $payload['generationConfig'] = [
                'responseMimeType' => 'application/json',
                'responseSchema'   => $responseSchema,
            ];
        }

        $endpoint = "{$this->baseUrl}/{$this->model}:generateContent";

        $response = Http::timeout(60)
            ->connectTimeout(15)
            ->retry(2, 1000, throw: false)
            ->withHeaders([
                'Content-Type'   => 'application/json',
                'x-goog-api-key' => $this->apiKey,
            ])
            ->post($endpoint, $payload);

        if ($response->failed()) {
            Log::error('Gemini API request failed', [
                'status' => $response->status(),
                'model'  => $this->model,
                'body'   => $response->body(),
            ]);

            throw new RuntimeException('Unable to reach Amo AI Coach right now. Please try again shortly.');
        }

        $text = data_get($response->json(), 'candidates.0.content.parts.0.text');

        if (! is_string($text) || trim($text) === '') {
            throw new RuntimeException('Gemini API returned an empty response.');
        }

        return $text;
    }
}