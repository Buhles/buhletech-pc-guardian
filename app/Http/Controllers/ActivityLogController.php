<?php

namespace App\Http\Controllers;

use App\Enums\ActivityStatus;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    /**
     * @var array<string, string>
     */
    public const CATEGORIES = [
        'datetime' => 'Date & Time',
        'network' => 'Network',
        'power' => 'Power',
        'maintenance' => 'Maintenance',
        'reports' => 'Reports',
    ];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'category' => ['nullable', Rule::in(array_keys(self::CATEGORIES))],
            'status' => ['nullable', Rule::enum(ActivityStatus::class)],
        ]);

        return view('activity.index', [
            'activities' => ActivityLog::query()
                ->when($filters['category'] ?? null, fn ($query, string $category) => $query->where('category', $category))
                ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
                ->latest('id')
                ->paginate(25)
                ->withQueryString(),
            'categories' => self::CATEGORIES,
            'filters' => $filters,
        ]);
    }
}
