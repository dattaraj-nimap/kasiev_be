<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class WorkspaceApiDemoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $lease = DB::table('leases')->orderBy('id')->first();
        if (! $lease) {
            throw new RuntimeException('Seed a lease before running WorkspaceApiDemoSeeder.');
        }

        $agency = DB::table('agencies')->where('organisation_id', $lease->organisation_id)->where('id', $lease->agency_id)->first();
        $application = DB::table('applications')->where('organisation_id', $agency->organisation_id)->where('type', 'agent')->where('agency_id', $agency->id)->orderBy('id')->first();
        $payment = DB::table('payments')->where('organisation_id', $agency->organisation_id)->where('agency_id', $agency->id)->orderBy('id')->first();
        if (! $lease || ! $application || ! $payment) {
            throw new RuntimeException('An agency lease, its approved agent application, and a payment are required before running WorkspaceApiDemoSeeder.');
        }

        $now = now();
        DB::transaction(function () use ($agency, $lease, $application, $payment, $now): void {
            DB::table('arrears_records')->updateOrInsert(['organisation_id' => $agency->organisation_id, 'agency_id' => $agency->id, 'name' => 'API demo arrears follow-up'], [
                'organisation_id' => $agency->organisation_id, 'agency_id' => $agency->id, 'driver_id' => $lease->driver_id, 'lease_id' => $lease->id,
                'created_by_user_id' => null, 'name' => 'API demo arrears follow-up', 'amount' => 2000, 'due_date' => $now->toDateString(),
                'contact' => '+255700000001', 'reason' => 'Missed scheduled installment', 'reminder' => 'Call driver', 'priority' => 'Medium',
                'next_contact' => $now->copy()->addDay()->toDateString(), 'notes' => 'Seeded for workspace list API testing.', 'attachment_path' => null,
                'attachment_name' => null, 'status' => 'open', 'created_at' => $now, 'updated_at' => $now,
            ]);

            DB::table('clearance_records')->updateOrInsert(['code' => 'OWN-API-DEMO-001'], [
                'organisation_id' => $agency->organisation_id, 'agency_id' => $agency->id, 'lease_id' => $lease->id, 'vehicle_id' => $lease->vehicle_id,
                'driver_id' => $lease->driver_id, 'created_by_user_id' => null, 'name' => 'API demo title transfer', 'date' => $now->toDateString(),
                'transfer_date' => $now->copy()->addDays(7)->toDateString(), 'amount' => 10000, 'authority' => 'TRA Tanzania',
                'certificate' => 'CERT-API-DEMO-001', 'checklist' => 'Review installment and arrears status', 'status' => 'review',
                'notes' => 'Seeded for workspace list API testing.', 'attachment_path' => null, 'attachment_name' => null,
                'audit' => json_encode([['date' => $now->toDateTimeString(), 'actor' => 'API Demo Seeder', 'action' => 'clearance.submitted', 'before' => '—', 'after' => 'review', 'notes' => 'Seeded demo record']]),
                'created_at' => $now, 'updated_at' => $now,
            ]);

            DB::table('agent_contracts')->updateOrInsert(['code' => 'CTR-API-DEMO-001'], [
                'organisation_id' => $agency->organisation_id, 'application_id' => $application->id, 'agency_id' => $agency->id,
                'created_by_user_id' => null, 'reviewed_by_user_id' => null, 'name' => 'API demo agent agreement', 'version' => 'v1.0',
                'date' => $now->toDateString(), 'due_date' => $now->copy()->addYear()->toDateString(), 'status' => 'draft',
                'notes' => 'Seeded for workspace list API testing.', 'attachment_path' => null, 'attachment_name' => null,
                'audit' => json_encode([['date' => $now->toDateTimeString(), 'actor' => 'API Demo Seeder', 'action' => 'contract.created', 'before' => '—', 'after' => 'draft', 'notes' => 'Seeded demo record']]),
                'reviewed_at' => null, 'created_at' => $now, 'updated_at' => $now,
            ]);

            DB::table('handover_records')->updateOrInsert(['code' => 'HDO-API-DEMO-001'], [
                'organisation_id' => $agency->organisation_id, 'agency_id' => $agency->id, 'lease_id' => $lease->id, 'vehicle_id' => $lease->vehicle_id,
                'driver_id' => $lease->driver_id, 'created_by_user_id' => null, 'name' => 'API demo vehicle handover', 'date' => $now->toDateString(),
                'site' => 'Dar es Salaam Depot', 'receiver' => 'API Demo Driver', 'condition' => 'Good', 'odometer' => 562, 'battery' => 95,
                'keys' => 2, 'charger' => 'CHG-API-DEMO-001', 'checklist' => 'Lights, brakes, tyres, tracker, and charger verified.',
                'notes' => 'Seeded for workspace list API testing.', 'attachment_path' => null, 'attachment_name' => null, 'gallery' => json_encode([]),
                'audit' => json_encode([['date' => $now->toDateTimeString(), 'actor' => 'API Demo Seeder', 'action' => 'handover.created', 'before' => '—', 'after' => 'draft', 'notes' => 'Seeded demo record']]),
                'status' => 'draft', 'created_at' => $now, 'updated_at' => $now,
            ]);

            DB::table('reconciliation_records')->updateOrInsert(['code' => 'REC-API-DEMO-001'], [
                'organisation_id' => $agency->organisation_id, 'agency_id' => $agency->id, 'payment_id' => $payment->id,
                'created_by_user_id' => null, 'name' => 'API demo payment reconciliation', 'statement' => 'STMT-API-DEMO-001',
                'settlement_date' => $now->toDateString(), 'payment_channel' => 'M-Pesa', 'payment_method' => 'Mobile money',
                'external_reference' => $payment->reference, 'date' => $now->toDateString(), 'amount' => $payment->amount,
                'fee' => 0, 'variance' => 250, 'notes' => 'Seeded exception for workspace list API testing.',
                'attachment_path' => null, 'attachment_name' => null,
                'audit' => json_encode([['date' => $now->toDateTimeString(), 'actor' => 'API Demo Seeder', 'action' => 'reconciliation.created', 'before' => '—', 'after' => 'review', 'notes' => 'Seeded demo record']]),
                'status' => 'exception', 'created_at' => $now, 'updated_at' => $now,
            ]);
        });
    }
}
