<?php

namespace App\Services;

use Smalot\PdfParser\Parser;
use Throwable;

class PdfPageCounterService
{
    /**
     * Count pages for an uploaded print file.
     *
     * @return array{pages: int, estimated: bool}
     */
    public function count(string $absolutePath, ?string $extension = null, ?string $mimeType = null): array
    {
        $ext = strtolower((string) ($extension ?: pathinfo($absolutePath, PATHINFO_EXTENSION)));
        $mime = strtolower((string) $mimeType);

        if ($ext === 'pdf' || $mime === 'application/pdf') {
            return $this->countPdfPages($absolutePath);
        }

        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp'], true) || str_starts_with($mime, 'image/')) {
            return ['pages' => 1, 'estimated' => false];
        }

        // Office documents (DOCX, XLSX, PPTX) cannot be accurately paginated without LibreOffice; flag as estimated.
        return ['pages' => 1, 'estimated' => true];
    }

    /**
     * @return array{pages: int, estimated: bool}
     */
    protected function countPdfPages(string $absolutePath): array
    {
        try {
            $parser = new Parser();
            $pdf = $parser->parseFile($absolutePath);
            $pages = count($pdf->getPages());
            if ($pages > 0) {
                return ['pages' => $pages, 'estimated' => false];
            }
        } catch (Throwable) {
            // Fall through to lightweight regex inspection
        }

        try {
            $content = @file_get_contents($absolutePath);
            if ($content !== false && preg_match_all('/\/Type\s*\/Page[^s]/i', $content, $matches)) {
                $count = count($matches[0]);
                if ($count > 0) {
                    return ['pages' => $count, 'estimated' => true];
                }
            }
        } catch (Throwable) {
            // Ignore read failure
        }

        return ['pages' => 1, 'estimated' => true];
    }
}
