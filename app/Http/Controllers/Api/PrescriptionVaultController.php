<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Prescription;
use App\Support\PrivateFiles;
use Illuminate\Http\Request;

/**
 * Prescription vault: the patient's earlier prescriptions with a name and a
 * valid-until date, so a repeat order needs no new photo. The repeat order
 * itself goes through POST /prescriptions with reorder_of.
 */
class PrescriptionVaultController extends Controller
{
    public function index(Request $request)
    {
        $today = now()->startOfDay();

        $items = Prescription::with('files')
            ->where('user_id', $request->user()->id)
            ->whereNull('reorder_of') // repeat orders point back to the original
            ->latest()
            ->limit(100)
            ->get()
            ->map(fn (Prescription $p) => [
                'id' => $p->id,
                'title' => $p->title,
                'valid_until' => $p->valid_until?->format('Y-m-d'),
                'is_expired' => $p->valid_until ? $p->valid_until->lt($today) : false,
                'created_at' => $p->created_at?->toIso8601String(),
                'file_urls' => $p->files->map(fn ($f) => PrivateFiles::url($f->file_path))->filter()->values(),
                'reorders' => Prescription::where('reorder_of', $p->id)->count(),
            ]);

        return response()->json(['success' => true, 'data' => $items]);
    }

    public function update($id, Request $request)
    {
        $prescription = Prescription::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $data = $request->validate([
            'title' => 'nullable|string|max:120',
            'valid_until' => 'nullable|date_format:Y-m-d',
        ]);

        $prescription->update($data);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $prescription->id,
                'title' => $prescription->title,
                'valid_until' => $prescription->valid_until?->format('Y-m-d'),
            ],
        ]);
    }
}
