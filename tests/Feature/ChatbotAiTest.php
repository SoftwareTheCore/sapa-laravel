<?php

namespace Tests\Feature;

use App\Models\Report;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ChatbotAiTest extends TestCase
{
    use RefreshDatabase;

    public function test_chatbot_returns_local_fast_path_for_greetings(): void
    {
        $response = $this->postJson('/api/chat', [
            'message' => 'halo',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'source' => 'local_fast_path',
        ]);
        $response->assertJsonFragment([
            'reply' => 'Halo! Ada yang bisa saya bantu terkait layanan atau laporan di Kelurahan?',
        ]);
    }

    public function test_chatbot_checks_tracking_code_locally_from_database(): void
    {
        $report = Report::create([
            'tracking_code' => 'SAPA-CHATA001',
            'citizen_name' => 'Doni',
            'citizen_phone' => '081211112222',
            'title' => 'Pohon Tumbang',
            'category' => 'Keamanan',
            'description' => 'Pohon menutupi sebagian badan jalan.',
            'location' => 'Depan SD 01',
            'status' => 'diproses',
            'staff_note' => 'Petugas PPSU sedang memotong dahan.',
        ]);

        $response = $this->postJson('/api/chat', [
            'message' => 'Tolong cek status tiket SAPA-CHATA001',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'source' => 'system_tracking',
        ]);
        $response->assertSee('SAPA-CHATA001');
        $response->assertSee('Pohon Tumbang');
        $response->assertSee('Petugas PPSU sedang memotong dahan.');
    }

    public function test_chatbot_multi_step_report_flow_saves_report_and_audit_log(): void
    {
        $sessionId = 'test-session-1234';
        Cache::flush();

        // 1. Inisiasi flow: ketik 'lapor'
        $r1 = $this->postJson('/api/chat', ['message' => 'saya mau lapor', 'session_id' => $sessionId]);
        $r1->assertJson(['source' => 'report_flow']);
        $r1->assertSee('Mode Laporan Aktif');

        // 2. Kirim Nama
        $r2 = $this->postJson('/api/chat', ['message' => 'Siti Aminah', 'session_id' => $sessionId]);
        $r2->assertSee('pilih **kategori laporan**');

        // 3. Kirim Kategori (1 = Infrastruktur)
        $r3 = $this->postJson('/api/chat', ['message' => '1', 'session_id' => $sessionId]);
        $r3->assertSee('apa **judul singkat** untuk laporan Anda?');

        // 4. Kirim Judul
        $r4 = $this->postJson('/api/chat', ['message' => 'Aspal mengelupas parah', 'session_id' => $sessionId]);
        $r4->assertSee('ceritakan detail masalah');

        // 5. Kirim Deskripsi
        $r5 = $this->postJson('/api/chat', ['message' => 'Jalan berlubang dan aspal terkelupas membahayakan pengendara motor.', 'session_id' => $sessionId]);
        $r5->assertSee('lokasi kejadian');

        // 6. Kirim Lokasi
        $r6 = $this->postJson('/api/chat', ['message' => 'Jl. Kebon Jeruk RT 05 RW 02', 'session_id' => $sessionId]);
        $r6->assertSee('nomor telepon');

        // 7. Kirim Nomor Telepon
        $r7 = $this->postJson('/api/chat', ['message' => '081299887766', 'session_id' => $sessionId]);
        $r7->assertSee('Ringkasan Laporan Anda');
        $r7->assertSee('untuk mengirim');

        // 8. Konfirmasi 'ya'
        $r8 = $this->postJson('/api/chat', ['message' => 'ya', 'session_id' => $sessionId]);
        $r8->assertSee('Laporan berhasil dikirim');

        $this->assertDatabaseCount('reports', 1);

        $report = Report::first();
        $this->assertEquals('Siti Aminah', $report->citizen_name);
        $this->assertEquals('Infrastruktur', $report->category);
        $this->assertEquals('081299887766', $report->citizen_phone);

        $this->assertDatabaseHas('report_status_logs', [
            'report_id' => $report->id,
            'status' => 'baru',
        ]);
    }

    public function test_chatbot_uses_details_from_the_initial_report_message(): void
    {
        $sessionId = 'initial-details-session';

        $message = 'Lapor, ada kerusakan lampu jalan dan jalan berlubang karena besok ada ketua DPRD yang akan datang!';
        $start = $this->postJson('/api/chat', [
            'message' => $message,
            'session_id' => $sessionId,
        ]);

        $start->assertJson(['source' => 'report_flow']);
        $start->assertSee('Kerusakan lampu jalan dan jalan berlubang');
        $start->assertSee('Infrastruktur');

        $name = $this->postJson('/api/chat', [
            'message' => 'Siti Aminah',
            'session_id' => $sessionId,
        ]);

        $name->assertSee('lokasi kejadian');
        $name->assertDontSee('kategori laporan');
        $name->assertDontSee('judul singkat');
        $name->assertDontSee('ceritakan detail');

        $this->postJson('/api/chat', [
            'message' => 'Jl. Merdeka RT 03 RW 01, depan sekolah',
            'session_id' => $sessionId,
        ]);
        $summary = $this->postJson('/api/chat', [
            'message' => '081234567890',
            'session_id' => $sessionId,
        ]);
        $summary->assertSee('Infrastruktur');
        $summary->assertSee('ada kerusakan lampu jalan dan jalan berlubang karena besok ada ketua DPRD yang akan datang!');

        $this->postJson('/api/chat', ['message' => 'ya', 'session_id' => $sessionId]);

        $report = Report::first();
        $this->assertSame('Infrastruktur', $report->category);
        $this->assertSame('Kerusakan lampu jalan dan jalan berlubang', $report->title);
        $this->assertSame(
            'ada kerusakan lampu jalan dan jalan berlubang karena besok ada ketua DPRD yang akan datang!',
            $report->description
        );
    }

    public function test_chatbot_report_flow_can_be_cancelled(): void
    {
        $sessionId = 'cancel-session-999';

        $this->postJson('/api/chat', ['message' => 'lapor', 'session_id' => $sessionId]);
        $response = $this->postJson('/api/chat', ['message' => 'batal', 'session_id' => $sessionId]);

        $response->assertSee('Laporan dibatalkan');
        $this->assertDatabaseCount('reports', 0);
    }

    public function test_chatbot_does_not_trigger_report_intent_on_negation(): void
    {
        $response = $this->postJson('/api/chat', [
            'message' => 'saya tidak mau lapor hanya mau tanya informasi',
        ]);

        $this->assertNotEquals('report_flow', $response->json('source'));
    }

    public function test_chatbot_explains_how_to_report_without_starting_report_flow(): void
    {
        $response = $this->postJson('/api/chat', [
            'message' => 'Bagaimana cara melapor jalan berlubang?',
        ]);

        $response->assertOk();
        $response->assertJson(['source' => 'local_faq']);
        $response->assertSee('Buat Laporan Cepat');
        $response->assertDontSee('Mode Laporan Aktif');
    }

    public function test_chatbot_explains_how_to_track_a_report(): void
    {
        $response = $this->postJson('/api/chat', [
            'message' => 'Bagaimana cara cek status laporan?',
        ]);

        $response->assertOk();
        $response->assertJson(['source' => 'local_faq']);
        $response->assertSee('Pantau Laporan');
        $response->assertDontSee('Mode Laporan Aktif');
    }

    public function test_chatbot_does_not_treat_off_topic_or_unknown_letter_questions_as_reports(): void
    {
        $offTopic = $this->postJson('/api/chat', [
            'message' => 'Tolong buatkan resep rendang untuk makan malam',
        ]);

        $offTopic->assertOk();
        $offTopic->assertJson(['source' => 'local_scope']);
        $offTopic->assertDontSee('Tingkat Urgensi');

        $letter = $this->postJson('/api/chat', [
            'message' => 'Saya ingin mengurus surat domisili, apa syaratnya?',
        ]);

        $letter->assertOk();
        $letter->assertJson(['source' => 'local_faq']);
        $letter->assertSee('belum memiliki informasi resmi');
        $letter->assertDontSee('Tingkat Urgensi');
    }
}
