<?php

namespace App\Http\Controllers;

use App\Http\Requests\PaymentRequest;
use App\Models\Payment;
use App\Models\Rental;
use App\Services\RentalBookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PaymentController extends Controller
{
    public function store(PaymentRequest $request, Rental $rental): RedirectResponse
    {
        abort_unless($rental->user_id === $request->user()->id, 403);
        abort_unless($rental->status === 'pending', 409);

        $path = $request->file('proof')->store('payment-proofs', 'local');
        try {
            $oldPath = DB::transaction(function () use ($request, $rental, $path): ?string {
                $payment = $rental->payments()->latest()->lockForUpdate()->first();
                $oldPath = $payment?->proof_path;
                if ($payment && $payment->status !== 'paid') {
                    $payment->update([
                        'method' => $request->validated('method'),
                        'amount' => $rental->total_amount,
                        'status' => 'pending',
                        'proof_path' => $path,
                        'paid_at' => now(),
                        'verified_by' => null,
                        'verified_at' => null,
                    ]);
                } else {
                    $rental->payments()->create([
                        'method' => $request->validated('method'),
                        'amount' => $rental->total_amount,
                        'status' => 'pending',
                        'proof_path' => $path,
                        'paid_at' => now(),
                    ]);
                }

                return $oldPath;
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }
        if ($oldPath && $oldPath !== $path) {
            Storage::disk('local')->delete($oldPath);
        }

        return redirect()->route('rentals.show', $rental)->with('success', 'Bukti pembayaran terkirim untuk diverifikasi.');
    }

    public function verify(Request $request, Payment $payment, RentalBookingService $bookingService): RedirectResponse
    {
        abort_unless($request->user()->hasRole('admin'), 403);
        $data = $request->validate(['status' => ['required', 'in:paid,rejected']]);
        $payment->update([
            'status' => $data['status'],
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
        ]);

        if ($data['status'] === 'paid' && $payment->rental->status === 'pending') {
            $payment->rental->update(['status' => 'confirmed']);
            $bookingService->syncVehicleStatus($payment->rental->vehicle);
        }

        return back()->with('success', 'Pembayaran berhasil diverifikasi.');
    }
}
