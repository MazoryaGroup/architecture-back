<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClientProject;
use App\Models\ClientQuestionnaire;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ClientDashboardController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $client = $request->user('client');

        $locale = $request->input('lang', $client->locale)
        === 'en' ? 'en' : 'fa';

        $activeStatuses = [
            'submitted',
            'in_progress',
            'review',
        ];

        // Projects statistics
        $projectCounts = $client->clientProjects()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $activeCount = $projectCounts
            ->only($activeStatuses)
            ->sum();

        // Current project
        $currentProject = $client->clientProjects()
            ->whereIn('status', $activeStatuses)
            ->with('clientQuestionnaire.questionnaire')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->first();

        if (!$currentProject) {

            $currentProject = $client->clientProjects()
                ->where('status', 'draft')
                ->with('clientQuestionnaire.questionnaire')
                ->latest('id')
                ->first();
        }

        // Recent projects
        $recentProjects = $client->clientProjects()
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(fn ($project) =>
            $this->formatProject($project)
            );

        // Consultations
        $upcomingConsultations = $client->consultations()
            ->where('status', 'confirmed')
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '>=', now());

        $nextConsultation = (clone $upcomingConsultations)
            ->orderBy('scheduled_at')
            ->first();

        // Notifications
        $unreadCount = $client->clientNotifications()
            ->unread()
            ->count();

        $recentNotifications = $client->clientNotifications()
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(fn ($notification) => [
                'id' => $notification->id,
                'type' => $notification->type,

                'title' => $locale === 'en'
                    ? $notification->title_en
                    : $notification->title_fa,

                'message' => $locale === 'en'
                    ? $notification->message_en
                    : $notification->message_fa,

                'is_read' => $notification->isRead(),

                'data' => (object) ($notification->data ?? []),

                'created_at' =>
                    $notification->created_at?->toIso8601String(),
            ]);

        return response()->json([

            'is_status' => true,

            'statusCode' => 200,

            'message' => 'Dashboard retrieved successfully.',

            'data' => [

                'client' => [
                    'id' => $client->id,
                    'name' => $client->name,
                    'email' => $client->email,
                    'locale' => $locale,
                ],

                'statistics' => [

                    'total_projects' =>
                        (int) $projectCounts->sum(),

                    'active_projects' =>
                        (int) $activeCount,

                    'completed_projects' =>
                        (int) ($projectCounts['completed'] ?? 0),

                    'draft_projects' =>
                        (int) ($projectCounts['draft'] ?? 0),

                    'upcoming_consultations' =>
                        $upcomingConsultations->count(),

                    'unread_notifications' =>
                        $unreadCount,
                ],

                'current_project' => $currentProject
                    ? $this->formatProject($currentProject)
                    : null,

                'questionnaire' => $this->formatQuestionnaire(
                    $currentProject?->clientQuestionnaire
                ),

                'next_consultation' => $nextConsultation ? [
                    'id' => $nextConsultation->id,

                    'subject' =>
                        $nextConsultation->subject,

                    'client_project_id' =>
                        $nextConsultation->client_project_id,

                    'scheduled_at' =>
                        $nextConsultation->scheduled_at
                            ?->toIso8601String(),

                    'duration_minutes' =>
                        $nextConsultation->duration_minutes,

                    'meeting_type' =>
                        $nextConsultation->meeting_type,

                    'status' =>
                        $nextConsultation->status,

                ] : null,

                'recent_projects' => $recentProjects,

                'recent_notifications' =>
                    $recentNotifications,
            ],

        ], 200, [
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function formatProject(
        ClientProject $project
    ): array {

        return [
            'id' => $project->id,
            'service_id' => $project->service_id,
            'title' => $project->title,
            'status' => $project->status,
            'progress' => $project->progress,

            'started_at' =>
                $project->started_at?->toIso8601String(),

            'completed_at' =>
                $project->completed_at?->toIso8601String(),

            'created_at' =>
                $project->created_at?->toIso8601String(),
        ];
    }

    private function formatQuestionnaire(
        ?ClientQuestionnaire $submission
    ): ?array {

        if (!$submission) {
            return null;
        }

        $sections = $submission->questionnaire->sections;

        $answers = $submission->answers ?? [];

        $totalRequired = 0;

        $answeredRequired = 0;

        foreach ($sections as $section) {

            foreach ($section['questions'] as $question) {

                if (!$question['required']) {
                    continue;
                }

                $totalRequired++;

                $answer = $answers[$question['key']] ?? null;

                if ($answer !== null && $answer !== []) {

                    $answeredRequired++;

                }
            }
        }

        return [
            'id' => $submission->id,

            'client_project_id' =>
                $submission->client_project_id,

            'version' =>
                $submission->questionnaire->version,

            'status' =>
                $submission->status,

            'current_step' =>
                $submission->current_step,

            'total_steps' =>
                count($sections),

            'progress_percent' => $totalRequired > 0
                ? (int) floor(
                    ($answeredRequired / $totalRequired) * 100
                )
                : 100,

            'submitted_at' =>
                $submission->submitted_at?->toIso8601String(),
        ];
    }
}
