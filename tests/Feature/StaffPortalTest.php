<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StaffPortalTest extends TestCase
{
    use RefreshDatabase;

    private User $staffUser;
    private User $regularUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->staffUser = User::create([
            'name' => 'Petugas Resmi',
            'email' => 'petugas@kelurahan.go.id',
            'password' => Hash::make('password123'),
            'is_staff' => true,
        ]);

        $this->regularUser = User::create([
            'name' => 'Warga Biasa',
            'email' => 'warga@example.com',
            'password' => Hash::make('password123'),
            'is_staff' => false,
        ]);
    }

    public function test_guest_cannot_access_staff_dashboard(): void
    {
        $response = $this->get('/petugas/laporan');
        $response->assertRedirect('/portal-petugas');
    }

    public function test_non_staff_user_cannot_login_to_staff_portal(): void
    {
        $response = $this->post('/portal-petugas', [
            'email' => 'warga@example.com',
            'password' => 'password123',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_staff_can_login_and_access_dashboard(): void
    {
        $response = $this->post('/portal-petugas', [
            'email' => 'petugas@kelurahan.go.id',
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('staff.dashboard'));
        $this->assertAuthenticatedAs($this->staffUser);

        $dashResponse = $this->get('/petugas/laporan');
        $dashResponse->assertStatus(200);
        $dashResponse->assertSee('Ringkasan laporan');
        $dashResponse->assertSee('Petugas Resmi');
    }

    public function test_authenticated_staff_is_redirected_from_login_page(): void
    {
        $response = $this->actingAs($this->staffUser)->get('/portal-petugas');
        $response->assertRedirect(route('staff.dashboard'));
    }

    public function test_staff_can_update_report_status_and_audit_log_is_recorded(): void
    {
        $report = Report::create([
            'tracking_code' => 'SAPA-UPDATE01',
            'citizen_name' => 'Pelapor',
            'citizen_phone' => '0812000000',
            'title' => 'Tumpukan Sampah',
            'category' => 'Kebersihan',
            'description' => 'Sampah menumpuk di pinggir jalan.',
            'location' => 'Depan Pasar',
            'status' => 'baru',
        ]);

        $response = $this->actingAs($this->staffUser)->patch("/petugas/laporan/{$report->id}", [
            'status' => 'selesai',
            'staff_note' => 'Sampah telah diangkut oleh truk DLH kelurahan.',
        ]);

        $response->assertSessionHas('success');

        $report->refresh();
        $this->assertEquals('selesai', $report->status);
        $this->assertEquals('Sampah telah diangkut oleh truk DLH kelurahan.', $report->staff_note);
        $this->assertEquals($this->staffUser->id, $report->handled_by);

        // Pastikan terekam di status logs
        $this->assertDatabaseHas('report_status_logs', [
            'report_id' => $report->id,
            'status' => 'selesai',
            'user_id' => $this->staffUser->id,
            'staff_note' => 'Sampah telah diangkut oleh truk DLH kelurahan.',
        ]);
    }

    public function test_staff_can_view_report_photo(): void
    {
        Storage::fake('public');
        $file = UploadedFile::fake()->image('bukti.jpg');
        $path = $file->store('reports', 'public');

        $report = Report::create([
            'tracking_code' => 'SAPA-PHOTO001',
            'citizen_phone' => '0812000000',
            'title' => 'Foto Aduan',
            'category' => 'Lainnya',
            'description' => 'Kondisi pohon tumbang',
            'location' => 'Gang 4',
            'photo_path' => $path,
            'status' => 'baru',
        ]);

        $response = $this->actingAs($this->staffUser)->get("/petugas/laporan/{$report->id}/foto");
        $response->assertStatus(200);
    }

    public function test_staff_can_logout(): void
    {
        $response = $this->actingAs($this->staffUser)->post('/petugas/logout');
        $response->assertRedirect('/portal-petugas');
        $this->assertGuest();
    }
}
