<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Payment;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WhatsappNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * KAN-18: Testing alur Tenant end-to-end
 * register -> katalog -> slot picker -> booking -> checkout -> bayar -> approve -> QR Pass
 * Jalankan: php artisan test --filter=TenantFlowTest
 */
class TenantFlowTest extends TestCase
{
    use RefreshDatabase;

    private function tenant(array $data = []): User
    {
        $user = User::factory()->create(array_merge(['phone' => '6281234567890'], $data));
        $user->forceFill(['role' => 'tenant'])->save();

        return $user;
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => 'admin'])->save();

        return $user;
    }

    private function vehicle(array $data = []): Vehicle
    {
        static $no = 1;

        return Vehicle::create(array_merge([
            'name' => 'Toyota Avanza', 'brand' => 'Toyota', 'type' => 'MPV',
            'plate_number' => 'B ' . (1000 + $no++) . ' TES', 'transmission' => 'automatic',
            'seats' => 7, 'price_per_day' => 450000, 'status' => 'available',
        ], $data));
    }

    private function bookingBesok(User $tenant, Vehicle $vehicle, int $days = 2, string $jam = '09:00')
    {
        return $this->actingAs($tenant)->post('/appointments', [
            'vehicle_id'  => $vehicle->id,
            'pickup_date' => now()->addDay()->format('Y-m-d'),
            'pickup_time' => $jam,
            'days'        => $days,
        ]);
    }

    // ===== KAN-4 & KAN-5 =====

    public function test_register_menyimpan_nomor_wa_dan_role_tenant_lalu_masuk_katalog(): void
    {
        $this->post('/register', [
            'name' => 'Farrel', 'email' => 'farrel@mail.com', 'phone' => '0812-3456-7890',
            'password' => 'password123', 'password_confirmation' => 'password123',
        ]);

        $user = User::where('email', 'farrel@mail.com')->first();
        $this->assertSame('tenant', $user->role);
        $this->assertSame('6281234567890', $user->phone);

        $this->actingAs($user)->get('/dashboard')->assertRedirect(route('vehicles.index'));
    }

    public function test_register_menolak_nomor_wa_tidak_valid(): void
    {
        $this->post('/register', [
            'name' => 'X', 'email' => 'x@mail.com', 'phone' => '12345',
            'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('phone');
    }

    // ===== KAN-7 =====

    public function test_katalog_bisa_difilter_dan_dicari(): void
    {
        $this->vehicle(['name' => 'Toyota Avanza', 'type' => 'MPV']);
        $this->vehicle(['name' => 'Honda Brio', 'brand' => 'Honda', 'type' => 'City car', 'transmission' => 'manual', 'seats' => 5]);
        $this->vehicle(['name' => 'Toyota Innova', 'type' => 'MPV', 'status' => 'rented']);
        $tenant = $this->tenant();

        $this->actingAs($tenant)->get('/vehicles?type=MPV')
            ->assertSee('Toyota Avanza')->assertSee('Toyota Innova')->assertDontSee('Honda Brio');

        $this->actingAs($tenant)->get('/vehicles?q=brio')
            ->assertSee('Honda Brio')->assertDontSee('Toyota Avanza');

        $this->actingAs($tenant)->get('/vehicles?type=MPV&status=available')
            ->assertSee('Toyota Avanza')->assertDontSee('Toyota Innova');

        $this->actingAs($tenant)->get('/vehicles?transmission=manual')
            ->assertSee('Honda Brio')->assertDontSee('Toyota Avanza');
    }

    // ===== KAN-9 & KAN-10 =====

    public function test_slot_picker_mengunci_jam_yang_bentrok(): void
    {
        $tenant = $this->tenant();
        $vehicle = $this->vehicle();
        $this->bookingBesok($tenant, $vehicle, 1, '10:00'); // besok 10:00 s/d lusa 10:00

        $besok = now()->addDay()->format('Y-m-d');

        $slots = collect($this->actingAs($tenant)
            ->getJson("/appointments/slots?vehicle_id={$vehicle->id}&date={$besok}&days=1")
            ->assertOk()->json('slots'))->keyBy('time');

        $this->assertFalse($slots['10:00']['available']);
        $this->assertFalse($slots['15:00']['available']);
        $this->assertFalse($slots['09:00']['available']); // 09:00 -> lusa 09:00 tetap bentrok dengan 10:00

        // unit lain di jam yang sama tetap kosong
        $lain = $this->vehicle(['name' => 'Honda Brio']);
        $slotLain = collect($this->actingAs($tenant)
            ->getJson("/appointments/slots?vehicle_id={$lain->id}&date={$besok}&days=1")->json('slots'))->keyBy('time');
        $this->assertTrue($slotLain['10:00']['available']);
    }

    public function test_slot_hari_berikutnya_tepat_jam_kembali_tersedia(): void
    {
        $tenant = $this->tenant();
        $vehicle = $this->vehicle();
        $this->bookingBesok($tenant, $vehicle, 1, '10:00');
        $lusa = now()->addDays(2)->format('Y-m-d');

        $slots = collect($this->actingAs($tenant)
            ->getJson("/appointments/slots?vehicle_id={$vehicle->id}&date={$lusa}&days=1")
            ->json('slots'))->keyBy('time');

        $this->assertFalse($slots['09:00']['available']);
        $this->assertTrue($slots['10:00']['available']); // tepat jam kembali -> boleh (bug lama sudah diperbaiki)
    }

    public function test_booking_valid_tersimpan_dan_diarahkan_ke_checkout(): void
    {
        $tenant = $this->tenant();
        $vehicle = $this->vehicle();

        $res = $this->bookingBesok($tenant, $vehicle, 2);

        $appointment = Appointment::first();
        $res->assertRedirect(route('payments.create', ['appointment_id' => $appointment->id]));
        $this->assertSame('pending_payment', $appointment->status);
        $this->assertEquals(900000, (float) $appointment->total_price);
    }

    public function test_booking_bentrok_ditolak(): void
    {
        $tenant = $this->tenant();
        $vehicle = $this->vehicle();
        $this->bookingBesok($tenant, $vehicle, 2, '09:00');

        $this->bookingBesok($this->tenant(['email' => 'lain@mail.com']), $vehicle, 1, '12:00')
            ->assertSessionHasErrors('vehicle_id');

        $this->assertSame(1, Appointment::count());
    }

    public function test_halaman_booking_dan_riwayat_tampil(): void
    {
        $tenant = $this->tenant();
        $vehicle = $this->vehicle();

        $this->actingAs($tenant)->get('/appointments/create?vehicle_id=' . $vehicle->id)->assertOk()->assertSee('Pilih jam serah-terima');
        $this->bookingBesok($tenant, $vehicle);
        $this->actingAs($tenant)->get('/appointments')->assertOk()->assertSee(Appointment::first()->booking_code);
    }

    // ===== KAN-11, KAN-13, KAN-14, KAN-17 =====

    public function test_alur_lengkap_checkout_bayar_manual_approve_sampai_qr_pass(): void
    {
        $tenant = $this->tenant();
        $vehicle = $this->vehicle();
        $this->bookingBesok($tenant, $vehicle);
        $appointment = Appointment::first();

        // checkout: tagihan + countdown + WA batas bayar
        $this->actingAs($tenant)->get('/payments/create?appointment_id=' . $appointment->id)
            ->assertOk()->assertSee('countdownBanner', false)->assertSee('Saya Sudah Transfer');

        $payment = Payment::first();
        $this->assertSame('unpaid', $payment->status);
        $this->assertTrue($payment->expires_at->isFuture());
        $this->assertDatabaseHas('whatsapp_notifications', ['appointment_id' => $appointment->id, 'event_type' => 'payment_pending']);

        // tenant konfirmasi transfer
        $this->actingAs($tenant)->post('/payments', ['appointment_id' => $appointment->id])
            ->assertRedirect(route('payments.show', $payment->id));
        $this->assertSame('pending', $payment->fresh()->status);

        // admin approve
        $this->actingAs($this->admin())->put("/admin/payments/{$payment->id}/approve");

        $appointment->refresh();
        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('confirmed', $appointment->status);
        $this->assertNotNull($appointment->qr_token);
        $this->assertDatabaseHas('whatsapp_notifications', ['appointment_id' => $appointment->id, 'event_type' => 'payment_approved']);

        // QR Pass tampil, status pembayaran lunas
        $this->actingAs($tenant)->get('/passes/' . $appointment->id)->assertOk()->assertSee($appointment->qr_token);
        $this->actingAs($tenant)->get('/payments/' . $payment->id)->assertOk()->assertSee('Pembayaran Lunas');
        $this->actingAs($tenant)->get('/passes')->assertOk()->assertSee($appointment->booking_code);
    }

    public function test_booking_dibatalkan_otomatis_kalau_lewat_batas_bayar(): void
    {
        $tenant = $this->tenant();
        $vehicle = $this->vehicle();
        $this->bookingBesok($tenant, $vehicle);
        $appointment = Appointment::first();
        $this->actingAs($tenant)->get('/payments/create?appointment_id=' . $appointment->id);

        $this->travel(31)->minutes();
        $this->artisan('rental:auto-cancel')->assertSuccessful();

        $this->assertSame('cancelled', $appointment->fresh()->status);
        $this->assertSame('expired', Payment::first()->status);
        $this->assertDatabaseHas('whatsapp_notifications', ['event_type' => 'auto_cancelled']);

        // slot kembali bisa dibooking orang lain
        $this->bookingBesok($this->tenant(['email' => 'b@mail.com']), $vehicle)->assertSessionHasNoErrors();
    }

    public function test_tenant_lain_tidak_bisa_lihat_pass_atau_bayar_booking_orang(): void
    {
        $tenant = $this->tenant();
        $vehicle = $this->vehicle();
        $this->bookingBesok($tenant, $vehicle);
        $appointment = Appointment::first();
        $orangLain = $this->tenant(['email' => 'lain@mail.com']);

        $this->actingAs($orangLain)->get('/payments/create?appointment_id=' . $appointment->id)->assertNotFound();
        $this->actingAs($orangLain)->post('/payments', ['appointment_id' => $appointment->id])->assertNotFound();
        $this->actingAs($orangLain)->get('/passes/' . $appointment->id)->assertNotFound();
    }

    public function test_pengingat_wa_h1_jam_terkirim_sekali(): void
    {
        $tenant = $this->tenant();
        $vehicle = $this->vehicle();
        Appointment::create([
            'booking_code' => 'BK-REMIND', 'tenant_id' => $tenant->id, 'vehicle_id' => $vehicle->id,
            'pickup_at' => now()->addMinutes(40), 'return_at' => now()->addDay(),
            'total_price' => 450000, 'status' => 'confirmed', 'qr_token' => 'aaaaaaaa-bbbb-cccc-dddd-eeeeeeeeeeee',
        ]);

        $this->artisan('rental:reminders');
        $this->artisan('rental:reminders');

        $this->assertSame(1, WhatsappNotification::where('event_type', 'reminder_h1')->count());
    }

    // ===== KAN-12 =====

    public function test_webhook_midtrans_dengan_signature_valid_menandai_lunas(): void
    {
        config(['services.midtrans.server_key' => 'SB-Mid-server-TEST']);
        $tenant = $this->tenant();
        $vehicle = $this->vehicle();
        $this->bookingBesok($tenant, $vehicle);
        $appointment = Appointment::first();
        $payment = Payment::create([
            'appointment_id' => $appointment->id, 'gateway' => 'midtrans', 'gateway_order_id' => 'PAY-TES-1',
            'amount' => $appointment->total_price, 'status' => 'pending', 'snap_token' => 'tok', 'expires_at' => now()->addMinutes(30),
        ]);

        $data = ['order_id' => 'PAY-TES-1', 'status_code' => '200', 'gross_amount' => '900000.00', 'transaction_status' => 'settlement'];
        $data['signature_key'] = hash('sha512', 'PAY-TES-1' . '200' . '900000.00' . 'SB-Mid-server-TEST');

        $this->postJson('/payments/midtrans/notification', array_merge($data, ['signature_key' => 'salah']))->assertForbidden();
        $this->assertSame('pending', $payment->fresh()->status);

        $this->postJson('/payments/midtrans/notification', $data)->assertOk();
        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('confirmed', $appointment->fresh()->status);
    }
}