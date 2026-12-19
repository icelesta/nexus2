<?php

$detailFile = 'resources/views/filament/resources/store-requests/pages/store-request-items-table-view.blade.php';
$previewFile = 'resources/views/filament/resources/store-requests/pages/print-store-request.blade.php';

function replaceRegexOnce(
    string $content,
    string $pattern,
    callable $callback,
    string $label
): string {
    $result = preg_replace_callback($pattern, $callback, $content, 1, $count);

    if ($result === null || $count !== 1) {
        throw new RuntimeException(
            "{$label}: ditemukan " . ($count ?? 0) . " kali, seharusnya 1."
        );
    }

    return $result;
}

try {
    $detail = file_get_contents($detailFile);
    $preview = file_get_contents($previewFile);

    if ($detail === false || $preview === false) {
        throw new RuntimeException('Gagal membaca file Blade.');
    }

    // DETAIL: Header Qty On Hand setelah UOM.
    $detail = replaceRegexOnce(
        $detail,
        '~<th class="w-20 px-4 py-3 text-center">UOM</th>~',
        fn ($m) => $m[0] . "\n                        " .
            '<th class="w-32 px-4 py-3 text-right">Qty On Hand</th>',
        'Detail header'
    );

    // DETAIL: Sel Qty On Hand setelah UOM.
    $detail = replaceRegexOnce(
        $detail,
        '~<td class="px-4 py-3 text-center align-middle">\s*\{\{\s*\$item->uom\?->uom_code\s*\?\?\s*\$item->uom\?->uom_name\s*\?\?\s*\'-\'\s*\}\}\s*</td>~',
        fn ($m) => $m[0] . "\n" .
            '                            <td class="px-4 py-3 text-right align-middle tabular-nums">' . "\n" .
            '                                {{ $formatQty($item->qty_on_hand_snapshot) }}' . "\n" .
            '                            </td>',
        'Detail item cell'
    );

    $detail = replaceRegexOnce(
        $detail,
        '~<td colspan="9"(?=\s+class="px-6 px-6| class="px-6)~',
        fn ($m) => str_replace('colspan="9"', 'colspan="10"', $m[0]),
        'Detail empty state'
    );

    // PREVIEW: Header Qty On Hand setelah UOM.
    $preview = replaceRegexOnce(
        $preview,
        '~<th style="width:6%">UOM</th>~',
        fn ($m) => $m[0] . "\n            " .
            '<th style="width:10%">Qty On Hand</th>',
        'Preview header'
    );

    // PREVIEW: Sel Qty On Hand setelah UOM.
    $preview = replaceRegexOnce(
        $preview,
        '~<td class="center">\s*\{\{\s*\$item->uom\?->uom_code\s*\?\?\s*\'-\'\s*\}\}\s*</td>~',
        fn ($m) => $m[0] . "\n" .
            '                <td class="number">' . "\n" .
            "                    {{ number_format((float) \$item->qty_on_hand_snapshot, 0, ',', '.') }}" . "\n" .
            '                </td>',
        'Preview item cell'
    );

    $preview = replaceRegexOnce(
        $preview,
        '~<td colspan="7" class="center">No material items found\.</td>~',
        fn ($m) => str_replace('colspan="7"', 'colspan="8"', $m[0]),
        'Preview empty state'
    );

    // Simpan setelah seluruh validasi berhasil.
    $detailTemp = $detailFile . '.tmp';
    $previewTemp = $previewFile . '.tmp';

    if (file_put_contents($detailTemp, $detail) === false) {
        throw new RuntimeException('Gagal menyiapkan Detail.');
    }

    if (file_put_contents($previewTemp, $preview) === false) {
        @unlink($detailTemp);
        throw new RuntimeException('Gagal menyiapkan Preview.');
    }

    if (!rename($detailTemp, $detailFile)) {
        @unlink($detailTemp);
        @unlink($previewTemp);
        throw new RuntimeException('Gagal menyimpan Detail.');
    }

    if (!rename($previewTemp, $previewFile)) {
        @unlink($previewTemp);
        throw new RuntimeException('Detail tersimpan, Preview gagal disimpan.');
    }

    echo "SUCCESS: Qty On Hand Snapshot berhasil ditambahkan.\n";

} catch (Throwable $e) {
    fwrite(STDERR, "ERROR: {$e->getMessage()}\n");
    exit(1);
}
