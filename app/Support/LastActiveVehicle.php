<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class LastActiveVehicle
{
    /**
     * Resolve the vehicle ID last opened on History / Vehicle Info (session first, then 30-day cookie).
     * Only returns an ID that exists in the vehicles list the current user is allowed to pick from.
     *
     * @param  Collection|iterable  $vehicles  Vehicles available to the current user for selection.
     */
    public static function resolveId(Request $request, $vehicles): ?int
    {
        $rememberedId = session('last_active_vehicle_id') ?: $request->cookie('last_active_vehicle_id');
        if (!$rememberedId || !is_numeric($rememberedId)) {
            return null;
        }

        $rememberedId = (int) $rememberedId;
        $available = collect($vehicles);

        return $available->contains(fn ($v) => (int) $v->id === $rememberedId)
            ? $rememberedId
            : null;
    }
}
