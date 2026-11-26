<?php

namespace App\Http\Controllers;

use App\Models\Report;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function create(): View
    {
        return view('reports.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'citizen_name' => ['nullable', 'string', 'max:120'],
            'citizen_phone' => ['required', 'string', 'max:30', 'regex:/^(?=(?:\D*\d){8,15}\D*$)[0-9+() .-]+$/'],
            'citizen_email' => ['nullable', 'email', 'max:150'],
            'title' => ['required', 'string', 'max:180'],
            'category' => ['required', 'in:Infrastruktur,Kebersihan,Keamanan,Layanan publik,Lainnya'],
            'description' => ['required', 'string', 'max:5000'],
            'location' => ['required', 'string', 'max:255'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        do {
            $trackingCode = 'SAPA-' . strtoupper(Str::random(8));
        } while (Report::where('tracking_code', $trackingCode)->exists());

        $validated['tracking_code'] = $trackingCode;

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('reports', 'public');
            $validated['photo_path'] = $photoPath;
        }

        try {
            DB::transaction(function () use ($validated) {
                $report = Report::create($validated);
                $report->statusLogs()->create([
                    'status' => 'baru',
                    'staff_note' => 'Laporan dibuat oleh warga melalui formulir web.',
                ]);
            });
        } catch (\Throwable $e) {
            if ($photoPath && Storage::disk('public')->exists($photoPath)) {
                Storage::disk('public')->delete($photoPath);
            }
            throw $e;
        }

        return redirect()->route('reports.create')->with('success', "Laporan berhasil dikirim. Kode laporan Anda: {$validated['tracking_code']}");
    }

    public function track(Request $request): View
    {
        $trackingCode = strtoupper(trim((string) $request->query('kode', '')));
        $report = null;

        if (!empty($trackingCode)) {
            $report = Report::with(['statusLogs.user', 'handler'])
                ->where('tracking_code', $trackingCode)
                ->first();
        }

        return view('reports.track', [
            'trackingCode' => $trackingCode,
            'report' => $report,
        ]);
    }
}
