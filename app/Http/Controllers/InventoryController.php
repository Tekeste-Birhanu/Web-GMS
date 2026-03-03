<?php

namespace App\Http\Controllers;

use App\Models\Part;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InventoryController extends Controller
{
    private const CATEGORIES = [
        'Engine',
        'Brake',
        'Electrical',
        'Suspension',
        'Transmission',
        'Body',
        'Fluids',
        'Tires',
        'General',
    ];

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $parts = Part::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('name', 'like', '%'.$search.'%')
                        ->orWhere('sku', 'like', '%'.$search.'%')
                        ->orWhere('category', 'like', '%'.$search.'%');
                });
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('inventory.index', [
            'parts' => $parts,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('inventory.create', [
            'categories' => self::CATEGORIES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePart($request);

        Part::create([
            ...$validated,
            'sku' => $this->generateSku($validated['category']),
        ]);

        return redirect()->route('inventory.index')->with('status', 'part-created');
    }

    public function edit(Part $part): View
    {
        return view('inventory.edit', [
            'part' => $part,
            'categories' => self::CATEGORIES,
        ]);
    }

    public function update(Request $request, Part $part): RedirectResponse
    {
        $validated = $this->validatePart($request);

        $part->update($validated);

        return redirect()->route('inventory.index')->with('status', 'part-updated');
    }

    public function toggleStatus(Part $part): RedirectResponse
    {
        $part->update([
            'is_active' => ! $part->is_active,
        ]);

        return back()->with('status', $part->is_active ? 'part-activated' : 'part-deactivated');
    }

    private function validatePart(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', Rule::in(self::CATEGORIES)],
            'unit' => ['required', 'string', 'max:20'],
            'quantity_on_hand' => ['required', 'integer', 'min:0'],
            'reorder_level' => ['required', 'integer', 'min:0'],
            'unit_cost' => ['required', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);
    }

    private function generateSku(string $category): string
    {
        $prefix = strtoupper((string) Str::of($category)->replace(' ', '')->substr(0, 3));

        $latestSku = Part::query()
            ->where('sku', 'like', $prefix.'-%')
            ->latest('id')
            ->value('sku');

        $nextNumber = 1;
        if (is_string($latestSku) && preg_match('/-(\d+)$/', $latestSku, $matches) === 1) {
            $nextNumber = ((int) $matches[1]) + 1;
        }

        return sprintf('%s-%05d', $prefix, $nextNumber);
    }
}
