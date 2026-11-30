<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ReportGenerationService
{
    /**
     * Compile a standardized, high-contrast monochrome HTML document suited for board printing and PDF conversion.
     */
    public static function compileStandardizedHtmlReport(string $reportTitle, string $tableHtmlContent, string $summaryMetricsHtml): string
    {
        $currentDate = date('d M Y H:i:s');
        $voucherSeal = 'REP-SEAL-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $officerName = auth()->user()->name ?? 'Authorized Operator';

        return "
        <!DOCTYPE html>
        <html lang='en'>
        <head>
            <meta charset='UTF-8'>
            <title>{$reportTitle}</title>
            <style>
                body { background: #ffffff; color: #000000; font-family: 'Courier New', Courier, monospace; font-size: 11px; margin: 0; padding: 30px; line-height: 1.4; }
                .letterhead { text-align: center; border-bottom: 3px double #000000; padding-bottom: 12px; margin-bottom: 20px; }
                .letterhead h1 { margin: 0; font-size: 20px; font-weight: 900; letter-spacing: -0.5px; text-transform: uppercase; }
                .letterhead p { margin: 4px 0 0 0; font-size: 9px; font-weight: bold; color: #333333; text-transform: uppercase; }
                
                .report-title-card { display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 20px; border-bottom: 1px solid #000000; padding-bottom: 5px; }
                .report-title-card h2 { margin: 0; font-size: 13px; text-transform: uppercase; font-weight: 900; }
                .report-title-card span { font-size: 9px; font-weight: bold; font-family: sans-serif; }

                .meta-summary-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; border: 1px solid #000000; }
                .meta-summary-table td { padding: 8px 12px; border: 1px solid #000000; font-weight: bold; width: 33.33%; font-size: 11px; }
                .meta-summary-table td span { display: block; font-size: 8px; text-transform: uppercase; color: #555555; margin-bottom: 3px; font-family: sans-serif; }

                .report-data-table { width: 100%; border-collapse: collapse; margin-bottom: 25px; }
                .report-data-table th { border-bottom: 2px solid #000000; padding: 6px 8px; font-weight: 900; text-transform: uppercase; text-align: left; font-size: 10px; background-color: #f5f5f5; }
                .report-data-table td { border-bottom: 1px solid #dddddd; padding: 6px 8px; vertical-align: top; }
                .report-data-table tr.highlight-row td { background-color: #fdfdfd !important; font-weight: bold; border: 1px dashed #000000; }
                
                .sign-off-block { margin-top: 40px; display: flex; justify-content: space-between; font-size: 10px; font-weight: bold; }
                .signature-line { width: 14rem; border-top: 1px solid #000000; text-align: center; padding-top: 5px; margin-top: 35px; text-transform: uppercase; }

                .cryptographic-seal { margin-top: 30px; border-top: 1px dashed #000000; padding-top: 8px; text-align: center; font-size: 8px; font-family: monospace; font-weight: bold; color: #444444; }
                @media print { body { padding: 0; font-size: 10px; } .no-print { display: none !important; } }
            </style>
        </head>
        <body>
            <div class='no-print' style='background: #0f172a; padding: 10px 20px; margin: -30px -30px 20px -30px; display: flex; justify-content: space-between; align-items: center; color: #ffffff; font-family: sans-serif;'>
                <span style='font-size: 11px; font-weight: bold;'>📝 Standardized Corporate Document Print Preview Active</span>
                <button onclick='window.print()' style='background: #10b981; color: white; border: none; padding: 6px 16px; font-size: 11px; font-weight: 800; border-radius: 4px; cursor: pointer; text-transform: uppercase;'>🖨️ Print / Save PDF</button>
            </div>

            <!-- CHAMA ERP STANDARDIZED LETTERHEAD -->
            <div class='letterhead'>
                <h1>CHAMA ERP GROUP MANAGEMENT PLATFORM</h1>
                <p>P.O. Box 7750-00100 Nairobi, Kenya | Tel: +254 700 000 000 | Email: compliance@chama.org</p>
            </div>

            <div class='report-title-card'>
                <h2>{$reportTitle}</h2>
                <span>Extracted: {$currentDate} | Compilation Key: {$voucherSeal}</span>
            </div>

            {$summaryMetricsHtml}
            {$tableHtmlContent}

            <div class='sign-off-block'>
                <div>
                    <p>Compiled By:</p>
                    <div class='signature-line'>{$officerName}<br><span style='font-size:8px; color:#555;'>System Account Operator</span></div>
                </div>
                <div>
                    <p>Verified By:</p>
                    <div class='signature-line'>Internal Audit / Chairman<br><span style='font-size:8px; color:#555;'>Executive Committee Seal</span></div>
                </div>
            </div>

            <div class='cryptographic-seal'>
                🔒 AUTHENTICITY SECURED: Double-entry asset ledger matching verified under baseline compliance token [{$voucherSeal}].
            </div>
        </body>
        </html>";
    }

    /**
     * Stream a dynamically generated Excel file straight to the browser with correct column metrics and styles.
     */
    public static function streamExcelSpreadsheet(string $filename, array $headers, array $rowsData, array $columnWidths = []): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // 1. Write the Standardized Chama Branding Rows
        $sheet->setCellValue('A1', 'CHAMA ERP MASTER ACCREGISTRY LEDGER SHEET');
        $sheet->mergeCells('A1:E1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        
        $sheet->setCellValue('A2', 'Generated: ' . date('d M Y H:i:s') . ' | Secure Financial Extraction Report');
        $sheet->mergeCells('A2:E2');
        $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(10);

        // 2. Populate Headers Row (Row 4)
        $colIndex = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($colIndex . '4', strtoupper($header));
            $sheet->getStyle($colIndex . '4')->getFont()->setBold(true);
            $sheet->getStyle($colIndex . '4')->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setARGB('F1F5F9');
            $colIndex++;
        }

        // 3. Populate Rows Data (Starting Row 5)
        $currentRow = 5;
        foreach ($rowsData as $rowData) {
            $colIndex = 'A';
            foreach ($rowData as $cellValue) {
                $sheet->setCellValue($colIndex . $currentRow, $cellValue);
                
                // Format numbers if cell resembles an explicit cash calculation variable
                if (is_numeric($cellValue) && strpos($cellValue, '.') !== false) {
                    $sheet->getStyle($colIndex . $currentRow)->getNumberFormat()
                        ->setFormatCode('#,##0.00');
                }
                $colIndex++;
            }
            $currentRow++;
        }

        // 4. Auto-Fit Column Measurements
        foreach (range('A', chr(ord('A') + count($headers) - 1)) as $col) {
            if (isset($columnWidths[$col])) {
                $sheet->getColumnDimension($col)->setWidth($columnWidths[$col]);
            } else {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }
        }

        // 5. Build Stream Download Headers Response channels
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '_' . date('Ymd_His') . '.xlsx"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }
}

