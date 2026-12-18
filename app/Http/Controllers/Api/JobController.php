<?php

namespace App\Http\Controllers\Api;

use App\Enums\JobStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\AssignJobRequest;
use App\Http\Requests\StoreJobRequest;
use App\Http\Requests\UpdateJobRequest;
use App\Http\Requests\UpdateJobStatusRequest;
use App\Http\Resources\JobResource;
use App\Http\Resources\JobStatusChangeResource;
use App\Models\Job;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class JobController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Job::class);

        $user = $request->user();

        $jobs = Job::query()
            ->with(['customer:id,name,phone,city', 'assignee:id,name,role'])
            ->when(
                $user->canManageWork(),
                fn ($query) => $query->assignedTo(
                    $request->filled('assigned_to') ? (int) $request->query('assigned_to') : null
                ),
                // A technician only ever sees their own work, whatever they ask for.
                fn ($query) => $query->where('assigned_to', $user->id),
            )
            ->status($request->query('status'))
            ->priority($request->query('priority'))
            ->search($request->query('q'))
            ->when($request->filled('customer_id'), fn ($query) => $query->where('customer_id', (int) $request->query('customer_id')))
            ->when($request->boolean('open_only'), fn ($query) => $query->whereNotIn('status', [JobStatus::Completed->value, JobStatus::Cancelled->value]))
            ->latest()
            ->paginate($this->perPage($request));

        return JobResource::collection($jobs);
    }

    public function store(StoreJobRequest $request): JsonResponse
    {
        $job = DB::transaction(function () use ($request) {
            $job = Job::create([
                ...$request->validated(),
                'created_by' => $request->user()->id,
                'status' => JobStatus::New,
                'priority' => $request->input('priority', 'normal'),
            ]);

            $job->statusChanges()->create([
                'user_id' => $request->user()->id,
                'from_status' => null,
                'to_status' => JobStatus::New->value,
                'note' => 'Job created',
            ]);

            return $job;
        });

        return (new JobResource($job->load(['customer', 'assignee'])))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Job $job): JobResource
    {
        $this->authorize('view', $job);

        return new JobResource($job->load(['customer', 'assignee', 'creator']));
    }

    public function update(UpdateJobRequest $request, Job $job): JobResource
    {
        $job->update($request->validated());

        return new JobResource($job->fresh()->load(['customer', 'assignee']));
    }

    public function destroy(Job $job): Response
    {
        $this->authorize('delete', $job);

        $job->delete();

        return response()->noContent();
    }

    /** Hand a job to a technician. */
    public function assign(AssignJobRequest $request, Job $job): JobResource
    {
        $job->update(['assigned_to' => $request->integer('assigned_to')]);

        return new JobResource($job->fresh()->load(['customer', 'assignee']));
    }

    /**
     * Move a job along its lifecycle. The enum owns which moves are legal,
     * so an illegal move is a validation error rather than a silent write.
     */
    public function changeStatus(UpdateJobStatusRequest $request, Job $job): JobResource
    {
        $from = $job->status;
        $to = JobStatus::from($request->string('status')->toString());

        if (! $from->canMoveTo($to)) {
            throw ValidationException::withMessages([
                'status' => [sprintf(
                    'A job cannot move from %s to %s. Allowed: %s.',
                    $from->value,
                    $to->value,
                    implode(', ', array_map(fn (JobStatus $s) => $s->value, $from->allowedNext())) ?: 'none',
                )],
            ]);
        }

        DB::transaction(function () use ($job, $from, $to, $request) {
            $job->update([
                'status' => $to,
                'completed_at' => $to === JobStatus::Completed ? now() : null,
            ]);

            $job->statusChanges()->create([
                'user_id' => $request->user()->id,
                'from_status' => $from->value,
                'to_status' => $to->value,
                'note' => $request->input('note'),
            ]);
        });

        return new JobResource($job->fresh()->load(['customer', 'assignee']));
    }

    public function history(Job $job): AnonymousResourceCollection
    {
        $this->authorize('view', $job);

        return JobStatusChangeResource::collection(
            $job->statusChanges()->with('user:id,name')->get()
        );
    }

    private function perPage(Request $request): int
    {
        return min(max((int) $request->query('per_page', 15), 1), 100);
    }
}
