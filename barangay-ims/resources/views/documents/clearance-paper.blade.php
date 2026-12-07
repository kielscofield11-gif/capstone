{{--
    Official Barangay Clearance form (paper layout shared by the browser
    preview and the DomPDF export). All printed values come from
    DocumentTemplateRenderer's resolved "fields"; snapshots captured before
    that key existed fall back to the request's live record.

    Layout uses tables instead of flexbox: DomPDF renders tables reliably.
--}}
@php
    $fields = is_array($rendered['fields'] ?? null) ? $rendered['fields'] : [];
    $resident = $document->resident;
    $fallback = [
        'resident_name' => $resident?->full_name,
        'address' => collect([$resident?->street_address, $resident?->purok])->filter()->implode(', '),
        'sex' => $resident?->gender ? str()->title($resident->gender) : null,
        'height' => $resident?->height,
        'weight' => $resident?->weight,
        'civil_status' => $resident?->civil_status ? str()->title($resident->civil_status) : null,
        'birthdate' => $resident?->birth_date?->format('F j, Y'),
        'birthplace' => $resident?->birthplace,
        'purpose' => $document->purpose,
        'remarks' => $document->remarks,
        'valid_until' => $document->valid_until?->format('F j, Y'),
        'community_tax_no' => $document->community_tax_no,
        'community_tax_amount' => $document->community_tax_amount !== null ? '₱'.number_format((float) $document->community_tax_amount, 2) : null,
        'issue_date' => ($document->released_date ?? now())->format('F j, Y'),
        'issue_place' => collect([config('app.barangay_name'), config('barangay.municipality'), config('barangay.province')])->filter()->implode(', '),
    ];
    $value = function (string $key) use ($fields, $fallback) {
        $snapshotValue = $fields[$key] ?? null;

        return filled($snapshotValue) ? $snapshotValue : ($fallback[$key] ?? null);
    };
    $asset = fn (string $path) => ($isPdf ?? false) ? public_path($path) : asset($path);
    // The official form also carries the "Bagong Pilipinas" seal on the right;
    // the slot stays empty until that artwork is configured.
    $secondaryLogo = config('barangay.secondary_logo');
@endphp

<article class="clearance-paper">
    <table class="cl-header">
        <tr>
            <td class="cl-header-logo"><img class="cl-seal" src="{{ $asset('images/logo.png') }}" alt="Barangay seal"></td>
            <td class="cl-header-text">
                <div>Republic of the Philippines</div>
                <div>Province of {{ config('barangay.province') }}</div>
                <div>Municipality of {{ config('barangay.municipality') }}</div>
                <div class="cl-barangay">{{ config('app.barangay_name') }}</div>
            </td>
            <td class="cl-header-logo">@if($secondaryLogo)<img class="cl-logo" src="{{ $asset('images/'.$secondaryLogo) }}" alt="">@endif</td>
        </tr>
    </table>
    <div class="cl-rule"></div>

    <h1 class="cl-title"><span>Barangay Clearance</span></h1>

    <p class="cl-opening">To Whom It May Concern,</p>

    <p class="cl-body">This is to certify that the person listed below who's left and right thumb mark, signature appears hereon has requested for a record and clearance/certification from this office and the result/s are listed below for the indicated purpose to wit.</p>

    <table class="cl-fields">
        <tr><td class="cl-label">Name:</td><td class="cl-leader"><span class="cl-value">{{ $value('resident_name') }}</span></td></tr>
        <tr><td class="cl-label">Address:</td><td class="cl-leader"><span class="cl-value">{{ $value('address') }}</span></td></tr>
        <tr><td class="cl-label">Gender:</td><td class="cl-leader"><span class="cl-value">{{ $value('sex') }}</span></td></tr>
        <tr><td class="cl-label">Height:</td><td class="cl-leader"><span class="cl-value">{{ $value('height') }}</span></td></tr>
        <tr><td class="cl-label">Weight:</td><td class="cl-leader"><span class="cl-value">{{ $value('weight') }}</span></td></tr>
        <tr><td class="cl-label">Status:</td><td class="cl-leader"><span class="cl-value">{{ $value('civil_status') }}</span></td></tr>
        <tr><td class="cl-label">Date of Birth:</td><td class="cl-leader"><span class="cl-value">{{ $value('birthdate') }}</span></td></tr>
        <tr><td class="cl-label">Place of Birth:</td><td class="cl-leader"><span class="cl-value">{{ $value('birthplace') }}</span></td></tr>
        <tr><td class="cl-label">Remarks:</td><td class="cl-leader"><span class="cl-value">{{ $value('remarks') }}</span></td></tr>
        <tr><td class="cl-label">Purpose:</td><td class="cl-leader"><span class="cl-value">{{ $value('purpose') }}</span></td></tr>
        <tr><td class="cl-label">Validity:</td><td class="cl-leader"><span class="cl-value">{{ $value('valid_until') }}</span></td></tr>
        <tr><td class="cl-label">Date of Issuance:</td><td class="cl-leader"><span class="cl-value">{{ $value('issue_date') }}</span></td></tr>
        <tr>
            <td class="cl-label">Comm. Tax:</td>
            <td class="cl-leader"><span class="cl-value">{{ trim(collect([$value('community_tax_no'), $value('community_tax_amount')])->filter()->implode(' · ')) }}</span></td>
        </tr>
        <tr><td class="cl-label">Issued At:</td><td class="cl-leader"><span class="cl-value">{{ $value('issue_place') }}</span></td></tr>
    </table>

    <table class="cl-thumbs">
        <tr>
            <td class="cl-thumb-label" rowspan="2">Left & Right<br>Thumbmark</td>
            <td class="cl-thumb-cell"><span class="cl-thumb"></span></td>
            <td class="cl-thumb-cell"><span class="cl-thumb"></span></td>
        </tr>
        <tr>
            <td class="cl-thumb-cell cl-thumb-cell--lg" colspan="2"><span class="cl-thumb cl-thumb--lg"></span></td>
        </tr>
    </table>

    <div class="cl-applicant">
        <span class="cl-applicant-text">Applicants'<br>Signature</span>
        <span class="cl-applicant-line">&nbsp;</span>
    </div>

    <div class="cl-verified-title">Verified & Checked by:</div>
    <table class="cl-signers">
        <tr>
            <td class="cl-signer">
                <div class="cl-signer-line">&nbsp;</div>
                <div class="cl-signer-name">{{ config('barangay.secretary_name') }}</div>
                <div class="cl-signer-role">Barangay Secretary</div>
            </td>
            <td class="cl-signer">
                <div class="cl-signer-line">&nbsp;</div>
                <div class="cl-signer-name">{{ config('barangay.punong_barangay_name') }}</div>
                <div class="cl-signer-role">Punong Barangay</div>
            </td>
        </tr>
    </table>

    {{-- Geometric footer band inspired by the official form's border design. --}}
    <table class="cl-band" aria-hidden="true">
        <tr class="cl-band-row">
            @for ($i = 0; $i < 24; $i++)
                <td class="cl-band-cell"><span class="cl-tri cl-tri--up"></span><span class="cl-tri cl-tri--down"></span></td>
            @endfor
        </tr>
        <tr><td class="cl-band-solid" colspan="24"></td></tr>
        <tr class="cl-band-row">
            @for ($i = 0; $i < 24; $i++)
                <td class="cl-band-cell"><span class="cl-tri cl-tri--down"></span><span class="cl-tri cl-tri--up"></span></td>
            @endfor
        </tr>
    </table>
</article>