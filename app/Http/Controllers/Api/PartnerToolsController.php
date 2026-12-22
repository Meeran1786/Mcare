<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\PharmacyMedicine;
use Illuminate\Http\Request;

/**
 * Mcare Partner tools: the "show my pharmacy on maqsusi.care" settings and
 * the medicine listing (shared list; each pharmacy ticks what it stocks).
 */
class PartnerToolsController extends Controller
{
    public function updateWebsite(Request $request)
    {
        $data = $request->validate([
            'show_on_website' => 'required|boolean',
            'delivery_radius_km' => 'nullable|integer|min:1|max:50',
            'service_pincodes' => 'nullable|array|max:30',
            'service_pincodes.*' => 'digits:6',
        ]);

        $pharmacy = $this->pharmacy($request);
        if (!$pharmacy) {
            return response()->json(['success' => false, 'message' => 'Pharmacy not found.'], 404);
        }

        $pharmacy->update([
            'show_on_website' => $data['show_on_website'],
            'delivery_radius_km' => $data['delivery_radius_km'] ?? null,
            'service_pincodes' => array_values(array_unique($data['service_pincodes'] ?? [])) ?: null,
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'show_on_website' => (bool) $pharmacy->show_on_website,
                'delivery_radius_km' => $pharmacy->delivery_radius_km,
                'service_pincodes' => $pharmacy->service_pincodes ?? [],
                // Only verified pharmacies are listed; the app says so.
                'is_listed' => $pharmacy->is_verified && $pharmacy->show_on_website,
            ],
        ]);
    }

    /**
     * Without a search: what this pharmacy stocks, then the common medicines
     * it hasn't ticked yet. With ?q=: matching medicines from the whole list.
     */
    public function medicines(Request $request)
    {
        $pharmacy = $this->pharmacy($request);
        if (!$pharmacy) {
            return response()->json(['success' => false, 'message' => 'Pharmacy not found.'], 404);
        }

        $q = trim((string) $request->query('q', ''));
        $mine = PharmacyMedicine::where('pharmacy_id', $pharmacy->id)->get()->keyBy('medicine_id');

        if ($q !== '') {
            $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%';
            $list = Medicine::where(fn ($w) => $w->where('name', 'like', $like)->orWhere('generic_name', 'like', $like)->orWhere('brand', 'like', $like))
                ->orderBy('name')->limit(50)->get();
        } else {
            $stocked = Medicine::whereIn('id', $mine->keys())->orderBy('name')->get();
            $common = Medicine::where('is_common', true)->whereNotIn('id', $mine->keys())->orderBy('name')->limit(50)->get();
            $list = $stocked->concat($common);
        }

        $soon = now()->addDays(30)->toDateString();

        return response()->json([
            'success' => true,
            'data' => $list->map(function (Medicine $m) use ($mine, $soon) {
                $row = $mine->get($m->id);
                $expiry = $row?->expiry_date?->toDateString();

                return [
                    'id' => $m->id,
                    'name' => $m->name,
                    'strength' => $m->strength,
                    'form' => $m->form,
                    'generic_name' => $m->generic_name,
                    'needs_cold_chain' => $m->needs_cold_chain,
                    'in_stock' => (bool) ($row?->is_available),
                    'listed' => (bool) $row,
                    'price' => $row?->price,
                    'stock_quantity' => $row?->stock_quantity,
                    'expiry_date' => $expiry,
                    'expires_soon' => $expiry !== null && $expiry <= $soon,
                ];
            })->values(),
            'summary' => [
                'stocked' => $mine->where('is_available', true)->count(),
                'expiring_soon' => $mine->filter(fn ($r) => $r->expiry_date && $r->expiry_date->toDateString() <= $soon)->count(),
            ],
        ]);
    }

    /** Adds a medicine that isn't on the shared list yet, and ticks it. */
    public function addMedicine(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'strength' => 'nullable|string|max:60',
            'form' => 'nullable|in:' . implode(',', Medicine::FORMS),
        ]);

        $pharmacy = $this->pharmacy($request);
        if (!$pharmacy) {
            return response()->json(['success' => false, 'message' => 'Pharmacy not found.'], 404);
        }

        $name = preg_replace('/\s+/', ' ', trim($data['name']));
        $strength = isset($data['strength']) ? preg_replace('/\s+/', ' ', trim($data['strength'])) : null;

        $medicine = Medicine::whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->where(fn ($w) => $strength ? $w->whereRaw('LOWER(strength) = ?', [mb_strtolower($strength)]) : $w->whereNull('strength'))
            ->first()
            ?? Medicine::create([
                'name' => $name,
                'strength' => $strength ?: null,
                'form' => $data['form'] ?? null,
                'added_by_pharmacy_id' => $pharmacy->id,
            ]);

        PharmacyMedicine::updateOrCreate(
            ['pharmacy_id' => $pharmacy->id, 'medicine_id' => $medicine->id],
            ['is_available' => true]
        );

        return response()->json(['success' => true, 'data' => ['id' => $medicine->id]], 201);
    }

    /** Ticks or unticks a medicine, with optional price, quantity and expiry. */
    public function updateMedicine(Request $request, $id)
    {
        $data = $request->validate([
            'in_stock' => 'required|boolean',
            'price' => 'nullable|numeric|min:0|max:100000',
            'stock_quantity' => 'nullable|integer|min:0|max:100000',
            'expiry_date' => 'nullable|date_format:Y-m-d',
        ]);

        $pharmacy = $this->pharmacy($request);
        $medicine = Medicine::find($id);
        if (!$pharmacy || !$medicine) {
            return response()->json(['success' => false, 'message' => 'Not found.'], 404);
        }

        $row = PharmacyMedicine::updateOrCreate(
            ['pharmacy_id' => $pharmacy->id, 'medicine_id' => $medicine->id],
            [
                'is_available' => $data['in_stock'],
                'price' => $data['price'] ?? null,
                'stock_quantity' => $data['stock_quantity'] ?? 0,
                'expiry_date' => $data['expiry_date'] ?? null,
            ]
        );

        return response()->json(['success' => true, 'data' => $row]);
    }

    /** Takes a medicine off this pharmacy's list. */
    public function removeMedicine(Request $request, $id)
    {
        $pharmacy = $this->pharmacy($request);
        if ($pharmacy) {
            PharmacyMedicine::where('pharmacy_id', $pharmacy->id)->where('medicine_id', $id)->delete();
        }

        return response()->json(['success' => true]);
    }

    private function pharmacy(Request $request): ?Pharmacy
    {
        return Pharmacy::where('user_id', $request->user()->id)->first();
    }
}
