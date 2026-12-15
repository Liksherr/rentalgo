<?php

namespace App\Http\Controllers;

use App\Models\VehicleCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VehicleCategoryController extends Controller
{
    public function index(): View
    {
        return view('categories.index', ['categories' => VehicleCategory::withCount('vehicles')->orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:vehicle_categories,name'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);
        $data['slug'] = Str::slug($data['name']);
        VehicleCategory::create($data);

        return back()->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function update(Request $request, VehicleCategory $category): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('vehicle_categories', 'name')->ignore($category->id)],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);
        $data['slug'] = Str::slug($data['name']);
        $category->update($data);

        return back()->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroy(VehicleCategory $category): RedirectResponse
    {
        abort_if($category->vehicles()->exists(), 409, 'Kategori masih digunakan oleh kendaraan.');
        $category->delete();

        return back()->with('success', 'Kategori berhasil dihapus.');
    }
}
