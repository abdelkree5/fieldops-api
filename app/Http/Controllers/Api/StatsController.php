<?php

namespace App\Http\Controllers\Api;

use App\Enums\JobStatus;
use App\Http\Controllers\Controller;
use App\Models\Job;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StatsController extends Controller
{
    /** A small dispatcher dashboard: counts by status, plus the numbers that need action. */
    public function summary(Request $request): JsonResponse
    {
        abort_unless($request->user()->canManageWork(), 403, 'Only managers and admins can read the summary.');

        $byStatus = Job::query()
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $counts = [];
        foreach (JobStatus::cases() as $status) {
            $counts[$status->value] = (int) ($byStatus[$status->value] ?? 0);
        }

        return response()->json([
            'data' => [
                'jobs_by_status' => $counts,
                'open_jobs' => array_sum(array_diff_key($counts, array_flip([
                    JobStatus::Completed->value,
                    JobStatus::Cancelled->value,
                ]))),
                'unassigned_jobs' => Job::whereNull('assigned_to')
                    ->whereNotIn('status', [JobStatus::Completed->value, JobStatus::Cancelled->value])
                    ->count(),
                'overdue_jobs' => Job::whereNotNull('scheduled_at')
                    ->where('scheduled_at', '<', now())
                    ->whereNotIn('status', [JobStatus::Completed->value, JobStatus::Cancelled->value])
                    ->count(),
                'completed_last_7_days' => Job::where('status', JobStatus::Completed->value)
                    ->where('completed_at', '>=', now()->subDays(7))
                    ->count(),
                'technicians' => Job::query()->whereNotNull('assigned_to')->distinct('assigned_to')->count('assigned_to'),
            ],
        ]);
    }
}
