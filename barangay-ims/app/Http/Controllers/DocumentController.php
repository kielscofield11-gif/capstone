<?php

namespace App\Http\Controllers;

use App\Models\DocumentRequest;
use App\Models\DocumentType;
use App\Models\Resident;
use App\Models\User;
use App\Traits\LogsAudit;
use App\Services\DocumentRequestService;
use App\Services\DocumentTemplateRenderer;
use App\Notifications\DocumentRequestStatusNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DocumentController extends Controller
{
    use LogsAudit;
    public function index(Request $request)
    {
        $this->authorize('viewAny', DocumentRequest::class);

        $request->validate([
            'search' => 'nullable|string|max:255',
            'status' => 'nullable|in:pending,approved,released,cancelled',
            'document_type_id' => 'nullable|integer|exists:document_types,id',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
        ]);

        $query = DocumentRequest::with(['resident', 'documentType', 'requestedBy']);

        if ($request->filled('search')) {
            $search = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $request->search);
            $query->where(function ($q) use ($search) {
                $q->where('control_number', 'like', "%{$search}%")
                  ->orWhereHas('resident', function ($r) use ($search) {
                      $r->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('document_type_id')) {
            $query->where('document_type_id', $request->document_type_id);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $documents = $query->latest()->paginate(15)->withQueryString();
        $documentTypes = DocumentType::where('is_active', true)->get();

        return view('documents.index', compact('documents', 'documentTypes'));
    }

    public function create()
    {
        $this->authorize('create', DocumentRequest::class);
        $residents = Resident::select('id', 'first_name', 'middle_name', 'last_name', 'suffix', 'birth_date', 'purok')->orderBy('last_name')->orderBy('first_name')->limit(2000)->get();
        $documentTypes = DocumentType::where('is_active', true)->get();
        return view('documents.create', compact('residents', 'documentTypes'));
    }

    public function store(Request $request)
    {
        $this->authorize('create', DocumentRequest::class);
        $validated = $request->validate([
            'resident_id' => ['required', Rule::exists('residents', 'id')->whereNull('deleted_at')],
            'document_type_id' => ['required', Rule::exists('document_types', 'id')->where('is_active', true)],
            'purpose' => 'required|string|max:2000',
            'community_tax_no' => 'nullable|string|max:100',
            'community_tax_amount' => 'nullable|numeric|min:0|max:9999999.99|decimal:0,2',
            'valid_until' => 'nullable|date|after_or_equal:1900-01-01',
            'remarks' => 'nullable|string|max:2000',
            'fee_amount' => 'nullable|numeric|min:0|max:9999999.99|decimal:0,2',
        ]);

        $validated['requested_by'] = Auth::id();
        $document = app(DocumentRequestService::class)->create($validated);

        $this->auditCreated($document, "Created document request {$document->control_number}");

        return redirect()->route('documents.show', $document)->with('success', "Document request {$document->control_number} created successfully.");
    }

    public function show(DocumentRequest $document)
    {
        $this->authorize('view', $document);
        $document->load([
            'resident',
            'documentType',
            'requestedBy',
            'approvedBy',
        ]);

        return view('documents.show', compact('document'));
    }

    public function approve(DocumentRequest $document)
    {
        $this->authorize('approve', $document);

        $result = DB::transaction(function () use ($document) {
            $locked = DocumentRequest::whereKey($document->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'pending') {
                return false;
            }

            $before = $this->auditSnapshot($locked);
            $locked->update([
                'status' => 'approved',
                'approved_by' => Auth::id(),
                'approved_date' => now(),
            ]);

            $this->auditUpdated($locked, $before, "Approved document request {$locked->control_number}", 'approved');

            return true;
        });

        if (! $result) {
            return back()->with('error', 'Only pending documents can be approved.');
        }

        $this->notifyClientOfStatusChange($document, 'approved');

        return back()->with('success', 'Document request approved.');
    }

    public function release(DocumentRequest $document)
    {
        $this->authorize('release', $document);

        $result = DB::transaction(function () use ($document) {
            $locked = DocumentRequest::whereKey($document->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'approved') {
                return 'not_approved';
            }

            // Capture snapshot BEFORE status change so the issued document
            // reflects the 'approved' state, not 'released'.
            $locked->loadMissing(['resident.household', 'documentType.documentTemplate']);
            $snapshot = app(DocumentTemplateRenderer::class)->snapshot($locked);

            $before = $this->auditSnapshot($locked);
            $locked->update([
                'status' => 'released',
                'released_date' => now(),
                'issued_document_snapshot' => $snapshot,
                'issued_at' => now(),
            ]);

            $this->auditUpdated($locked, $before, "Released document request {$locked->control_number}", 'released');
            $this->auditEvent('document_issued', $locked, "Captured issued document snapshot for {$locked->control_number}", null, [
                'template_id' => data_get($locked->issued_document_snapshot, 'template_id'),
                'template_name' => data_get($locked->issued_document_snapshot, 'template_name'),
            ]);

            return 'released';
        });

        if ($result === 'not_approved') {
            return back()->with('error', 'Only approved documents can be released.');
        }

        $this->notifyClientOfStatusChange($document, 'released');

        return back()->with('success', 'Document marked as released.');
    }

    public function cancel(DocumentRequest $document)
    {
        $this->authorize('cancel', $document);

        $result = DB::transaction(function () use ($document) {
            $locked = DocumentRequest::whereKey($document->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'released') {
                return 'released';
            }

            if ($locked->status === 'cancelled') {
                return 'already';
            }

            $before = $this->auditSnapshot($locked);
            $locked->update(['status' => 'cancelled', 'approved_by' => null, 'approved_date' => null]);
            $this->auditUpdated($locked, $before, "Cancelled document request {$locked->control_number}", 'cancelled');

            return 'cancelled';
        });

        if ($result === 'released') {
            return back()->with('error', 'Released documents cannot be cancelled.');
        }

        if ($result === 'already') {
            return back()->with('success', 'Document request is already cancelled.');
        }

        $this->notifyClientOfStatusChange($document, 'cancelled');

        return back()->with('success', 'Document request cancelled.');
    }

    private function notifyClientOfStatusChange(DocumentRequest $document, string $event): void
    {
        try {
            $client = User::where('resident_id', $document->resident_id)
                ->where('is_active', true)
                ->first();

            if ($client) {
                $client->notify(new DocumentRequestStatusNotification($event, $document));
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
