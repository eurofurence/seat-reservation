<?php

// Renders seating_card.png into a single-page A4-L PDF (seating_card_frame.pdf), which the
// seating-cards export stamps on every page as a shared background template. Re-run whenever
// seating_card.png changes - via the generate-frame-pdf.sh launcher, or the project's PHP.

use Illuminate\Contracts\Console\Kernel;
use Mpdf\Mpdf;
use setasign\Fpdi\PdfParser\PdfParser;
use setasign\Fpdi\PdfParser\StreamReader;
use setasign\Fpdi\PdfParser\Type\PdfDictionary;
use setasign\Fpdi\PdfParser\Type\PdfString;
use setasign\Fpdi\PdfParser\Type\PdfType;

$projectRoot = dirname(__DIR__, 3);
require $projectRoot.'/vendor/autoload.php';
$app = require $projectRoot.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$png = resource_path('assets/images/seating_card.png');
$out = resource_path('assets/images/seating_card_frame.pdf');
$force = in_array('--force', $argv, true);

if (! is_file($png)) {
    fwrite(STDERR, "Source image not found: $png\n");
    exit(1);
}

// mPDF stamps a fresh date and document ID each run, so the bytes change even when the source
// hasn't - a spurious git diff. Skip regenerating while the recorded source hash still matches.
$sourceHash = hash_file('sha256', $png);

if (! $force && is_file($out) && readSourceHash($out) === $sourceHash) {
    printf("Up to date, %s unchanged.\n", basename($out));
    exit(0);
}

[$imw, $imh] = getimagesize($png);

// Fit and center inside the A4-L page (297 x 210 mm), preserving aspect ratio.
$pageW = 297;
$pageH = 210;
$scale = min($pageW / $imw, $pageH / $imh);
$w = $imw * $scale;
$h = $imh * $scale;
$x = ($pageW - $w) / 2;
$y = ($pageH - $h) / 2;

$mpdf = new Mpdf([
    'format' => 'A4-L',
    'margin_left' => 0,
    'margin_right' => 0,
    'margin_top' => 0,
    'margin_bottom' => 0,
    'margin_header' => 0,
    'margin_footer' => 0,
]);

$mpdf->AddCustomProperty('SourceHash', $sourceHash);

// Open the page first so Image() draws into the page stream instead of leaking the draw
// operator ahead of the PDF header.
$mpdf->WriteHTML('<body></body>');
$mpdf->Image($png, $x, $y, $w, $h, 'png', '', true, false);
$mpdf->Output($out, 'F');

printf("Wrote %s (%d KB)\n", basename($out), round(filesize($out) / 1024));

/**
 * Reads the SourceHash from the PDF's /Info dictionary via FPDI's parser (bundled with mPDF),
 * resolving it through the xref instead of scanning the file. mPDF writes Info values as
 * UTF-16BE, so the BOM and null bytes are stripped.
 */
function readSourceHash(string $file): ?string
{
    try {
        $parser = new PdfParser(StreamReader::createByFile($file));
        $info = PdfType::resolve(PdfDictionary::get($parser->getCrossReference()->getTrailer(), 'Info'), $parser);
        $hash = PdfDictionary::get($info, 'SourceHash');

        if (! $hash instanceof PdfString) {
            return null;
        }

        $value = str_replace(["\xFE\xFF", "\x00"], '', $hash->value);

        return $value !== '' ? $value : null;
    } catch (Throwable) {
        return null;
    }
}
