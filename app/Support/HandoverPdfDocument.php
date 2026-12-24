<?php

namespace App\Support;

use Dompdf\Dompdf;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Throwable;

class HandoverPdfDocument
{
    /**
     * @param  array<string, mixed>  $handover
     */
    public static function download(array $handover): Response
    {
        $code = (string) ($handover['code'] ?? 'Handover');
        $filename = Str::slug($code).'.pdf';
        $fields = [
            'Handover date' => self::formatDate($handover['date'] ?? null),
            'Lease agreement' => $handover['lease_code'] ?? null,
            'Vehicle' => $handover['vehicle'] ?? null,
            'Driver' => $handover['driver'] ?? null,
            'Site' => $handover['site'] ?? null,
            'Received by' => $handover['receiver'] ?? null,
            'Vehicle condition' => $handover['condition'] ?? null,
            'Odometer' => isset($handover['odometer']) ? number_format((float) $handover['odometer']).' km' : null,
            'Battery level' => isset($handover['battery']) ? (string) $handover['battery'].'%' : null,
            'Keys issued' => $handover['keys'] ?? null,
            'Charger serial' => $handover['charger'] ?? null,
            'Checklist' => $handover['checklist'] ?? null,
        ];
        $notes = trim((string) ($handover['notes'] ?? ''));
        $status = ucfirst((string) ($handover['status'] ?? 'draft'));

        if (! class_exists(Dompdf::class)) {
            $lines = ['KasiEV | ENERSCI', 'VEHICLE HANDOVER REPORT', '', 'Reference: '.$code, 'Status: '.$status];
            foreach ($fields as $label => $value) {
                $lines[] = $label.': '.(is_scalar($value) ? (string) $value : '—');
            }
            if ($notes !== '') {
                $lines[] = 'Notes: '.$notes;
            }

            return SimplePdfDocument::download($filename, $lines);
        }

        $escape = static fn (mixed $value): string => htmlspecialchars((string) ($value ?? '—'), ENT_QUOTES, 'UTF-8');
        $detailsHtml = '';
        foreach ($fields as $label => $value) {
            $detailsHtml .= '<tr><th>'.$escape($label).'</th><td>'.$escape($value).'</td></tr>';
        }

        $auditHtml = '';
        foreach (($handover['audit'] ?? []) as $event) {
            if (! is_array($event)) {
                continue;
            }
            $action = trim(str_replace(['.', '_'], ' ', (string) ($event['action'] ?? 'Update')));
            $auditHtml .= '<tr><td>'.$escape(self::formatDateTime($event['date'] ?? null)).'</td>'
                .'<td>'.$escape($event['actor'] ?? null).'</td><td>'.$escape(ucfirst($action)).'</td>'
                .'<td>'.$escape($event['notes'] ?? null).'</td></tr>';
        }

        $notesHtml = $notes === '' ? '' : '<section><h2>Notes</h2><p>'.nl2br($escape($notes)).'</p></section>';
        $auditSection = $auditHtml === '' ? '' : '<section><h2>Record history</h2><table><thead><tr><th>Date</th><th>Updated by</th><th>Activity</th><th>Notes</th></tr></thead><tbody>'.$auditHtml.'</tbody></table></section>';
        $html = '<!doctype html><html><head><meta charset="utf-8"><style>'
            .'@page{margin:36px 42px}body{font-family:DejaVu Sans,sans-serif;color:#20334c;font-size:10.5px;line-height:1.5}'
            .'.brand{font-size:19px;font-weight:bold;color:#172942;letter-spacing:.5px}.accent{color:#367b79}'
            .'.subtitle{font-size:9px;color:#687b90;text-transform:uppercase;letter-spacing:1px;margin-top:2px}'
            .'.top{border-bottom:3px solid #367b79;padding-bottom:12px;margin-bottom:20px}'
            .'h1{font-size:19px;color:#172942;margin:18px 0 4px}.meta{color:#62768c;font-size:10px}'
            .'.pill{display:inline-block;background:#edf5ee;color:#35643c;padding:3px 9px;border-radius:10px;font-size:9px;font-weight:bold;margin-top:9px}'
            .'section{margin-top:18px}h2{font-size:11px;color:#244e77;border-bottom:1px solid #d8e2ed;padding-bottom:6px;margin:0 0 8px}'
            .'table{width:100%;border-collapse:collapse}th,td{border:1px solid #d8e2ed;padding:7px 9px;text-align:left;vertical-align:top}'
            .'thead th{background:#eef4fa;color:#244e77;font-size:9px;text-transform:uppercase;letter-spacing:.3px}'
            .'.details th{background:#f6f8fa;color:#60758c;width:31%;font-weight:bold}.details td{color:#20334c}'
            .'p{white-space:pre-wrap}.footer{border-top:1px solid #d8e2ed;margin-top:24px;padding-top:8px;color:#7b8998;font-size:8px}'
            .'</style></head><body><div class="top"><div class="brand">KASI<span class="accent">EV</span></div>'
            .'<div class="subtitle">ENERSCI · Vehicle and lease operations</div></div>'
            .'<h1>Vehicle handover report</h1><div class="meta">Reference: '.$escape($code).'</div>'
            .'<div class="pill">'.$escape($status).'</div>'
            .'<section class="section"><h2>Handover details</h2><table class="details">'.$detailsHtml.'</table></section>'
            .$notesHtml.$auditSection
            .'<div class="footer">Generated '.now('Africa/Dar_es_Salaam')->format('d M Y, H:i').' · KasiEV</div>'
            .'</body></html>';

        $dompdf = new Dompdf(['isRemoteEnabled' => false]);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    private static function formatDate(mixed $value): string
    {
        if (! $value) {
            return '—';
        }

        try {
            return Carbon::parse($value)->timezone('Africa/Dar_es_Salaam')->format('d-M-Y');
        } catch (Throwable) {
            return (string) $value;
        }
    }

    private static function formatDateTime(mixed $value): string
    {
        if (! $value) {
            return '—';
        }

        try {
            return Carbon::parse($value, 'UTC')->timezone('Africa/Dar_es_Salaam')->format('d-M-Y H:i');
        } catch (Throwable) {
            return (string) $value;
        }
    }
}
