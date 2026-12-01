<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        // 1. Users (Admin, Field Worker, Tenant)
        DB::table('users')->insertGetId([
            'name' => 'Admin Rental',
            'email' => 'admin@rentvehicle.test',
            'phone' => '628111000111',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $workerId = DB::table('users')->insertGetId([
            'name' => 'Budi Field Worker',
            'email' => 'worker@rentvehicle.test',
            'phone' => '628122000222',
            'password' => Hash::make('password123'),
            'role' => 'field_worker',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $tenantId = DB::table('users')->insertGetId([
            'name' => 'Andi Tenant',
            'email' => 'tenant@rentvehicle.test',
            'phone' => '628133000333',
            'password' => Hash::make('password123'),
            'role' => 'tenant',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // 2. Vehicles
        $avanzaId = DB::table('vehicles')->insertGetId([
            'name' => 'Toyota Avanza 1.5 G',
            'brand' => 'Toyota',
            'category' => 'mpv',
            'plate_number' => 'B 1234 RNT',
            'transmission' => 'automatic',
            'seats' => 7,
            'daily_rate' => 450000,
            'status' => 'available',
            'description' => 'MPV keluarga irit bahan bakar, AC double blower.',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $brioId = DB::table('vehicles')->insertGetId([
            'name' => 'Honda Brio RS CVT',
            'brand' => 'Honda',
            'category' => 'hatchback',
            'plate_number' => 'B 5678 RNT',
            'transmission' => 'automatic',
            'seats' => 5,
            'daily_rate' => 350000,
            'status' => 'available',
            'description' => 'City car lincah untuk mobilitas dalam kota.',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $innovaId = DB::table('vehicles')->insertGetId([
            'name' => 'Toyota Innova Zenix',
            'brand' => 'Toyota',
            'category' => 'mpv',
            'plate_number' => 'B 9012 RNT',
            'transmission' => 'automatic',
            'seats' => 7,
            'daily_rate' => 750000,
            'status' => 'in_use',
            'description' => 'Kabin luas dan nyaman untuk perjalanan luar kota.',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // 3. Appointments
        $pendingBookingId = DB::table('appointments')->insertGetId([
            'booking_code' => 'RNT-20261130-001',
            'tenant_id' => $tenantId,
            'vehicle_id' => $avanzaId,
            'pickup_at' => $now->copy()->addDays(2)->setTime(9, 0),
            'return_at' => $now->copy()->addDays(4)->setTime(9, 0),
            'total_price' => 900000,
            'status' => 'pending_payment',
            'qr_token' => null,
            'qr_issued_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $approvedBookingId = DB::table('appointments')->insertGetId([
            'booking_code' => 'RNT-20261130-002',
            'tenant_id' => $tenantId,
            'vehicle_id' => $brioId,
            'pickup_at' => $now->copy()->addHours(2),
            'return_at' => $now->copy()->addDays(1)->addHours(2),
            'total_price' => 350000,
            'status' => 'approved',
            'qr_token' => (string) Str::uuid(),
            'qr_issued_at' => $now->copy()->subMinutes(30),
            'created_at' => $now->copy()->subHour(),
            'updated_at' => $now->copy()->subMinutes(30),
        ]);

        $inUseBookingId = DB::table('appointments')->insertGetId([
            'booking_code' => 'RNT-20261129-003',
            'tenant_id' => $tenantId,
            'vehicle_id' => $innovaId,
            'pickup_at' => $now->copy()->subHours(5),
            'return_at' => $now->copy()->addDays(2),
            'total_price' => 1500000,
            'status' => 'in_use',
            'qr_token' => (string) Str::uuid(),
            'qr_issued_at' => $now->copy()->subDay(),
            'created_at' => $now->copy()->subDay(),
            'updated_at' => $now->copy()->subHours(5),
        ]);

        // 4. Payments
        DB::table('payments')->insert([
            [
                'appointment_id' => $pendingBookingId,
                'gateway' => 'midtrans',
                'gateway_order_id' => 'PAY-RNT-001',
                'amount' => 900000,
                'status' => 'pending',
                'snap_token' => 'dummy-snap-token-001',
                'payment_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/dummy-001',
                'expires_at' => $now->copy()->addMinutes(30),
                'paid_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'appointment_id' => $approvedBookingId,
                'gateway' => 'midtrans',
                'gateway_order_id' => 'PAY-RNT-002',
                'amount' => 350000,
                'status' => 'paid',
                'snap_token' => 'dummy-snap-token-002',
                'payment_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/dummy-002',
                'expires_at' => $now->copy()->subMinutes(15),
                'paid_at' => $now->copy()->subMinutes(30),
                'created_at' => $now->copy()->subHour(),
                'updated_at' => $now->copy()->subMinutes(30),
            ],
            [
                'appointment_id' => $inUseBookingId,
                'gateway' => 'midtrans',
                'gateway_order_id' => 'PAY-RNT-003',
                'amount' => 1500000,
                'status' => 'paid',
                'snap_token' => 'dummy-snap-token-003',
                'payment_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/dummy-003',
                'expires_at' => $now->copy()->subDay()->addMinutes(30),
                'paid_at' => $now->copy()->subDay()->addMinutes(5),
                'created_at' => $now->copy()->subDay(),
                'updated_at' => $now->copy()->subDay()->addMinutes(5),
            ],
        ]);

        // 5. Handover Checklist
        DB::table('handover_checklists')->insert([
            'appointment_id' => $inUseBookingId,
            'field_worker_id' => $workerId,
            'handover_type' => 'pickup',
            'fuel_level' => 'full',
            'mirrors_ok' => true,
            'body_ok' => true,
            'notes' => 'Bodi mulus, BBM penuh, STNK & kunci cadangan diserahkan.',
            'checked_at' => $now->copy()->subHours(5),
            'created_at' => $now->copy()->subHours(5),
            'updated_at' => $now->copy()->subHours(5),
        ]);

        // 6. WhatsApp Notification Logs
        DB::table('whatsapp_notifications')->insert([
            [
                'appointment_id' => $pendingBookingId,
                'recipient_phone' => '628133000333',
                'event_type' => 'payment_pending',
                'message_body' => 'Segera selesaikan pembayaran booking RNT-20261130-001 sebelum batas waktu habis.',
                'status' => 'sent',
                'sent_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'appointment_id' => $approvedBookingId,
                'recipient_phone' => '628133000333',
                'event_type' => 'payment_approved',
                'message_body' => 'Pembayaran RNT-20261130-002 disetujui. Tunjukkan QR Pass Anda saat serah-terima.',
                'status' => 'sent',
                'sent_at' => $now->copy()->subMinutes(30),
                'created_at' => $now->copy()->subMinutes(30),
                'updated_at' => $now->copy()->subMinutes(30),
            ],
        ]);
    }
}