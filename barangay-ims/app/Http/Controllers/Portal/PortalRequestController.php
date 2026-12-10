<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\DocumentRequest;
use App\Models\DocumentType;
use App\Services\DocumentRequestService;
use App\Traits\LogsAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PortalRequestController extends Controller
{
    use LogsAudit;

    public function index(Request $request): View
    {
        $validated = $request->validate([
            'status' => 'nullable|in:pending,approved,released,cancelled',
            'search' => 'nullable|string|max:100',
        ]);

        $status = $validated['status'] ?? null;
        $search = trim((string) ($validated['search'] ?? ''));
        $resident = $request->user()->resident;
        $residentId = $resident?->id ?? 0;

        // Per-status counts for the filter pills (before status/search filters).
        $counts = DocumentRequest::where('resident_id', $residentId)
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');
        $statusCounts = [
            '' => (int) $counts->sum(),
            'pending' => (int) ($counts['pending'] ?? 0),
            'approved' => (int) ($counts['approved'] ?? 0),
            'released' => (int) ($counts['released'] ?? 0),
            'cancelled' => (int) ($counts['cancelled'] ?? 0),
        ];

        $requests = DocumentRequest::with('documentType')
            ->where('resident_id', $residentId)
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($query) use ($search) {
                    $query->where('control_number', 'like', "%{$search}%")
                        ->orWhere('purpose', 'like', "%{$search}%")
                        ->orWhereHas('documentType', fn ($t) => $t->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('portal.requests.index', [
            'requests' => $requests,
            'status' => $status,
            'search' => $search,
            'statusCounts' => $statusCounts,
            'resident' => $resident,
        ]);
    }

    public function create(Request $request): View
    {
        $resident = $request->user()->resident;
        abort_unless($resident, 403, 'Your account is not linked to a resident record yet. Please wait for the barangay to approve your account.');

        $documentTypes = DocumentType::where('is_active', true)->orderBy('name')->get();

        return view('portal.requests.create', compact('documentTypes', 'resident'));
    }

    public function store(Request $request): RedirectResponse
    {
        $resident = $request->user()->resident;
        abort_unless($resident, 403, 'Your account is not linked to a resident record yet. Please wait for the barangay to approve your account.');

        $validated = $request->validate([
            'document_type_id' => ['required', Rule::exists('document_types', 'id')->where('is_active', true)],
            'purpose' => 'required|string|max:2000',
            'remarks' => 'nullable|string|max:2000',
        ]);

        $document = app(DocumentRequestService::class)->create([
            'resident_id' => $resident->id,
            'document_type_id' => $validated['document_type_id'],
            'purpose' => $validated['purpose'] ?? null,
            'remarks' => $validated['remarks'] ?? null,
            'requested_by' => $request->user()->id,
        ]);

        $this->auditCreated($document, "Client {$request->user()->name} requested {$document->control_number} via the portal");

        return redirect()
            ->route('portal.requests.show', $document)
            ->with('success', "Your request {$document->control_number} has been submitted.");
    }

    public function show(Request $request, DocumentRequest $document): View
    {
        $this->authorizeOwnership($request, $document);

        $document->load(['documentType', 'approvedBy']);

        $expectedReleaseDate = $document->expected_release_date;

        return view('portal.requests.show', compact('document', 'expectedReleaseDate'));
    }

    public function cancel(Request $request, DocumentRequest $document): RedirectResponse
    {
        $this->authorizeOwnership($request, $document);

        $before = $this->auditSnapshot($document);
        $result = DocumentRequest::whereKey($document->id)
            ->where('status', 'pending')
            ->update(['status' => 'cancelled', 'approved_by' => null, 'approved_date' => null]);

        if ($result === 0) {
            return back()->with('error', 'Only pending requests can be cancelled.');
        }

        $document->refresh();
        $this->auditUpdated($document, $before, "Client cancelled request {$document->control_number}", 'cancelled');

        return redirect()
            ->route('portal.requests.show', $document)
            ->with('success', 'Your request has been cancelled.');
    }

    private function authorizeOwnership(Request $request, DocumentRequest $document): void
    {
        $residentId = $request->user()->resident_id;

        abort_unless($residentId !== null && (int) $document->resident_id === (int) $residentId, 404);
    }
}
