<?php

use App\Models\DocumentTemplate;
use App\Models\DocumentType;
use Illuminate\Database\Migrations\Migration;

/**
 * The seeded "Barangay Clearance (Official Form)" template row is retired.
 * DocumentTemplateSeeder (which created it) is gone, so a fresh database never
 * gets it; this migration removes it — and its document type assignment — from
 * databases that already ran the seeder.
 *
 * Document requests for the Barangay Clearance type now fall back to the
 * default template like every other document type. The dedicated clearance PDF
 * export on the resident profile is untouched, and released documents keep the
 * snapshot captured at release time.
 */
return new class extends Migration
{
    public function up(): void
    {
        $template = DocumentTemplate::where('name', 'Barangay Clearance (Official Form)')->first();

        if (! $template) {
            return;
        }

        // Unlink first: the foreign key is nullOnDelete, but being explicit
        // keeps the intent readable and avoids relying on the constraint.
        DocumentType::where('document_template_id', $template->id)->update(['document_template_id' => null]);

        $template->delete();
    }

    public function down(): void
    {
        $barangay = config('app.barangay_name');
        $municipality = config('barangay.municipality');
        $province = config('barangay.province');

        // Restore the template the old DocumentTemplateSeeder created.
        $template = DocumentTemplate::updateOrCreate(
            ['name' => 'Barangay Clearance (Official Form)'],
            [
                'title' => 'BARANGAY CLEARANCE',
                'header_line_1' => 'Republic of the Philippines',
                'header_line_2' => 'Province of '.$province,
                'header_line_3' => 'Municipality of '.$municipality,
                'office_name' => $barangay,
                'barangay_name' => $barangay,
                'municipality' => $municipality,
                'province' => $province,
                'opening_phrase' => 'To Whom It May Concern,',
                'body' => "This is to certify that the person listed below who's left and right thumb mark, signature appears hereon has requested for a record and clearance/certification from this office and the result/s are listed below for the indicated purpose to wit.",
                'show_control_number' => true,
                'show_fee' => false,
                'show_issue_date' => false,
                'show_resident_photo' => false,
                'show_logo' => false,
                'is_default' => false,
                'is_active' => true,
            ]
        );

        if ($clearanceType = DocumentType::where('name', 'Barangay Clearance')->first()) {
            $clearanceType->update(['document_template_id' => $template->id]);
        }
    }
};