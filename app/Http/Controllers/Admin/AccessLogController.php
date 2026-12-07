<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AccessEvent;
use App\Http\Controllers\Controller;
use App\Models\AccessLog;
use App\Models\Module;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AccessLogController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'event' => ['nullable', Rule::enum(AccessEvent::class)],
            'module' => ['nullable', 'string', 'max:30'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $filters = array_filter($filters, fn ($value): bool => filled($value));

        $logs = AccessLog::query()
            ->with(['user:id,name', 'module:id,code,name'])
            ->filter($filters)
            ->latest('created_at')
            ->latest('id')
            ->paginate(30)
            ->withQueryString()
            ->through(fn (AccessLog $log): array => [
                'id' => $log->id,
                'event' => $log->event->value,
                'event_label' => $log->event->label(),
                'nik' => $log->nik,
                'user' => $log->user?->name,
                'module' => $log->module?->name,
                'module_code' => $log->module?->code,
                'ip_address' => $log->ip_address,
                'user_agent' => $log->user_agent,
                'note' => $log->note,
                'created_at' => $log->created_at->format('d/m/Y H:i:s'),
            ]);

        return Inertia::render('Admin/AccessLogs/Index', [
            'logs' => $logs,
            'filters' => (object) $filters,
            'events' => AccessEvent::options(),
            'modules' => Module::query()->ordered()->get(['code', 'name']),
        ]);
    }
}
