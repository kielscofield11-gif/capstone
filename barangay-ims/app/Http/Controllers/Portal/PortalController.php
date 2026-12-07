<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\DocumentRequest;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PortalController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $resident = $user->resident;

        $stats = ['total' => 0, 'pending' => 0, 'approved' => 0, 'released' => 0, 'cancelled' => 0];
        $recentRequests = collect();

        if ($resident) {
            $counts = DocumentRequest::where('resident_id', $resident->id)
                ->selectRaw('status, count(*) as aggregate')
                ->groupBy('status')
                ->pluck('aggregate', 'status');

            $stats = [
                'total' => (int) $counts->sum(),
                'pending' => (int) ($counts['pending'] ?? 0),
                'approved' => (int) ($counts['approved'] ?? 0),
                'released' => (int) ($counts['released'] ?? 0),
                'cancelled' => (int) ($counts['cancelled'] ?? 0),
            ];

            $recentRequests = DocumentRequest::with('documentType')
                ->where('resident_id', $resident->id)
                ->latest()
                ->take(5)
                ->get();
        }

        $announcements = Announcement::published()->take(3)->get();
        $notifications = $user->notifications()->latest()->take(5)->get();

        return view('portal.dashboard', compact('resident', 'stats', 'recentRequests', 'announcements', 'notifications'));
    }
}
