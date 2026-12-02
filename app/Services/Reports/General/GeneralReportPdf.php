<?php

namespace App\Services\Reports\General;

use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;

/**
 * Renders the general report as a PDF (A4 landscape, right-to-left, Persian
 * app font), from the same section structure the Excel export uses.
 */
class GeneralReportPdf
{
    /**
     * @param  array<string, mixed>  $data  variables of pages.reports.general.pdf
     * @return string  the PDF file contents
     */
    public function render(array $data): string
    {
        $html = view('pages.reports.general.pdf', $data)->render();

        $mpdf = $this->makeMpdf();
        $mpdf->WriteHTML($html);

        return $mpdf->Output('', 'S');
    }

    private function makeMpdf(): Mpdf
    {
        $fontDirs = (new ConfigVariables())->getDefaults()['fontDir'];
        $fontData = (new FontVariables())->getDefaults()['fontdata'];

        return new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4-L',
            'directionality' => 'rtl',
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'margin_left' => 8,
            'margin_right' => 8,
            'margin_top' => 8,
            'margin_bottom' => 8,
            'fontDir' => array_merge($fontDirs, [public_path('assets/fonts')]),
            'fontdata' => $fontData + [
                'persian_font' => ['R' => 'mod_font.ttf'],
            ],
            'default_font' => 'persian_font',
        ]);
    }
}
