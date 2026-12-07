<?php

namespace App\Http\Controllers;

use App\Models\DocumentRequest;
use App\Services\DocumentTemplateRenderer;
use Barryvdh\DomPDF\Facade\Pdf;

class GeneratedDocumentController extends Controller
{
    public function preview(DocumentRequest $document, DocumentTemplateRenderer $renderer)
    {
        $this->authorize('render', $document);
        $rendered = $this->rendered($document, $renderer);

        return view(
            $document->documentType?->isBarangayClearance() ? 'documents.clearance' : 'documents.generated',
            ['document' => $document, 'rendered' => $rendered, 'isPdf' => false]
        );
    }

    public function pdf(DocumentRequest $document, DocumentTemplateRenderer $renderer)
    {
        $this->authorize('render', $document);
        $rendered = $this->rendered($document, $renderer);

        return Pdf::loadView(
            $document->documentType?->isBarangayClearance() ? 'documents.clearance-pdf' : 'documents.generated-pdf',
            ['document' => $document, 'rendered' => $rendered, 'isPdf' => true]
        )
            ->setPaper('a4', 'portrait')->download("{$document->control_number}.pdf");
    }

    /**
     * Render payload for the generated document. The official Barangay
     * Clearance form prints from the resolved "fields"; snapshots captured
     * before that key existed fall back to the request's current data.
     */
    private function rendered(DocumentRequest $document, DocumentTemplateRenderer $renderer): array
    {
        $rendered = $renderer->render($document);

        if ($document->documentType?->isBarangayClearance() && empty($rendered['fields'])) {
            return $renderer->render($document, null, false) + $rendered;
        }

        return $rendered;
    }
}