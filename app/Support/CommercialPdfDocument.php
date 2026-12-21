<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Http\Response;

class CommercialPdfDocument
{
    /**
     * @param array{
     *   filename: string,
     *   doc_title: string,
     *   doc_number: string,
     *   status?: string|null,
     *   org_name?: string|null,
     *   org_sub?: string|null,
     *   customer_name?: string|null,
     *   customer_sub?: string|null,
     *   meta_left?: list<array{0: string, 1: string}>,
     *   meta_right?: list<array{0: string, 1: string}>,
     *   items?: list<array{name: string, model: string, quantity: int|float, unit_price: float, line_total: float}>,
     *   subtotal: float,
     *   discount_amount: float,
     *   tax_rate: float,
     *   tax_amount: float,
     *   total_amount: float,
     *   notes?: string|null,
     *   terms?: list<string>,
     *   fallback_lines?: list<string>
     * } $payload
     */
    public static function download(array $payload): Response
    {
        $filename = $payload['filename'] ?? 'document.pdf';

        if (! class_exists(\Dompdf\Dompdf::class)) {
            return SimplePdfDocument::download($filename, $payload['fallback_lines'] ?? [
                $payload['doc_title'] ?? 'Document',
                'Number: ' . ($payload['doc_number'] ?? '-'),
                'Total: TZS ' . number_format((float) ($payload['total_amount'] ?? 0), 2),
            ]);
        }

        $html = self::renderHtml($payload);
        $dompdf = new \Dompdf\Dompdf(['isRemoteEnabled' => false]);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
        ]);
    }

    public static function formatDate(mixed $date): string
    {
        if ($date instanceof CarbonInterface) {
            return $date->format('d-M-Y');
        }
        $str = trim((string) ($date ?? ''));
        if ($str === '') {
            return '-';
        }
        $ts = strtotime($str);

        return $ts !== false ? date('d-M-Y', $ts) : $str;
    }

    private static function renderHtml(array $p): string
    {
        $esc = fn (mixed $v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
        $money = fn (mixed $v): string => number_format((float) ($v ?? 0), 2);

        $orgName = $p['org_name'] ?? 'ENERSCI Ltd';
        $orgSub = $p['org_sub'] ?? 'KasiEV · Tanzania · TZS';
        $docTitle = strtoupper((string) ($p['doc_title'] ?? 'DOCUMENT'));
        $status = strtoupper((string) ($p['status'] ?? ''));

        $metaLeft = $p['meta_left'] ?? [];
        $metaRight = $p['meta_right'] ?? [];
        $rowCount = max(count($metaLeft), count($metaRight));
        $metaRowsHtml = '';
        for ($i = 0; $i < $rowCount; $i++) {
            $l = $metaLeft[$i] ?? ['', ''];
            $r = $metaRight[$i] ?? ['', ''];
            $metaRowsHtml .= '<tr>'
                . '<td class="meta-lbl">' . $esc($l[0]) . '</td>'
                . '<td class="meta-sep">' . ($l[0] !== '' ? ':' : '') . '</td>'
                . '<td class="meta-val">' . $esc($l[1] !== '' ? $l[1] : ($l[0] !== '' ? '-' : '')) . '</td>'
                . '<td class="meta-lbl">' . $esc($r[0]) . '</td>'
                . '<td class="meta-sep">' . ($r[0] !== '' ? ':' : '') . '</td>'
                . '<td class="meta-val">' . $esc($r[1] !== '' ? $r[1] : ($r[0] !== '' ? '-' : '')) . '</td>'
                . '</tr>';
        }

        $showSpecs = ! empty($p['show_specs']);
        $items = $p['items'] ?? [];
        $itemsHtml = '';
        if ($items === []) {
            $colspan = $showSpecs ? 10 : 5;
            $itemsHtml = '<tr><td colspan="' . $colspan . '" style="text-align:center;color:#5b6d82;padding:10px;">No line items added.</td></tr>';
        } else {
            foreach ($items as $idx => $it) {
                if ($showSpecs) {
                    $itemsHtml .= '<tr>'
                        . '<td style="text-align:center;">' . ($idx + 1) . '</td>'
                        . '<td><strong>' . $esc($it['name'] ?: $it['model']) . '</strong></td>'
                        . '<td>' . $esc($it['model'] ?: '-') . '</td>'
                        . '<td>' . $esc($it['category'] ?: '-') . '</td>'
                        . '<td>' . $esc($it['vin'] ?: '-') . '</td>'
                        . '<td>' . $esc($it['registration_number'] ?: '-') . '</td>'
                        . '<td>' . $esc($it['color'] ?: '-') . '</td>'
                        . '<td>' . $esc($it['battery_serial'] ?: '-') . '</td>'
                        . '<td style="text-align:right;">' . $money($it['unit_price']) . '</td>'
                        . '<td style="text-align:right;"><strong>' . $money($it['line_total']) . '</strong></td>'
                        . '</tr>';
                } else {
                    $itemsHtml .= '<tr>'
                        . '<td style="text-align:center;">' . ($idx + 1) . '</td>'
                        . '<td><strong>' . $esc($it['name'] ?: $it['model']) . '</strong></td>'
                        . '<td>' . $esc($it['model'] ?: '-') . '</td>'
                        . '<td style="text-align:right;">' . $money($it['unit_price']) . '</td>'
                        . '<td style="text-align:right;"><strong>' . $money($it['line_total']) . '</strong></td>'
                        . '</tr>';
                }
            }
        }

        $terms = array_values(array_filter(array_map('trim', $p['terms'] ?? [])));
        $termsHtml = '';
        if ($terms === []) {
            $termsHtml = '<tr><td colspan="2" style="text-align:center;color:#5b6d82;">No commercial terms specified.</td></tr>';
        } else {
            foreach ($terms as $idx => $term) {
                $cleanTerm = str_contains($term, '_') ? ucfirst(str_replace('_', ' ', $term)) : $term;
                $termsHtml .= '<tr>'
                    . '<td style="text-align:center;width:36px;">' . ($idx + 1) . '</td>'
                    . '<td>' . $esc($cleanTerm) . '</td>'
                    . '</tr>';
            }
        }

        $subtotal = (float) ($p['subtotal'] ?? 0);
        $discount = (float) ($p['discount_amount'] ?? 0);
        $taxable = max(0.0, $subtotal - $discount);
        $taxRate = (float) ($p['tax_rate'] ?? 0);
        $taxAmount = (float) ($p['tax_amount'] ?? 0);
        $totalAmount = (float) ($p['total_amount'] ?? 0);
        $notes = trim((string) ($p['notes'] ?? ''));

        return '<!doctype html><html><head><meta charset="utf-8"><style>'
            . 'body{font-family:DejaVu Sans,sans-serif;font-size:10.5px;color:#172942;margin:16px;}'
            . '.outer{border:1.5px solid #172942;padding:10px;}'
            . 'table{width:100%;border-collapse:collapse;}'
            . '.hdr td{border:1px solid #244e77;padding:8px 10px;vertical-align:middle;}'
            . '.brand{font-size:17px;font-weight:bold;color:#172942;letter-spacing:0.4px;}'
            . '.brand-accent{color:#367b79;}'
            . '.brand-sub{font-size:8.5px;color:#5b6d82;text-transform:uppercase;letter-spacing:0.6px;margin-top:2px;}'
            . '.org-name{font-size:13px;font-weight:bold;color:#244e77;text-align:right;}'
            . '.org-sub{font-size:9.5px;color:#5b6d82;text-align:right;margin-top:2px;}'
            . '.status-pill{display:inline-block;margin-top:4px;padding:2px 7px;border:1px solid #367b79;color:#367b79;font-size:8.5px;font-weight:bold;border-radius:3px;}'
            . '.meta-box{border:1px solid #244e77;padding:8px 10px;margin-top:8px;}'
            . '.doc-title{text-align:center;font-size:13.5px;font-weight:bold;color:#172942;text-decoration:underline;letter-spacing:0.8px;margin-bottom:8px;}'
            . '.meta-tbl{table-layout:fixed;width:100%;}'
            . '.meta-tbl td{border:0;padding:2.5px 4px;font-size:10px;vertical-align:top;word-wrap:break-word;}'
            . '.meta-lbl{font-weight:bold;width:15%;color:#172942;white-space:nowrap;}'
            . '.meta-sep{width:2%;font-weight:bold;color:#244e77;text-align:center;}'
            . '.meta-val{width:33%;color:#24364d;}'
            . '.items-tbl{margin-top:8px;}'
            . '.items-tbl th,.items-tbl td{border:1px solid #244e77;padding:5px 6px;font-size:10px;vertical-align:top;}'
            . '.items-tbl th{background:#eef4fa;color:#172942;font-weight:bold;text-align:left;}'
            . '.tot-tbl{margin-top:8px;}'
            . '.tot-tbl td{border:1px solid #244e77;padding:4px 8px;font-size:10px;}'
            . '.tot-lbl{text-align:right;font-weight:bold;width:76%;color:#24364d;}'
            . '.tot-val{text-align:right;font-weight:bold;width:24%;color:#172942;}'
            . '.tot-grand td{background:#eef4fa;font-size:11px;color:#172942;}'
            . '.words-box{border:1px solid #cfd9e4;background:#f7fafd;padding:6px 8px;margin-top:8px;font-size:10px;color:#172942;}'
            . '.note-box{border:1px solid #244e77;margin-top:8px;}'
            . '.note-hdr{background:#eef4fa;border-bottom:1px solid #244e77;padding:4px 8px;font-weight:bold;font-size:10px;color:#172942;}'
            . '.note-body{padding:6px 8px;font-size:10px;color:#24364d;}'
            . '.terms-title{font-weight:bold;font-size:10px;color:#172942;margin:10px 0 4px;}'
            . '.terms-tbl th,.terms-tbl td{border:1px solid #244e77;padding:4px 6px;font-size:9.5px;vertical-align:top;}'
            . '.terms-tbl th{background:#eef4fa;color:#172942;text-align:left;}'
            . '.sig-box{margin-top:18px;font-size:10px;color:#172942;}'
            . '.sig-role{margin-top:26px;font-weight:bold;color:#244e77;}'
            . '</style></head><body><div class="outer">'
            . '<table class="hdr"><tr>'
            . '<td style="width:45%;"><div class="brand">KASI<span class="brand-accent">EV</span></div><div class="brand-sub">Electric Fleet &amp; Lease Operations</div></td>'
            . '<td style="width:55%;"><div class="org-name">' . $esc($orgName) . '</div>'
            . '<div class="org-sub">' . $esc($orgSub) . '</div>'
            . ($status !== '' ? '<div style="text-align:right;"><span class="status-pill">' . $esc($status) . '</span></div>' : '')
            . '</td></tr></table>'
            . '<div class="meta-box"><div class="doc-title">' . $esc($docTitle) . '</div>'
            . '<table class="meta-tbl">' . $metaRowsHtml . '</table></div>'
            . ($showSpecs
                ? '<table class="items-tbl" style="font-size:8.5px;"><thead><tr>'
                    . '<th style="width:24px;text-align:center;">Sr.</th>'
                    . '<th>Vehicle</th>'
                    . '<th>Model</th>'
                    . '<th>Category</th>'
                    . '<th>Chassis / VIN</th>'
                    . '<th>Plate No</th>'
                    . '<th>Color</th>'
                    . '<th>Battery Serial</th>'
                    . '<th style="text-align:right;">Unit Price</th>'
                    . '<th style="text-align:right;">Amount</th>'
                    . '</tr></thead><tbody>' . $itemsHtml . '</tbody></table>'
                : '<table class="items-tbl"><thead><tr>'
                    . '<th style="width:32px;text-align:center;">Sr.</th>'
                    . '<th>Item / Description</th>'
                    . '<th style="width:140px;">Model</th>'
                    . '<th style="text-align:right;width:110px;">Unit Price (TZS)</th>'
                    . '<th style="text-align:right;width:115px;">Amount (TZS)</th>'
                    . '</tr></thead><tbody>' . $itemsHtml . '</tbody></table>')
            . '<table class="tot-tbl">'
            . '<tr><td class="tot-lbl">SUBTOTAL (TZS)</td><td class="tot-val">' . $money($subtotal) . '</td></tr>'
            . '<tr><td class="tot-lbl">DISCOUNT (TZS)</td><td class="tot-val">- ' . $money($discount) . '</td></tr>'
            . '<tr><td class="tot-lbl">TAXABLE AMOUNT (TZS)</td><td class="tot-val">' . $money($taxable) . '</td></tr>'
            . '<tr><td class="tot-lbl">TAX (' . $esc(rtrim(rtrim(number_format($taxRate, 2), '0'), '.')) . '%)</td><td class="tot-val">' . $money($taxAmount) . '</td></tr>'
            . '<tr class="tot-grand"><td class="tot-lbl">GRAND TOTAL (TZS)</td><td class="tot-val">' . $money($totalAmount) . '</td></tr>'
            . '</table>'
            . '<div class="words-box"><strong>Amount in Words:</strong> ' . $esc(self::amountInWords($totalAmount)) . '</div>'
            . ($notes !== '' ? '<div class="note-box"><div class="note-hdr">NOTES:</div><div class="note-body">' . nl2br($esc($notes)) . '</div></div>' : '')
            . '<div class="terms-title">COMMERCIAL TERMS:</div>'
            . '<table class="terms-tbl"><thead><tr><th style="width:36px;text-align:center;">Sr.</th><th>Term Description</th></tr></thead><tbody>' . $termsHtml . '</tbody></table>'
            . '<div class="sig-box">Sincerely Yours,<div class="sig-role">(Authorized Signatory · ' . $esc($orgName) . ')</div></div>'
            . '</div></body></html>';
    }

    private static function amountInWords(float $amount): string
    {
        $whole = (int) floor(max(0, $amount));
        if ($whole === 0) {
            return 'Tanzanian Shillings Zero Only';
        }

        $ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine',
            'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
        $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

        $convertChunk = function (int $n) use ($ones, $tens): string {
            $out = [];
            if ($n >= 100) {
                $out[] = $ones[(int) floor($n / 100)] . ' Hundred';
                $n %= 100;
            }
            if ($n >= 20) {
                $out[] = $tens[(int) floor($n / 10)];
                $n %= 10;
            }
            if ($n > 0) {
                $out[] = $ones[$n];
            }

            return implode(' ', $out);
        };

        $scales = ['', 'Thousand', 'Million', 'Billion'];
        $parts = [];
        $scaleIdx = 0;
        while ($whole > 0) {
            $chunk = $whole % 1000;
            if ($chunk > 0) {
                $chunkWords = $convertChunk($chunk);
                $parts[] = trim($chunkWords . ' ' . ($scales[$scaleIdx] ?? ''));
            }
            $whole = (int) floor($whole / 1000);
            $scaleIdx++;
        }

        return 'Tanzanian Shillings ' . implode(' ', array_reverse($parts)) . ' Only';
    }
}

