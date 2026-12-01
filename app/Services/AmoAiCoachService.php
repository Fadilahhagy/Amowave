<?php

namespace App\Services;

use App\Models\AiCoachMessage;
use App\Models\FocusTask;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class AmoAiCoachService
{
    private string $apiKey;
    private string $model;
    private string $baseUrl;

    public function __construct()
    {
        $this->apiKey  = (string) config('services.gemini.api_key');
        $this->model   = (string) config('services.gemini.model', 'gemini-3-flash-preview');
        $this->baseUrl = rtrim((string) config('services.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta/models'), '/');
    }

    /**
     * Konsultasi harian & dorongan fokus bersama maskot Amo.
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
Kamu adalah Amo, maskot AI Focus Coach untuk aplikasi produktivitas Pomodoro bernama Amowave.
Gaya bicaramu tenang, suportif, ringkas, dan mengalir seperti air—tidak bertele-tele dan tidak menggurui.
Selalu balas dalam bahasa Indonesia yang natural.
Konteks pengguna hari ini:
- Pomodoro selesai hari ini: {$completedToday}
- Tugas aktif: {$pendingTasks}
- Tugas terpilih: {$task?->title}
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
     * Memecah tugas menjadi daftar sub-task terstruktur (JSON schema) untuk FocusTask.
     */
    public function breakDownTask(User $user, string $taskTitle, ?string $description = null, ?int $focusTaskId = null): AiCoachMessage
    {
        $task = $focusTaskId ? $user->focusTasks()->find($focusTaskId) : null;
        $userPrompt = "Tugas utama: {$taskTitle}" . ($description ? "\nDetail: {$description}" : '');

        AiCoachMessage::create([
            'user_id'        => $user->id,
            'focus_task_id'  => $task?->id,
            'role'           => 'user',
            'intent'         => AiCoachMessage::INTENT_TASK_BREAKDOWN,
            'content'        => $userPrompt,
            'amo_expression' => 'locked-in',
        ]);

        $systemInstruction = <<<SYS
Kamu adalah Amo, AI Focus Coach di Amowave.
Tugasmu memecah tugas besar menjadi 3 sampai 6 sub-task kecil yang jelas, konkret, dan bisa dikerjakan per sesi Pomodoro (durasi fokus bawaan: {$user->focus_duration} menit).
Gunakan bahasa Indonesia yang ramah dan ringkas.
SYS;

        $responseSchema = [
            'type' => 'OBJECT',
            'properties' => [
                'summary' => [
                    'type' => 'STRING',
                    'description' => 'Ringkasan singkat strategi pengerjaan dari Amo.',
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
            throw new RuntimeException('Respons AI tidak menghasilkan daftar sub-task yang valid.');
        }

        $subtasks = array_map(function (array $item) {
            return [
                'title'               => trim((string) ($item['title'] ?? 'Sub-task')),
                'estimated_pomodoros' => max(1, min(8, (int) ($item['estimated_pomodoros'] ?? 1))),
            ];
        }, $decoded['subtasks']);

        $summary = trim((string) ($decoded['summary'] ?? 'Berikut rincian langkah kecil yang bisa kamu mulai satu per satu.'));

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
            throw new RuntimeException('GEMINI_API_KEY belum diatur di file .env.');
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

        $response = Http::timeout(30)
            ->withHeaders([
                'x-goog-api-key' => $this->apiKey,
                'Content-Type'   => 'application/json',
            ])
            ->post($endpoint, $payload);

        if ($response->failed()) {
            throw new RuntimeException('Gagal menghubungi Gemini API: ' . $response->body());
        }

        $text = data_get($response->json(), 'candidates.0.content.parts.0.text');

        if (! is_string($text) || trim($text) === '') {
            throw new RuntimeException('Gemini API mengembalikan respons kosong.');
        }

        return $text;
    }
}