<?php

namespace App\Support;

class RecordCode
{
    /**
     * @var array<string, string>
     */
    private const PREFIXES = [
        'agencies' => 'AGY',
        'agent-applications' => 'AGT',
        'drivers' => 'DRV',
        'driver-applications' => 'DRA',
        'agreements' => 'LE',
        'arrears' => 'ARR',
        'clearance' => 'CLR',
        'contracts' => 'CTR',
        'handovers' => 'HD',
        'reconciliation' => 'REC',
        'support' => 'SUP',
        'support-requests' => 'SRQ',
        'installments' => 'INS',
        'payments' => 'PAY',
        'quotations' => 'QT',
        'sales-orders' => 'SO',
        'invoices' => 'INV',
        'users' => 'USR',
        'audit' => 'AUD',
    ];

    public static function for(string $module, int|string $id): string
    {
        $prefix = self::PREFIXES[$module] ?? strtoupper(substr($module, 0, 3));

        return $prefix.'-'.str_pad((string) $id, 6, '0', STR_PAD_LEFT);
    }
}
