<?php

namespace App\Http\Controllers;

use App\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VehicleController extends Controller
{
    public function index(Request $request): View
    {
        $vehicles = Vehicle::query()
            ->where('user_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->paginate(10);

        return view('vehicles.index', [
            'vehicles' => $vehicles,
        ]);
    }

    public function create(): View
    {
        return view('vehicles.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateVehicle($request);

        Vehicle::create([
            ...$validated,
            'user_id' => $request->user()->id,
        ]);

        return redirect()->route('vehicles.index')->with('status', 'vehicle-created');
    }

    public function edit(Request $request, Vehicle $vehicle): View
    {
        $this->authorizeOwnership($request, $vehicle);

        return view('vehicles.edit', [
            'vehicle' => $vehicle,
        ]);
    }

    public function update(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $this->authorizeOwnership($request, $vehicle);

        $validated = $this->validateVehicle($request, $vehicle->id);

        $vehicle->update($validated);

        return redirect()->route('vehicles.index')->with('status', 'vehicle-updated');
    }

    public function destroy(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $this->authorizeOwnership($request, $vehicle);

        if ($vehicle->serviceRequests()->exists()) {
            return back()->withErrors([
                'vehicle' => 'This vehicle is linked to service requests and cannot be deleted.',
            ]);
        }

        $vehicle->delete();

        return redirect()->route('vehicles.index')->with('status', 'vehicle-deleted');
    }

    private function validateVehicle(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'plate_number' => [
                'required',
                'string',
                'max:30',
                Rule::unique('vehicles', 'plate_number')->ignore($ignoreId),
            ],
            'make' => ['required', 'string', 'max:80'],
            'model' => ['required', 'string', 'max:120'],
            'year' => ['nullable', 'integer', 'min:1950', 'max:2100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
    }

    private function authorizeOwnership(Request $request, Vehicle $vehicle): void
    {
        if ((int) $vehicle->user_id !== (int) $request->user()->id) {
            abort(403);
        }
    }
}
