<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Payment;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Revisi backend: approve/reject hanya untuk transfer manual,
 * error booking memakai ValidationException (422 untuk JSON),
 * dan pesan validasi bahasa Indonesia.
 * Jalankan: php artisan test --filter=BackendRevisiTest
 */
class BackendRevisiTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, string $email): User
    {
        $user = User::factory()->create(['email' => $email, 'phone' => '6281234567890']);
        $user->forceFill(['role' => $role])->save();

        return $user;
    }

    private function vehicle(): Vehicle
    {
        return Vehicle::create([
            'name' => 'Toyota Avanza', 'brand' => 'Toyota', 'type' => 'MPV',
            'plate_number' => 'B 3001 REV', 'transmission' => 'automatic',
            'seats' => 7, 'price_per_day' => 450000, 'status' => 'available',
        ]);
    }

    private function tagihan(string $gateway, string $kode): Payment
    {
        $tenant = $this->user('tenant', $kode . '@mail.com');
        $a = Appointment::create([
            'booking_code' => 'BK-' . $kode, 'tenant_id' => $tenant->id, 'vehicle_id' => $this->vehicle()->id,
            'pickup_at' => now()->addDay(), 'return_at' => now()->addDays(2),
            'total_price' => 450000, 'status' => 'pending_payment',
        ]);

        return Payment::create([
            'appointment_id' => $a->id, 'gateway' => $gateway, 'gateway_order_id' => 'INV-' . $kode,
            'amount' => 450000, 'status' => 'pending', 'expires_at' => now()->addMinutes(30),
        ]);
    }

    public function test_admin_tidak_bisa_approve_atau_reject_tagihan_midtrans(): void
    {
        $admin = $this->user('admin', 'admin@mail.com');
        $payment = $this->tagihan('midtrans', 'MID1');

        $this->actingAs($admin)->put("/admin/payments/{$payment->id}/approve")->assertNotFound();
        $this->actingAs($admin)->put("/admin/payments/{$payment->id}/reject")->assertNotFound();

        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertSame('pending_payment', $payment->appointment->fresh()->status);
    }

    public function test_admin_tetap_bisa_approve_transfer_manual(): void
    {
        $admin = $this->user('admin', 'admin@mail.com');
        $payment = $this->tagihan('manual', 'MAN1');

        $this->actingAs($admin)->put("/admin/payments/{$payment->id}/approve")->assertSessionHas('success');

        $this->assertSame('paid', $payment->fresh()->status);
    }

    public function test_booking_bentrok_lewat_json_dapat_422(): void
    {
        $vehicle = $this->vehicle();
        $data = [
            'vehicle_id' => $vehicle->id, 'pickup_date' => now()->addDay()->format('Y-m-d'),
            'pickup_time' => '09:00', 'days' => 2,
        ];
        $this->actingAs($this->user('tenant', 'a@mail.com'))->post('/appointments', $data);

        $this->actingAs($this->user('tenant', 'b@mail.com'))->postJson('/appointments', $data)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['vehicle_id' => 'Kendaraan tidak tersedia pada tanggal tersebut.']);

        $this->assertSame(1, Appointment::count());
    }

    public function test_pesan_validasi_bahasa_indonesia(): void
    {
        $this->actingAs($this->user('tenant', 'c@mail.com'))->postJson('/appointments', [
            'vehicle_id' => $this->vehicle()->id, 'pickup_date' => now()->addDay()->format('Y-m-d'),
            'pickup_time' => '03:00', 'days' => 2,
        ])->assertStatus(422)->assertJsonValidationErrors(['pickup_time' => 'Jam ambil yang dipilih tidak valid.']);
    }
}