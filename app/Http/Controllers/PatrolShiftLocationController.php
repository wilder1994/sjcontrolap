<?php

namespace App\Http\Controllers;

use App\Models\PatrolShift;
use Illuminate\Http\Request;

class PatrolShiftLocationController extends Controller
{
    public function store(Request $request, PatrolShift $shift)
    {
        $this->authorize('update', $shift);

        if (!$shift->isOpen()) {
            return response()->json(['ok' => false, 'message' => 'El turno esta cerrado.'], 422);
        }

        $data = $request->validate([
            'latitude' => ['required', 'numeric'],
            'longitude' => ['required', 'numeric'],
            'accuracy' => ['nullable', 'numeric'],
            'recorded_at' => ['nullable', 'date'],
        ]);

        $shift->locations()->create([
            'recorded_at' => $data['recorded_at'] ?? now(),
            'latitude' => $data['latitude'],
            'longitude' => $data['longitude'],
            'accuracy' => $data['accuracy'] ?? null,
            'source' => 'browser',
        ]);

        return response()->json(['ok' => true]);
    }
}
