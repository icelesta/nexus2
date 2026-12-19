<?php

$file = 'resources/views/filament/resources/store-requests/pages/print-store-request.blade.php';

if (! is_file($file)) {
    fwrite(STDERR, "ERROR: File Preview Blade tidak ditemukan.\n");
    exit(1);
}

$content = file_get_contents($file);

$replacements = [
    'D. GOODS ISSUE & RECIPIENT CONFIRMATION' => <<<'HTML'
<div class="section-title material-section-title">
    <svg class="material-section-icon" viewBox="0 0 24 24"
         fill="none" stroke="currentColor" stroke-width="1.8"
         stroke-linecap="round" stroke-linejoin="round"
         aria-hidden="true">
        <path d="M3 10.5 12 4l9 6.5"/>
        <path d="M5 9.5V20h14V9.5"/>
        <path d="M9 20v-6h6v6"/>
        <path d="M8 10h.01M16 10h.01"/>
    </svg>
    <span>D. GOODS ISSUE & RECIPIENT CONFIRMATION</span>
</div>
HTML,
    'E. DOCUMENT CONTROL' => <<<'HTML'
<div class="section-title material-section-title">
    <svg class="material-section-icon" viewBox="0 0 24 24"
         fill="none" stroke="currentColor" stroke-width="1.8"
         stroke-linecap="round" stroke-linejoin="round"
         aria-hidden="true">
        <path d="M7 3h7l5 5v13H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z"/>
        <path d="M14 3v5h5"/>
        <path d="m9 15 2 2 4-4"/>
    </svg>
    <span>E. DOCUMENT CONTROL</span>
</div>
HTML,
];

$found = array_fill_keys(array_keys($replacements), 0);

$result = preg_replace_callback(
    '/<div\s+class=["\']section-title["\']\s*>(.*?)<\/div>/si',
    function (array $matches) use (&$found, $replacements): string {
        $heading = html_entity_decode(
            trim(strip_tags($matches[1])),
            ENT_QUOTES | ENT_HTML5,
            'UTF-8'
        );

        if (! array_key_exists($heading, $replacements)) {
            return $matches[0];
        }

        $found[$heading]++;

        return $replacements[$heading];
    },
    $content
);

foreach ($found as $heading => $count) {
    if ($count !== 1) {
        fwrite(
            STDERR,
            "ERROR: Header '{$heading}' ditemukan {$count} kali. File tidak diubah.\n"
        );
        exit(1);
    }
}

if ($result === null) {
    fwrite(STDERR, "ERROR: Gagal memproses markup.\n");
    exit(1);
}

if ($result === $content) {
    fwrite(STDERR, "ERROR: Tidak ada perubahan yang dihasilkan.\n");
    exit(1);
}

file_put_contents($file, $result);

echo "SUCCESS: Kedua header Preview berhasil diperbarui.\n";
echo "- Goods Issue & Recipient Confirmation\n";
echo "- Document Control\n";
