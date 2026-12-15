<?php

namespace App\Http\Controllers;

use App\Models\Rental;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrivateRentalDocumentController extends Controller
{
    public function __invoke(Request $request, Rental $rental, string $kind): StreamedResponse
    {
        abort_unless(in_array($kind, ['identity', 'license', 'payment'], true), 404);
        abort_unless(
            $request->user()->hasRole('admin', 'staff') || $rental->user_id === $request->user()->id,
            403,
        );

        $path = match ($kind) {
            'identity' => $rental->identity_document_path,
            'license' => $rental->license_document_path,
            'payment' => $rental->payments()->latest()->value('proof_path'),
        };
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path);
    }
}
