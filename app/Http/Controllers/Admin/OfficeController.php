<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Office;
use Illuminate\Http\Request;

class OfficeController extends Controller
{
    public function index()
    {
        return view('admin.offices.index', [
            'offices' => Office::withCount('users')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $office = Office::create($this->validated($request));
        AuditLog::record('office.created', $office, 'Lokasi kerja '.$office->name.' ditambahkan.');

        return back()->with('success', 'Lokasi kerja dan area GPS berhasil ditambahkan.');
    }

    public function update(Request $request, Office $office)
    {
        $office->update($this->validated($request));
        AuditLog::record('office.updated', $office, 'Lokasi dan radius GPS '.$office->name.' diperbarui.');

        return back()->with('success', 'Koordinat dan radius GPS berhasil diperbarui.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:500'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'radius_meters' => ['required', 'integer', 'between:20,5000'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
