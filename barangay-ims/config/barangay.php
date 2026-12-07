<?php

return [
    // Used on printed documents (the official Barangay Clearance form).
    'municipality' => env('BARANGAY_MUNICIPALITY', 'Gregorio del Pilar'),
    'province' => env('BARANGAY_PROVINCE', 'Ilocos Sur'),
    'secretary_name' => env('BARANGAY_SECRETARY_NAME', 'SHARON C. RESURRECCION'),
    'punong_barangay_name' => env('PUNONG_BARANGAY_NAME', 'HON. DANILO M. PABLO'),
    // Optional second seal printed on the right of the official Barangay
    // Clearance header (the "Bagong Pilipinas" mark). Point this at a file in
    // public/images, e.g. 'bagong-pilipinas.png' — leave empty to omit it.
    'secondary_logo' => env('BARANGAY_SECONDARY_LOGO'),
];