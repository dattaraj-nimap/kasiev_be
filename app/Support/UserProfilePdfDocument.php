<?php

namespace App\Support;

use Dompdf\Dompdf;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class UserProfilePdfDocument
{
    /**
     * @param array{
     *     name: string,
     *     role: string,
     *     status: string,
     *     sections: list<array{title: string, fields: list<array{label: string, value: string}>}>,
     *     notes?: string|null
     * } $profile
     */
    public static function download(array $profile): Response
    {
        $filename = 'user-profile-'.Str::slug($profile['name'] ?: 'user').'.pdf';
        $fallbackLines = [
            'KasiEV | ENERSCI',
            'USER PROFILE',
            '',
            'Name: '.$profile['name'],
            'Role: '.$profile['role'],
            'Status: '.$profile['status'],
        ];
        foreach ($profile['sections'] as $section) {
            $fallbackLines[] = '';
            $fallbackLines[] = strtoupper($section['title']);
            foreach ($section['fields'] as $field) {
                $fallbackLines[] = $field['label'].': '.$field['value'];
            }
        }
        if (! empty($profile['notes'])) {
            $fallbackLines[] = '';
            $fallbackLines[] = 'NOTES';
            $fallbackLines[] = $profile['notes'];
        }

        if (! class_exists(Dompdf::class)) {
            return SimplePdfDocument::download($filename, $fallbackLines);
        }

        $escape = static fn (mixed $value): string => htmlspecialchars((string) ($value ?? '—'), ENT_QUOTES, 'UTF-8');
        $sectionsHtml = '';
        foreach ($profile['sections'] as $section) {
            $fieldsHtml = '';
            foreach ($section['fields'] as $field) {
                $fieldsHtml .= '<div class="field"><span class="label">'.$escape($field['label']).'</span><span class="value">'.$escape($field['value']).'</span></div>';
            }
            $sectionsHtml .= '<section><h2>'.$escape($section['title']).'</h2><div class="fields">'.$fieldsHtml.'</div></section>';
        }
        $notesHtml = ! empty($profile['notes'])
            ? '<section><h2>Notes</h2><p class="notes">'.$escape($profile['notes']).'</p></section>'
            : '';

        $html = '<!doctype html><html><head><meta charset="utf-8"><style>
            @page { margin: 34px 38px; }
            body { color: #20334c; font-family: Helvetica, Arial, sans-serif; font-size: 11px; line-height: 1.45; }
            .topline { color: #147c7b; font-size: 10px; font-weight: bold; letter-spacing: 1.8px; text-transform: uppercase; }
            h1 { color: #142940; font-size: 25px; margin: 8px 0 4px; }
            .subtitle { color: #667b91; font-size: 10px; margin-bottom: 20px; }
            .summary { background: #f1f6f8; border-left: 4px solid #14817e; margin-bottom: 20px; padding: 12px 14px; }
            .summary-name { color: #142940; font-size: 15px; font-weight: bold; }
            .summary-role { color: #52677d; margin-top: 3px; }
            .status { color: #27603d; font-size: 9px; font-weight: bold; margin-top: 7px; text-transform: uppercase; }
            section { border: 1px solid #dce5ec; border-radius: 5px; margin: 0 0 14px; page-break-inside: avoid; }
            h2 { background: #f6f8fa; border-bottom: 1px solid #dce5ec; color: #294763; font-size: 10px; letter-spacing: .6px; margin: 0; padding: 8px 10px; text-transform: uppercase; }
            .fields { padding: 4px 10px; }
            .field { border-bottom: 1px solid #edf1f4; overflow: hidden; padding: 7px 0; }
            .field:last-child { border-bottom: 0; }
            .label { color: #718399; display: inline-block; font-size: 9px; width: 34%; }
            .value { color: #1e334a; display: inline-block; font-weight: bold; width: 64%; }
            .notes { margin: 10px; white-space: pre-wrap; }
            .footer { border-top: 1px solid #dce5ec; color: #8190a0; font-size: 8px; margin-top: 22px; padding-top: 8px; }
        </style></head><body>
            <div class="topline">KasiEV · ENERSCI</div>
            <h1>User profile</h1>
            <div class="subtitle">Account details and workspace information</div>
            <div class="summary"><div class="summary-name">'.$escape($profile['name']).'</div><div class="summary-role">'.$escape($profile['role']).'</div><div class="status">'.$escape($profile['status']).'</div></div>'
            .$sectionsHtml.$notesHtml
            .'<div class="footer">Confidential · Generated '.now()->format('d M Y, H:i').'</div>
        </body></html>';

        $dompdf = new Dompdf(['isRemoteEnabled' => false]);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
