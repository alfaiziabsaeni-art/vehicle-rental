<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\HandoverChecklist;
use App\Models\Payment;
use App\Models\RegisterForm;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * KAN-63: Testing modul Admin & Petugas Lapangan
 * Jalankan: php artisan test --filter=AdminFieldWorkerFlowTest
 */
class AdminFieldWorkerFlowTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, array $data = []): User
    {
        $user = User::factory()->create(array_merge(['phone' => '6281234567890'], $data));
        $user->forceFill(['role' => $role])->save();

        return $user;
    }

    private function vehicle(array $data = []): Vehicle
    {
        static $no = 1;

        return Vehicle::create(array_merge([
            'name' => 'Toyota Avanza', 'brand' => 'Toyota', 'type' => 'MPV',
            'plate_number' => 'B ' . (2000 + $no++) . ' ADM', 'transmission' => 'automatic',
            'seats' => 7, 'price_per_day' => 450000, 'status' => 'available',
        ], $data));
    }

    private function booking(User $tenant, Vehicle $vehicle, string $status = 'confirmed', array $data = []): Appointment
    {
        static $no = 1;

        return Appointment::create(array_merge([
            'booking_code' => 'BK-ADM' . $no, 'tenant_id' => $tenant->id, 'vehicle_id' => $vehicle->id,
            'pickup_at' => now()->subHour(), 'return_at' => now()->addDay(),
            'total_price' => 450000, 'status' => $status,
            'qr_token' => 'token-' . $no++,
        ], $data));
    }

    // ===== Hak akses =====

    public function test_tenant_tidak_bisa_buka_halaman_admin_dan_petugas(): void
    {
        $tenant = $this->user('tenant');

        $this->actingAs($tenant)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($tenant)->get('/fieldworker/scan')->assertForbidden();
    }

    public function test_dashboard_mengarahkan_sesuai_role(): void
    {
        $this->actingAs($this->user('admin'))->get('/dashboard')->assertRedirect(route('admin.dashboard'));
        $this->actingAs($this->user('field_worker'))->get('/dashboard')->assertRedirect(route('fieldworker.appointments.index'));
    }

    // ===== KAN-54 =====

    public function test_dashboard_admin_menampilkan_statistik(): void
    {
        $this->vehicle();
        $this->vehicle(['status' => 'rented']);

        $this->actingAs($this->user('admin'))->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Total kendaraan')
            ->assertViewHas('stats', fn ($s) => $s['kendaraan'] == 2 && $s['tersedia'] == 1 && $s['disewa'] == 1);
    }

    // ===== KAN-51 =====

    public function test_admin_bisa_tambah_ubah_hapus_kendaraan(): void
    {
        $admin = $this->user('admin');

        $this->actingAs($admin)->post('/admin/vehicles', [
            'name' => 'Honda Brio', 'brand' => 'Honda', 'type' => 'Hatchback', 'plate_number' => 'B 9999 BRO',
            'transmission' => 'manual', 'seats' => 5, 'price_per_day' => 300000, 'status' => 'available',
        ])->assertRedirect(route('admin.vehicles.index'));

        $vehicle = Vehicle::where('plate_number', 'B 9999 BRO')->firstOrFail();

        $this->actingAs($admin)->get('/admin/vehicles')->assertOk()->assertSee('Honda Brio');
        $this->actingAs($admin)->get("/admin/vehicles/{$vehicle->id}/edit")->assertOk();

        $this->actingAs($admin)->put("/admin/vehicles/{$vehicle->id}", [
            'name' => 'Honda Brio RS', 'brand' => 'Honda', 'type' => 'Hatchback', 'plate_number' => 'B 9999 BRO',
            'transmission' => 'manual', 'seats' => 5, 'price_per_day' => 350000, 'status' => 'available',
        ])->assertRedirect(route('admin.vehicles.index'));
        $this->assertSame('Honda Brio RS', $vehicle->fresh()->name);

        $this->actingAs($admin)->delete("/admin/vehicles/{$vehicle->id}");
        $this->assertDatabaseMissing('vehicles', ['id' => $vehicle->id]);
    }

    public function test_plat_nomor_kendaraan_tidak_boleh_dobel(): void
    {
        $this->vehicle(['plate_number' => 'B 1 SAMA']);

        $this->actingAs($this->user('admin'))->post('/admin/vehicles', [
            'name' => 'X', 'brand' => 'X', 'type' => 'MPV', 'plate_number' => 'B 1 SAMA',
            'transmission' => 'manual', 'seats' => 5, 'price_per_day' => 100000, 'status' => 'available',
        ])->assertSessionHasErrors('plate_number');
    }

    // ===== KAN-52 & KAN-53 =====

    public function test_form_registrasi_dari_tenant_bisa_dilihat_dan_diubah_admin(): void
    {
        $tenant = $this->user('tenant');
        $vehicle = $this->vehicle();
        $admin = $this->user('admin');

        $this->actingAs($tenant)->get('/register-forms/create')->assertOk();
        $this->actingAs($tenant)->post('/register-forms', [
            'vehicle_id' => $vehicle->id, 'phone_number' => '081234567890',
            'appointment_date' => now()->addDays(2)->format('Y-m-d'),
        ])->assertRedirect(route('register-forms.index'));
        $this->actingAs($tenant)->get('/register-forms')->assertOk()->assertSee('081234567890');

        $form = RegisterForm::firstOrFail();
        $this->actingAs($admin)->get('/admin/register-forms')->assertOk()->assertSee($tenant->name);
        $this->actingAs($admin)->get("/admin/register-forms/{$form->id}/edit")->assertOk();
        $this->actingAs($admin)->put("/admin/register-forms/{$form->id}", [
            'vehicle_id' => $vehicle->id, 'phone_number' => '089999999999',
            'appointment_date' => now()->addDays(3)->format('Y-m-d'),
        ])->assertRedirect();
        $this->assertSame('089999999999', $form->fresh()->phone_number);
    }

    // ===== KAN-55 =====

    public function test_admin_bisa_filter_dan_batalkan_appointment(): void
    {
        $admin = $this->user('admin');
        $tenant = $this->user('tenant', ['name' => 'Budi Penyewa']);
        $a = $this->booking($tenant, $this->vehicle(), 'pending_payment', ['pickup_at' => now()->addDay(), 'return_at' => now()->addDays(2)]);
        Payment::create(['appointment_id' => $a->id, 'gateway' => 'manual', 'gateway_order_id' => 'INV-X1', 'amount' => 450000, 'status' => 'pending', 'expires_at' => now()->addHour()]);

        $this->actingAs($admin)->get('/admin/appointments?q=Budi')->assertOk()->assertSee($a->booking_code);
        $this->actingAs($admin)->get('/admin/appointments?status=completed')->assertOk()->assertDontSee($a->booking_code);

        $this->actingAs($admin)->put("/admin/appointments/{$a->id}/cancel")->assertSessionHas('success');
        $this->assertSame('cancelled', $a->fresh()->status);
        $this->assertSame('failed', $a->payments()->first()->status);
    }

    // ===== KAN-56 =====

    public function test_admin_bisa_ganti_role_tapi_tidak_bisa_ubah_atau_hapus_diri_sendiri(): void
    {
        $admin = $this->user('admin');
        $user = $this->user('tenant');

        $this->actingAs($admin)->get('/admin/users?role=tenant')->assertOk()->assertSee($user->email);

        $this->actingAs($admin)->put("/admin/users/{$user->id}", ['role' => 'field_worker']);
        $this->assertSame('field_worker', $user->fresh()->role);

        $this->actingAs($admin)->put("/admin/users/{$admin->id}", ['role' => 'tenant'])->assertSessionHas('error');
        $this->assertSame('admin', $admin->fresh()->role);

        $this->actingAs($admin)->delete("/admin/users/{$admin->id}")->assertSessionHas('error');
        $this->actingAs($admin)->delete("/admin/users/{$user->id}")->assertSessionHas('success');
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    // ===== KAN-57 =====

    public function test_halaman_transaksi_menampilkan_yang_perlu_dicek(): void
    {
        $a = $this->booking($this->user('tenant'), $this->vehicle(), 'pending_payment');
        Payment::create(['appointment_id' => $a->id, 'gateway' => 'manual', 'gateway_order_id' => 'INV-CEK1', 'amount' => 450000, 'status' => 'pending', 'expires_at' => now()->addHour()]);

        $this->actingAs($this->user('admin'))->get('/admin/payments')
            ->assertOk()->assertSee('INV-CEK1')->assertSee('Perlu Dicek (1)');
    }

    // ===== KAN-58 =====

    public function test_cek_ketersediaan_menandai_unit_yang_bentrok(): void
    {
        $bentrok = $this->vehicle(['name' => 'Unit Bentrok']);
        $this->vehicle(['name' => 'Unit Kosong']);
        $this->booking($this->user('tenant'), $bentrok, 'confirmed', [
            'pickup_at' => now()->addDay()->setTime(9, 0), 'return_at' => now()->addDays(2)->setTime(9, 0),
        ]);

        $this->actingAs($this->user('field_worker'))->get('/vehicles/availability?' . http_build_query([
            'pickup_at' => now()->addDay()->setTime(10, 0)->format('Y-m-d\TH:i'),
            'return_at' => now()->addDay()->setTime(18, 0)->format('Y-m-d\TH:i'),
        ]))->assertOk()->assertSee('1 dari 2 unit tersedia')->assertSee('Bentrok jadwal');
    }

    // ===== KAN-59, KAN-60, KAN-61, KAN-62 =====

    public function test_alur_petugas_scan_ambil_lalu_kembali_unit(): void
    {
        Storage::fake('public');
        $worker = $this->user('field_worker');
        $vehicle = $this->vehicle();
        $a = $this->booking($this->user('tenant'), $vehicle, 'confirmed', ['qr_token' => 'qr-uji-123']);

        // jadwal hari ini
        $this->actingAs($worker)->get('/fieldworker/appointments')->assertOk()->assertSee($a->booking_code);

        // scan QR
        $this->actingAs($worker)->post('/fieldworker/scan', ['token' => 'qr-uji-123'])
            ->assertRedirect(route('fieldworker.handover.create', $a->id));
        $this->actingAs($worker)->get("/fieldworker/handover/{$a->id}")->assertOk()->assertSee('Checklist Pengambilan Unit');

        // wajib centang konfirmasi
        $this->actingAs($worker)->post("/fieldworker/handover/{$a->id}", [
            'fuel_level' => 'full', 'mirrors_ok' => 1, 'body_ok' => 1,
        ])->assertSessionHasErrors('confirm');

        // checklist pengambilan
        $this->actingAs($worker)->post("/fieldworker/handover/{$a->id}", [
            'fuel_level' => 'full', 'mirrors_ok' => 1, 'body_ok' => 1, 'confirm' => 1,
            'evidence_photo' => UploadedFile::fake()->create('unit.jpg', 100, 'image/jpeg'),
        ])->assertRedirect(route('fieldworker.history'));
        $this->assertSame('in_use', $a->fresh()->status);
        $this->assertSame('rented', $vehicle->fresh()->status);
        Storage::disk('public')->assertExists('handover/' . basename(HandoverChecklist::first()->evidence_photo_url));

        // checklist pengembalian
        $this->actingAs($worker)->get("/fieldworker/handover/{$a->id}")->assertOk()->assertSee('Kondisi saat diambil');
        $this->actingAs($worker)->post("/fieldworker/handover/{$a->id}", [
            'fuel_level' => 'half', 'mirrors_ok' => 1, 'body_ok' => 0, 'notes' => 'Baret pintu kiri', 'confirm' => 1,
        ])->assertRedirect(route('fieldworker.history'));
        $this->assertSame('completed', $a->fresh()->status);
        $this->assertSame('available', $vehicle->fresh()->status);

        // unit yang sudah dikembalikan langsung bisa disewa lagi (booking selesai tidak dihitung bentrok)
        $this->actingAs($worker)->get('/vehicles/availability?' . http_build_query([
            'pickup_at' => now()->addHour()->format('Y-m-d\TH:i'),
            'return_at' => now()->addHours(5)->format('Y-m-d\TH:i'),
        ]))->assertSee('1 dari 1 unit tersedia');

        // riwayat
        $this->actingAs($worker)->get('/fieldworker/history')->assertOk()->assertSee('Baret pintu kiri');
        $this->assertSame(2, HandoverChecklist::count());
    }

    public function test_scan_token_salah_atau_booking_belum_lunas_ditolak(): void
    {
        $worker = $this->user('field_worker');
        $a = $this->booking($this->user('tenant'), $this->vehicle(), 'pending_payment', ['qr_token' => 'qr-belum-lunas']);

        $this->actingAs($worker)->post('/fieldworker/scan', ['token' => 'ngasal'])->assertSessionHas('error');
        $this->actingAs($worker)->post('/fieldworker/scan', ['token' => 'qr-belum-lunas'])->assertSessionHas('error');
        $this->actingAs($worker)->get("/fieldworker/handover/{$a->id}")->assertRedirect();
    }
}