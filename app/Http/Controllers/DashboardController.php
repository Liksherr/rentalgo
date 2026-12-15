<?php

namespace App\Http\Controllers;

use App\Models\Rental;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $rentals = Rental::query()
            ->with(['vehicle.category', 'user'])
            ->when(! $user->hasRole('admin', 'staff'), fn ($query) => $query->where('user_id', $user->id))
            ->latest()
            ->limit(8)
            ->get();

        return view('dashboard', [
            'rentals' => $rentals,
            'vehicleCount' => Vehicle::count(),
            'pendingRentals' => Rental::where('status', 'pending')
                ->when(! $user->hasRole('admin', 'staff'), fn ($query) => $query->where('user_id', $user->id))
                ->count(),
            'activeRentals' => Rental::whereIn('status', ['confirmed', 'ongoing'])
                ->when(! $user->hasRole('admin', 'staff'), fn ($query) => $query->where('user_id', $user->id))
                ->count(),
        ]);
    }
}
