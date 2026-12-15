@extends('layouts.app')

@section('title', 'Rental '.$rental->booking_code)

@section('content')
    <div class="section-heading">
        <div><p class="eyebrow">Kode booking</p><h1>{{ $rental->booking_code }}</h1></div>
        <span class="status status-{{ $rental->status }}">{{ ucfirst($rental->status) }}</span>
    </div>
    <div class="detail-grid">
        <section class="form-card">
            <h2>{{ $rental->vehicle->brand }} {{ $rental->vehicle->model }}</h2>
            <p class="muted">{{ $rental->vehicle->plate_number }} · {{ $rental->vehicle->category->name }}</p>
            <dl class="data-list">
                <div><dt>Penyewa</dt><dd>{{ $rental->user->name }}</dd></div>
                <div><dt>Periode</dt><dd>{{ $rental->starts_on->format('d M Y') }} – {{ $rental->ends_on->format('d M Y') }}</dd></div>
                <div><dt>Durasi</dt><dd>{{ $rental->rental_days }} hari</dd></div>
                <div><dt>Tarif harian</dt><dd>Rp{{ number_format((float) $rental->daily_rate, 0, ',', '.') }}</dd></div>
                <div><dt>Total</dt><dd><strong>Rp{{ number_format((float) $rental->total_amount, 0, ',', '.') }}</strong></dd></div>
            </dl>
            <h3>Dokumen penyewa</h3>
            @if ($rental->identity_document_path)
                <a class="text-link" href="{{ route('rentals.documents', [$rental, 'identity']) }}">Unduh dokumen identitas</a><br>
            @endif
            @if ($rental->license_document_path)
                <a class="text-link" href="{{ route('rentals.documents', [$rental, 'license']) }}">Unduh SIM</a>
            @endif
            @if ($rental->status === 'pending' && auth()->user()->id === $rental->user_id)
                <form class="payment-form" method="POST" enctype="multipart/form-data" action="{{ route('rentals.payment', $rental) }}">
                    @csrf
                    <h3>Unggah bukti pembayaran</h3>
                    <label>Metode pembayaran
                        <select name="method" required>
                            <option value="bank_transfer">Transfer bank</option>
                            <option value="e_wallet">E-wallet</option>
                            <option value="cash">Tunai</option>
                        </select>
                    </label>
                    <label>Bukti pembayaran
                        <input name="proof" type="file" accept=".jpg,.jpeg,.png,.pdf" required>
                    </label>
                    <button class="button" type="submit">Kirim bukti</button>
                </form>
            @endif
            @if (auth()->user()->hasRole('admin', 'staff') && $rental->status === 'ongoing')
                <form class="payment-form" method="POST" action="{{ route('rentals.return', $rental) }}">
                    @csrf
                    <h3>Catat pengembalian & inspeksi</h3>
                    <label>Tanggal dan waktu kembali
                        <input name="returned_at" type="datetime-local" value="{{ now()->format('Y-m-d\TH:i') }}" required>
                    </label>
                    <label>Kondisi kendaraan
                        <select name="condition" required>
                            <option value="good">Baik</option>
                            <option value="minor_damage">Kerusakan ringan</option>
                            <option value="major_damage">Kerusakan berat</option>
                        </select>
                    </label>
                    <label>Denda kerusakan (Rp)
                        <input name="damage_fee" type="number" min="0" step="1000" value="0">
                    </label>
                    <label>Catatan inspeksi
                        <textarea name="notes" rows="3"></textarea>
                    </label>
                    <button class="button" type="submit">Simpan pengembalian</button>
                </form>
            @endif
            @if ($rental->vehicleReturn)
                <h3>Hasil inspeksi</h3>
                <p>{{ ucfirst(str_replace('_', ' ', $rental->vehicleReturn->condition)) }} · Kembali {{ $rental->vehicleReturn->returned_at->format('d M Y H:i') }}</p>
                <p>Denda keterlambatan: Rp{{ number_format((float) $rental->vehicleReturn->late_fee, 0, ',', '.') }}</p>
                <p>Denda kerusakan: Rp{{ number_format((float) $rental->vehicleReturn->damage_fee, 0, ',', '.') }}</p>
            @endif
        </section>
        <aside class="form-card">
            <h2>Pembayaran</h2>
            @forelse ($rental->payments as $payment)
                <div class="payment-row">
                    <div><strong>{{ ucfirst(str_replace('_', ' ', $payment->method)) }}</strong><br><span class="muted">Rp{{ number_format((float) $payment->amount, 0, ',', '.') }}</span></div>
                    <span class="status status-{{ $payment->status }}">{{ ucfirst($payment->status) }}</span>
                </div>
                @if ($payment->proof_path)
                    <a class="text-link" href="{{ route('rentals.documents', [$rental, 'payment']) }}">Lihat bukti pembayaran</a>
                @endif
                @if (auth()->user()->hasRole('admin') && $payment->status === 'pending')
                    <div class="button-row">
                        @foreach (['paid' => 'Verifikasi', 'rejected' => 'Tolak'] as $value => $label)
                            <form method="POST" action="{{ route('payments.verify', $payment) }}">
                                @csrf
                                <input type="hidden" name="status" value="{{ $value }}">
                                <button class="button {{ $value === 'rejected' ? 'button-secondary' : '' }}" type="submit">{{ $label }}</button>
                            </form>
                        @endforeach
                    </div>
                @endif
            @empty
                <p class="muted">Belum ada pembayaran.</p>
            @endforelse
            @if (auth()->user()->hasRole('admin', 'staff') && in_array($rental->status, ['pending', 'confirmed'], true))
                <form class="payment-form" method="POST" action="{{ route('rentals.update', $rental) }}">
                    @csrf
                    @method('PUT')
                    <label>Perbarui status
                        <select name="status">
                            @foreach ($rental->status === 'pending' ? ['confirmed', 'cancelled'] : ['ongoing', 'cancelled'] as $status)
                                <option value="{{ $status }}" @selected($rental->status === $status)>{{ ucfirst($status) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <button class="button button-secondary" type="submit">Simpan status</button>
                </form>
            @elseif ($rental->status === 'pending' && auth()->user()->id === $rental->user_id)
                <form method="POST" action="{{ route('rentals.update', $rental) }}">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="status" value="cancelled">
                    <button class="button button-secondary" type="submit">Batalkan permohonan</button>
                </form>
            @endif
        </aside>
    </div>
@endsection
