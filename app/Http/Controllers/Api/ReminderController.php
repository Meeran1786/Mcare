<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Reminder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ReminderController extends Controller
{
    private function normalizeTimezone(?string $timezone): string
    {
        $timezone = trim((string) $timezone);

        if ($timezone === '' || $timezone === 'Asia/Calcutta') {
            return 'Asia/Kolkata';
        }

        return in_array($timezone, timezone_identifiers_list(), true)
            ? $timezone
            : 'Asia/Kolkata';
    }

    /** A new tablet count restarts the estimate and allows a new refill alert. */
    private function pillFields(Request $request): array
    {
        $fields = [];
        if ($request->has('pills_per_dose') && $request->pills_per_dose !== null) {
            $fields['pills_per_dose'] = $request->pills_per_dose;
        }
        if ($request->has('pills_left')) {
            $fields['pills_left'] = $request->pills_left;
            $fields['pills_counted_at'] = $request->pills_left === null ? null : now();
            $fields['refill_alerted_at'] = null;
        }
        return $fields;
    }

    public function index(Request $request)
    {
        $user = $request->user();

        $reminders = Reminder::where('user_id', $user->id)
            ->latest()
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'time' => $item->formatted_time,
                    'raw_time' => $item->time,
                    'days' => $item->days,
                    'days_text' => $item->days_text,
                    'note' => $item->note,
                    'medicine_name' => $item->medicine_name,
                    'timezone' => $item->timezone ?: config('app.timezone'),
                    'is_active' => $item->is_active,
                    'pills_left' => $item->pillsRemaining() === null ? null : (int) floor($item->pillsRemaining()),
                    'pills_per_dose' => $item->pills_per_dose,
                    'days_left' => $item->daysLeft(),
                    'pill_photo_url' => \App\Support\PrivateFiles::url($item->pill_photo),
                    'pill_color' => $item->pill_color,
                    'pill_shape' => $item->pill_shape,
                ];
            });

        $eligibleOrderStatuses = ['delivered', 'completed'];
        $hasOrders = $user->orders()
            ->whereIn('status', $eligibleOrderStatuses)
            ->exists();

        return response()->json([
            'success' => true,
            'data' => $reminders,
            'has_orders' => $hasOrders,
            'eligible_order_statuses' => $eligibleOrderStatuses
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'time' => 'required|date_format:H:i',
            'days' => 'required|array|min:1',
            'days.*' => 'in:Sun,Mon,Tue,Wed,Thu,Fri,Sat',
            'timezone' => 'nullable|string|max:80',
            'note' => 'nullable|string|max:255',
            'medicine_name' => 'nullable|string|max:255',
            'pills_left' => 'nullable|integer|min:0|max:10000',
            'pills_per_dose' => 'nullable|numeric|min:0.25|max:20',
            'pill_color' => 'nullable|in:'.implode(',', Reminder::PILL_COLORS),
            'pill_shape' => 'nullable|in:'.implode(',', Reminder::PILL_SHAPES),
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first()
            ], 422);
        }

        $reminder = Reminder::create([
            'user_id' => $request->user()->id,
            'time' => $request->time,
            'days' => $request->days,
            'timezone' => $this->normalizeTimezone($request->timezone),
            'note' => $request->note,
            'medicine_name' => $request->medicine_name,
            'pill_color' => $request->pill_color,
            'pill_shape' => $request->pill_shape,
            'is_active' => true
        ] + $this->pillFields($request));

        return response()->json([
            'success' => true,
            'message' => 'Reminder created successfully',
            'data' => $reminder
        ]);
    }

    public function update($id, Request $request)
    {
        $reminder = Reminder::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $validator = Validator::make($request->all(), [
            'time' => 'nullable|date_format:H:i',
            'days' => 'nullable|array',
            'days.*' => 'in:Sun,Mon,Tue,Wed,Thu,Fri,Sat',
            'timezone' => 'nullable|string|max:80',
            'note' => 'nullable|string|max:255',
            'medicine_name' => 'nullable|string|max:255',
            'is_active' => 'nullable|boolean',
            'pills_left' => 'nullable|integer|min:0|max:10000',
            'pills_per_dose' => 'nullable|numeric|min:0.25|max:20',
            'pill_color' => 'nullable|in:'.implode(',', Reminder::PILL_COLORS),
            'pill_shape' => 'nullable|in:'.implode(',', Reminder::PILL_SHAPES),
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first()
            ], 422);
        }

        $data = $request->only([
            'time',
            'days',
            'note',
            'medicine_name',
            'is_active',
            'pill_color',
            'pill_shape',
        ]);

        if ($request->has('timezone')) {
            $data['timezone'] = $this->normalizeTimezone($request->timezone);
        }

        $reminder->update($data + $this->pillFields($request));

        return response()->json([
            'success' => true,
            'message' => 'Reminder updated successfully',
            'data' => $reminder
        ]);
    }

    public function toggle($id, Request $request)
    {
        $reminder = Reminder::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $reminder->is_active = !$reminder->is_active;
        $reminder->save();

        return response()->json([
            'success' => true,
            'message' => 'Reminder status updated',
            'data' => [
                'id' => $reminder->id,
                'is_active' => $reminder->is_active
            ]
        ]);
    }

    public function destroy($id, Request $request)
    {
        $reminder = Reminder::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        \App\Support\PrivateFiles::delete($reminder->pill_photo);
        $reminder->delete();

        return response()->json([
            'success' => true,
            'message' => 'Reminder deleted successfully'
        ]);
    }

    public function show($id, Request $request)
    {
        $reminder = Reminder::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        return response()->json([
            'success' => true,
            'data' => $reminder
        ]);
    }

    /** Photo of the strip or tablet, shown on the alarm so the right one is taken. */
    public function storePillPhoto($id, Request $request)
    {
        $reminder = Reminder::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $validator = Validator::make($request->all(), [
            'photo' => 'required|file|mimes:jpg,jpeg,png,webp|max:5120',
        ]);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        $old = $reminder->pill_photo;
        $reminder->pill_photo = $request->file('photo')->store('reminders/pills', \App\Support\PrivateFiles::DISK);
        $reminder->save();
        \App\Support\PrivateFiles::delete($old);

        return response()->json([
            'success' => true,
            'data' => ['pill_photo_url' => \App\Support\PrivateFiles::url($reminder->pill_photo)],
        ]);
    }

    public function destroyPillPhoto($id, Request $request)
    {
        $reminder = Reminder::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        \App\Support\PrivateFiles::delete($reminder->pill_photo);
        $reminder->update(['pill_photo' => null]);

        return response()->json(['success' => true]);
    }
}
