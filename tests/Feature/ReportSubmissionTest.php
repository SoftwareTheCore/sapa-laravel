<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\ReportStatusLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReportSubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_citizen_can_view_report_form(): void
    {
        $response = $this->get('/laporan-cepat');
        $response->assertStatus(200);
        $response->assertSee('Sampaikan laporan Anda');
        $response->assertSee('citizen_email');
    }

    public function test_citizen_can_submit_report_with_valid_data(): void
    {
        Storage::fake('public');

        $response = $this->post('/laporan-cepat', [
            'citizen_name' => 'Ahmad Warga',
            'citizen_phone' => '081234567890',
            'citizen_email' => 'ahmad@example.com',
            'title' => 'Lampu Penerangan Jalan Padam',
            'category' => 'Infrastruktur',
            'description' => 'Lampu jalan di tiang nomor 5 padam sejak kemarin malam.',
            'location' => 'Jl. Mawar RT 02/RW 03 depan Pos Ronda',
            'photo' => UploadedFile::fake()->image('bukti.jpg', 600, 400),
        ]);

        $response->assertRedirect(route('reports.create'));
        $response->assertSessionHas('success');

        $this->assertDatabaseCount('reports', 1);

        $report = Report::first();
        $this->assertEquals('Ahmad Warga', $report->citizen_name);
        $this->assertEquals('081234567890', $report->citizen_phone);
        $this->assertEquals('ahmad@example.com', $report->citizen_email);
        $this->assertEquals('Infrastruktur', $report->category);
        $this->assertEquals('baru', $report->status);
        $this->assertStringStartsWith('SAPA-', $report->tracking_code);
        $this->assertNotNull($report->photo_path);

        Storage::disk('public')->assertExists($report->photo_path);

        // Verifikasi audit trail otomatis
        $this->assertDatabaseHas('report_status_logs', [
            'report_id' => $report->id,
            'status' => 'baru',
        ]);
    }

    public function test_report_validation_rejects_invalid_phone_and_category(): void
    {
        $response = $this->from('/laporan-cepat')->post('/laporan-cepat', [
            'citizen_name' => 'Test',
            'citizen_phone' => '++++',
            'title' => 'Judul Pendek',
            'category' => 'KategoriTidakValid',
            'description' => 'Deskripsi',
            'location' => 'Lokasi',
        ]);

        $response->assertRedirect('/laporan-cepat');
        $response->assertSessionHasErrors(['citizen_phone', 'category']);
        $this->assertDatabaseCount('reports', 0);
    }

    public function test_citizen_can_track_report_status_via_web(): void
    {
        $report = Report::create([
            'tracking_code' => 'SAPA-TRACK123',
            'citizen_name' => 'Budi Santoso',
            'citizen_phone' => '081298765432',
            'title' => 'Saluran Air Mampet',
            'category' => 'Kebersihan',
            'description' => 'Saluran drainase depan rumah tersumbat sampah.',
            'location' => 'RT 04/RW 01',
            'status' => 'diproses',
            'staff_note' => 'Tim kebersihan sedang menuju ke lokasi.',
        ]);

        $report->statusLogs()->create([
            'status' => 'baru',
            'staff_note' => 'Laporan masuk.',
        ]);

        $report->statusLogs()->create([
            'status' => 'diproses',
            'staff_note' => 'Tim kebersihan sedang menuju ke lokasi.',
        ]);

        $response = $this->get('/pantau?kode=SAPA-TRACK123');
        $response->assertStatus(200);
        $response->assertSee('SAPA-TRACK123');
        $response->assertSee('Saluran Air Mampet');
        $response->assertSee('Tim kebersihan sedang menuju ke lokasi.');
        $response->assertSee('Diproses');
    }

    public function test_tracking_nonexistent_report_shows_error(): void
    {
        $response = $this->get('/pantau?kode=SAPA-GAIB9999');
        $response->assertStatus(200);
        $response->assertSee('Laporan Tidak Ditemukan');
    }
}
