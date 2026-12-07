{{--
    Official Barangay Clearance form styles. Shared by the browser preview
    (documents.clearance) and the DomPDF export (documents.clearance-pdf).
    DomPDF-safe: tables instead of flexbox, border triangles instead of
    gradients, and px/mm/pt units only.

    Vertical rhythm is tuned to keep the whole form on one A4 page: the last
    blocks carry page-break-inside:avoid, so a few millimetres of slack keep
    the signature area and footer band from spilling onto a second sheet.
--}}
*{box-sizing:border-box}
.clearance-paper{color:#1b1b1b;font:10pt/1.45 'DejaVu Sans',Arial,sans-serif}
.cl-header{width:100%;border-collapse:collapse;margin:0 0 .5mm}
.cl-header-logo{width:17mm;text-align:center;vertical-align:middle}
.cl-seal,.cl-logo{width:15mm;height:15mm}
.cl-header-text{text-align:center;vertical-align:middle;line-height:1.3}
.cl-header-text .cl-barangay{font-size:12pt;font-weight:bold;text-transform:uppercase;letter-spacing:.5pt}
.cl-rule{border-bottom:1.6pt double #7f1d1d;margin:0 0 2mm}
.cl-title{margin:2mm 0 2.5mm;text-align:center;font-size:13pt;font-weight:bold;text-transform:uppercase;letter-spacing:1.2pt}
.cl-title span{display:inline-block;padding:0 2.5mm 1mm;border-bottom:1pt solid #1b1b1b}
.cl-opening{margin:0 0 1.5mm;font-weight:bold}
.cl-body{margin:0 0 3mm;text-align:justify;line-height:1.45}
.cl-fields{width:100%;border-collapse:collapse;margin:0 0 2.5mm}
.cl-fields td{padding:0;vertical-align:bottom;line-height:1.25}
.cl-fields .cl-label{padding:.5mm 2mm .5mm 0;white-space:nowrap;font-size:9pt;font-weight:bold;text-transform:uppercase}
.cl-fields .cl-leader{padding:.5mm 0 .5mm 1.5mm;width:100%;border-bottom:.7pt dotted #555}
.cl-value{font-size:9.5pt}
.cl-thumbs{width:100%;border-collapse:collapse;margin:2mm 0 2mm;page-break-inside:avoid}
.cl-thumb-label{width:26mm;padding-right:2mm;vertical-align:middle;font-size:8.5pt;font-weight:bold;text-transform:uppercase;line-height:1.3}
.cl-thumb-cell{padding:0 0 2mm 3mm;vertical-align:bottom}
.cl-thumb-cell--lg{width:40mm}
.cl-thumb{display:block;width:14mm;height:14mm;border:.7pt solid #444}
.cl-thumb--lg{width:100%;height:15mm}
.cl-applicant{margin:2mm 0 4mm;font-size:9pt;line-height:1.4;page-break-inside:avoid}
.cl-applicant-text{display:inline-block;font-weight:bold;text-transform:uppercase;vertical-align:bottom}
.cl-applicant-line{display:inline-block;width:58mm;height:5mm;margin-left:2mm;border-bottom:.8pt solid #1b1b1b;vertical-align:bottom}
.cl-verified-title{margin:0 0 5mm;font-size:9pt;font-weight:bold}
.cl-signers{width:100%;border-collapse:collapse;margin:0 0 4mm;page-break-inside:avoid}
.cl-signer{width:50%;padding-right:10mm;vertical-align:bottom}
.cl-signer-line{height:6mm;margin-bottom:1.5mm;border-bottom:.8pt solid #1b1b1b}
.cl-signer-name{font-size:9.5pt;font-weight:bold;text-transform:uppercase;line-height:1.3}
.cl-signer-role{font-size:8.5pt;line-height:1.3}
.cl-band{width:100%;margin:2.5mm 0 0;border-collapse:collapse;table-layout:fixed;page-break-inside:avoid}
.cl-band-row{height:3.2mm}
.cl-band-cell{padding:0;text-align:center;font-size:0;line-height:0;white-space:nowrap}
.cl-tri{display:inline-block;width:0;height:0;border-left:1.85mm solid transparent;border-right:1.85mm solid transparent}
.cl-tri--up{border-bottom:2.8mm solid #7f1d1d}
.cl-tri--down{border-top:2.8mm solid #26211f}
.cl-band-solid{height:1.4mm;padding:0;background:#7f1d1d}