<!DOCTYPE html>
<html lang="id">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="icon" type="image/png" href="{{ asset('images/sapalogo.png') }}">
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
	<title>Pantau Laporan | SAPA</title>
	@vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
	<header class="site-header">
		<a class="brand" href="{{ url('/') }}">
			<img class="brand-logo" src="{{ asset('images/sapalogo.png') }}" alt="SAPA - Sistem Aspirasi dan Pengaduan Masyarakat">
		</a>
		<a class="staff-link" href="{{ route('staff.login') }}">
			<span class="staff-icon">&#128100;</span>Portal Petugas
		</a>
	</header>

	<main class="form-shell" style="max-width: 820px;">
		<p class="eyebrow">PELACAKAN STATUS ADUAN</p>
		<h1>Pantau perkembangan laporan</h1>
		<p class="form-intro">Masukkan kode tiket unik yang Anda terima (contoh: <code>SAPA-AB12CD34</code>) untuk melihat status penanganan terkini oleh petugas wilayah.</p>

		<form class="report-form" method="GET" action="{{ route('reports.track') }}" style="margin-top: 24px; padding: 22px;">
			<div style="display: flex; gap: 12px; flex-wrap: wrap;">
				<input required name="kode" value="{{ $trackingCode }}" type="text" placeholder="Masukkan kode tiket (misal: SAPA-AB12CD34)" style="flex: 1; min-width: 240px; font-weight: 700; text-transform: uppercase;">
				<button class="button button-primary" type="submit" style="padding: 13px 24px;">Lacak Laporan <span>&rarr;</span></button>
			</div>
		</form>

		@if ($trackingCode)
			@if ($report)
				<article class="report-item" style="grid-template-columns: 1fr; margin-top: 32px; border: 2px solid var(--line);">
					<div class="report-content">
						<div class="report-meta">
							<span class="status status-{{ $report->status }}" style="font-size: 13px; padding: 6px 12px;">{{ ucfirst($report->status) }}</span>
							<span>Didaftarkan: {{ $report->created_at->translatedFormat('d F Y, H:i') }} WIB</span>
							<span class="tracking-code" style="font-size: 14px;">{{ $report->tracking_code }}</span>
						</div>

						<h2 style="font-size: 24px; margin: 16px 0 8px;">{{ $report->title }}</h2>
						<p class="report-category" style="font-weight: 600; color: var(--green);">Kategori: {{ $report->category }} &middot; Lokasi: {{ $report->location }}</p>
						
						<div style="margin: 18px 0; padding: 16px; background: #fdfefe; border: 1px solid var(--line); border-radius: 8px;">
							<strong style="display: block; margin-bottom: 6px; font-size: 13px; color: var(--ink);">Deskripsi Aduan Warga:</strong>
							<p style="margin: 0; color: var(--muted); line-height: 1.7;">{{ $report->description }}</p>
						</div>

						@if ($report->staff_note)
							<div style="margin: 18px 0; padding: 16px; background: #eaf4fd; border: 1px solid #c0dcf4; border-radius: 8px;">
								<strong style="display: block; margin-bottom: 6px; font-size: 13px; color: var(--blue);">&#9998; Catatan Tindak Lanjut Petugas:</strong>
								<p style="margin: 0; color: var(--ink); line-height: 1.7;">{{ $report->staff_note }}</p>
								@if ($report->handler)
									<small style="display: block; margin-top: 8px; color: var(--muted);">Ditangani oleh: {{ $report->handler->name }}</small>
								@endif
							</div>
						@endif

						<div style="margin-top: 28px; padding-top: 20px; border-top: 1px solid var(--line);">
							<h3 style="font-size: 16px; margin: 0 0 16px; color: var(--ink);">&#128340; Linimasa Riwayat Penanganan:</h3>
							<div style="display: grid; gap: 14px;">
								@forelse ($report->statusLogs as $log)
									<div style="display: flex; gap: 14px; align-items: flex-start; padding: 12px; background: #fff; border: 1px solid #e2eae4; border-radius: 8px;">
										<span class="status status-{{ $log->status }}" style="font-size: 11px;">{{ ucfirst($log->status) }}</span>
										<div style="flex: 1;">
											<div style="display: flex; justify-content: space-between; gap: 10px; font-size: 11px; color: var(--muted);">
												<span>{{ $log->created_at->translatedFormat('d M Y, H:i') }} WIB</span>
												@if ($log->user)
													<span>Oleh: {{ $log->user->name }}</span>
												@endif
											</div>
											@if ($log->staff_note)
												<p style="margin: 6px 0 0; font-size: 12px; color: var(--ink); line-height: 1.5;">{{ $log->staff_note }}</p>
											@endif
										</div>
									</div>
								@empty
									<p style="color: var(--muted); font-size: 12px; font-style: italic;">Belum ada catatan riwayat tambahan.</p>
								@endforelse
							</div>
						</div>
					</div>
				</article>
			@else
				<div class="alert alert-error" style="margin-top: 28px;">
					<strong>Laporan Tidak Ditemukan:</strong> Tidak ada laporan dengan nomor tiket <code>{{ $trackingCode }}</code>. Pastikan kode tiket yang Anda masukkan sudah sesuai.
				</div>
			@endif
		@endif

		<div style="margin-top: 40px; text-align: center;">
			<a class="text-link" href="{{ route('reports.create') }}">&larr; Buat laporan baru</a>
			&nbsp;&middot;&nbsp;
			<a class="text-link" href="{{ url('/') }}">Kembali ke Beranda</a>
		</div>
	</main>
</body>
</html>
