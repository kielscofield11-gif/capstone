<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use Illuminate\View\View;

class PortalAnnouncementController extends Controller
{
    public function index(): View
    {
        $announcements = Announcement::published()->paginate(10);

        return view('portal.announcements.index', compact('announcements'));
    }

    public function show(Announcement $announcement): View
    {
        abort_unless($announcement->isPublished(), 404);

        return view('portal.announcements.show', compact('announcement'));
    }
}
