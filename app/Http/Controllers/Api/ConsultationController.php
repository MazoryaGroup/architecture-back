<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Consultation;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ConsultationController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | My Consultations
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        $data = $request->validate([
            'status' => [
                'sometimes',
                Rule::in(array_keys(Consultation::STATUSES)),
            ],
            'per_page' => 'sometimes|integer|min:1|max:50',
            'page' => 'sometimes|integer|min:1',
        ]);

        $client = $request->user('client');

        $query = $client->consultations()
            ->with(['clientProject', 'service.translations']);

        if (isset($data['status'])) {
            $query->where('status', $data['status']);
        }

        $consultations = $query
            ->latest('id')
            ->paginate($data['per_page'] ?? 10);

        return response()->json([
            'is_status' => true,
            'statusCode' => 200,
            'message' => 'Consultations retrieved successfully.',

            'data' => $consultations->getCollection()
                ->map(fn (Consultation $consultation) =>
                $this->formatConsultation(
                    $consultation,
                    $client->locale
                )
                ),

            'pagination' => [
                'current_page' => $consultations->currentPage(),
                'last_page' => $consultations->lastPage(),
                'per_page' => $consultations->perPage(),
                'total' => $consultations->total(),
            ],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Create Consultation
    |--------------------------------------------------------------------------
    */

    public function store(Request $request)
    {
        $client = $request->user('client');

        $data = $request->validate([

            'subject' => 'required|string|max:255',

            'message' => 'nullable|string|max:10000',

            'preferred_at' => 'nullable|date|after:now',

            'client_project_id' => [
                'nullable',
                'integer',
                Rule::exists('client_projects', 'id')
                    ->where('client_id', $client->id),
            ],

            'service_id' => [
                'nullable',
                'integer',
                Rule::exists('services', 'id')
                    ->where('is_active', true),
            ],

        ]);

        if (!empty($data['preferred_at'])) {
            $data['preferred_at'] = Carbon::parse(
                $data['preferred_at']
            )->timezone(config('app.timezone'));
        }

        $consultation = $client->consultations()
            ->create($data);

        return response()->json([
            'is_status' => true,
            'statusCode' => 201,
            'message' => 'Consultation requested successfully.',
            'data' => $this->formatConsultation(
                $consultation,
                $client->locale
            ),
        ], 201);
    }

    /*
    |--------------------------------------------------------------------------
    | Consultation Details
    |--------------------------------------------------------------------------
    */

    public function show(Request $request, int $id)
    {
        $client = $request->user('client');

        $consultation = $client->consultations()
            ->with(['clientProject', 'service.translations'])
            ->find($id);

        if (!$consultation) {
            return $this->notFound();
        }

        return response()->json([
            'is_status' => true,
            'statusCode' => 200,
            'message' => 'Consultation retrieved successfully.',
            'data' => $this->formatConsultation(
                $consultation,
                $client->locale
            ),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Cancel Consultation
    |--------------------------------------------------------------------------
    */

    public function cancel(Request $request, int $id)
    {
        $client = $request->user('client');

        return DB::transaction(function () use (
            $client,
            $id
        ) {

            $consultation = $client->consultations()
                ->lockForUpdate()
                ->find($id);

            if (!$consultation) {
                return $this->notFound();
            }

            if ($consultation->status !== 'pending') {
                return response()->json([
                    'is_status' => false,
                    'statusCode' => 409,
                    'message' => 'Only pending consultations can be cancelled.',
                ], 409);
            }

            $consultation->status = 'cancelled';

            $consultation->save();

            return response()->json([
                'is_status' => true,
                'statusCode' => 200,
                'message' => 'Consultation cancelled successfully.',
                'data' => $this->formatConsultation(
                    $consultation,
                    $client->locale
                ),
            ]);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Format Response
    |--------------------------------------------------------------------------
    */

    protected function formatConsultation(
        Consultation $consultation,
        string $locale
    ): array {

        $consultation->loadMissing([
            'clientProject',
            'service.translations',
        ]);

        $isScheduled = in_array(
            $consultation->status,
            ['confirmed', 'completed'],
            true
        );

        $serviceTitle = $consultation->service
            ?->translations
            ->firstWhere('locale', $locale)
            ?->title;

        return [

            'id' => $consultation->id,

            'subject' => $consultation->subject,

            'message' => $consultation->message,

            'client_project_id' =>
                $consultation->client_project_id,

            'project_title' =>
                $consultation->clientProject?->title,

            'service_id' => $consultation->service_id,

            'service_title' => $serviceTitle
                ?? $consultation->service?->slug,

            'status' => $consultation->status,

            'preferred_at' =>
                $consultation->preferred_at
                    ?->toIso8601String(),

            'scheduled_at' => $isScheduled
                ? $consultation->scheduled_at
                    ?->toIso8601String()
                : null,

            'duration_minutes' => $isScheduled
                ? $consultation->duration_minutes
                : null,

            'meeting_type' => $isScheduled
                ? $consultation->meeting_type
                : null,

            'meeting_details' => $isScheduled
                ? $consultation->meeting_details
                : null,

            'created_at' =>
                $consultation->created_at
                    ?->toIso8601String(),

        ];
    }

    protected function notFound()
    {
        return response()->json([
            'is_status' => false,
            'statusCode' => 404,
            'message' => 'Consultation not found.',
        ], 404);
    }
}
