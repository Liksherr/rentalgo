<div class="table-wrap">
    <table>
        <thead><tr><th>Kode booking</th><th>Kendaraan</th><th>Penyewa</th><th>Periode</th><th>Total</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @forelse ($rentals as $rental)
            <tr>
                <td><strong>{{ $rental->booking_code }}</strong></td>
                <td>{{ $rental->vehicle->brand }} {{ $rental->vehicle->model }}</td>
                <td>{{ $rental->user->name }}</td>
                <td>{{ $rental->starts_on->format('d M Y') }} – {{ $rental->ends_on->format('d M Y') }}</td>
                <td>Rp{{ number_format((float) $rental->total_amount, 0, ',', '.') }}</td>
                <td><span class="status status-{{ $rental->status }}">{{ ucfirst($rental->status) }}</span></td>
                <td><a class="text-link" href="{{ route('rentals.show', $rental) }}">Detail</a></td>
            </tr>
        @empty
            <tr><td colspan="7" class="empty-cell">Belum ada transaksi rental.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
