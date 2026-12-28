<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ActivityAction;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Throwable;

class ActivityLogController extends Controller
{
    /**
     * List recorded admin activity for super admins.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', ActivityLog::class);

        $action = ActivityAction::tryFrom($request->string('action')->toString());
        $userId = $request->integer('user') ?: null;
        $type = $request->string('type')->toString();
        $subjectType = in_array($type, ActivityLog::subjectTypes(), true) ? $type : '';
        $from = $this->filterDate($request->string('from')->toString());
        $to = $this->filterDate($request->string('to')->toString());

        if ($from !== null && $to !== null && $from > $to) {
            [$from, $to] = [$to, $from];
        }

        $logs = ActivityLog::query()
            ->with(['user:id,name'])
            ->when($action instanceof ActivityAction, function (Builder $query) use ($action): void {
                $query->where('action', $action);
            })
            ->when($userId !== null, function (Builder $query) use ($userId): void {
                $query->where('user_id', $userId);
            })
            ->when($subjectType !== '', function (Builder $query) use ($subjectType): void {
                $query->where('subject_type', $subjectType);
            })
            ->when($from !== null, function (Builder $query) use ($from): void {
                $query->whereDate('created_at', '>=', $from);
            })
            ->when($to !== null, function (Builder $query) use ($to): void {
                $query->whereDate('created_at', '<=', $to);
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.activity.index', [
            'logs' => $logs,
            'actions' => ActivityAction::cases(),
            'accounts' => User::query()->orderBy('name')->get(['id', 'name']),
            'subjectTypes' => ActivityLog::subjectTypes(),
            'filters' => [
                'action' => $action?->value ?? '',
                'user' => $userId,
                'type' => $subjectType,
                'from' => $from ?? '',
                'to' => $to ?? '',
            ],
        ]);
    }

    private function filterDate(string $value): ?string
    {
        if (trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse($value)->toDateString();
        } catch (Throwable) {
            return null;
        }
    }
}
