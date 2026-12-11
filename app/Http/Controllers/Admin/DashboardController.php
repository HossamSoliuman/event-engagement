<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ArchivedFotoUpload;
use App\Models\Event;
use App\Models\FotoUpload;
use App\Models\LotteryEntry;
use App\Models\Membership;
use App\Models\Vote;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $events = Event::current()->withCount([
            'fotoUploads',
            'archivedFotoUploads',
            'lotteryEntries',
            'votes',
            'memberships',
            'fotoUploads as pending_fotos_count' => fn ($q) => $q->where('status', 'pending'),
            'fotoUploads as approved_fotos_count' => fn ($q) => $q->where('status', 'approved'),
        ])->latest()->limit(10)->get();

        $activeEvent = Event::live()->latest()->first();
        $eventCounts = ['all' => Event::current()->count(), 'active' => Event::live()->count()];
        $pendingFotos = FotoUpload::where('status', 'pending')->count();

        // Global stats
        $totalStats = [
            'foto_uploads' => FotoUpload::count() + ArchivedFotoUpload::count(),
            'lottery_entries' => LotteryEntry::count(),
            'votes' => Vote::count(),
            'memberships' => Membership::count(),
        ];

        // Recent activity
        $recentActivity = ActivityLog::visible()->with('user', 'event')
            ->latest()->limit(7)->get();

        $hourExpr = DB::getDriverName() === 'sqlite' ? "strftime('%H', created_at)" : 'HOUR(created_at)';

        $uploadActivity = FotoUpload::selectRaw("$hourExpr as hour, COUNT(*) as total")
            ->where('created_at', '>=', now()->subHours(24))
            ->groupBy('hour')
            ->pluck('total', 'hour')
            ->toArray();

        return view('admin.dashboard', compact(
            'events',
            'activeEvent',
            'eventCounts',
            'pendingFotos',
            'totalStats',
            'recentActivity',
            'uploadActivity'
        ));
    }
}
