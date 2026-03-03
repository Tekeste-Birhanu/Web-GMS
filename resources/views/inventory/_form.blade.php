@props(['part' => null, 'categories' => []])

<div>
    <x-input-label for="name" :value="__('Part Name')" />
    <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $part?->name)" required />
    <x-input-error class="mt-2" :messages="$errors->get('name')" />
</div>

<div>
    <x-input-label for="category" :value="__('Category')" />
    <select id="category" name="category" class="mt-1 block w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500" required>
        <option value="">Select category</option>
        @foreach ($categories as $category)
            <option value="{{ $category }}" @selected(old('category', $part?->category) === $category)>{{ $category }}</option>
        @endforeach
    </select>
    <x-input-error class="mt-2" :messages="$errors->get('category')" />
</div>

@if ($part)
    <div>
        <x-input-label for="sku_preview" :value="__('SKU (System Generated)')" />
        <x-text-input id="sku_preview" type="text" class="mt-1 block w-full bg-gray-50" :value="$part->sku" disabled />
    </div>
@else
    <p class="text-xs text-gray-500">SKU will be generated automatically after you create this part.</p>
@endif

<div>
    <x-input-label for="unit" :value="__('Unit (pcs, liter, set...)')" />
    <x-text-input id="unit" name="unit" type="text" class="mt-1 block w-full" :value="old('unit', $part?->unit ?? 'pcs')" required />
    <x-input-error class="mt-2" :messages="$errors->get('unit')" />
</div>

<div class="grid grid-cols-1 md:grid-cols-3 gap-4">
    <div>
        <x-input-label for="quantity_on_hand" :value="__('Quantity On Hand')" />
        <x-text-input id="quantity_on_hand" name="quantity_on_hand" type="number" min="0" class="mt-1 block w-full" :value="old('quantity_on_hand', $part?->quantity_on_hand ?? 0)" required />
        <x-input-error class="mt-2" :messages="$errors->get('quantity_on_hand')" />
    </div>

    <div>
        <x-input-label for="reorder_level" :value="__('Reorder Level')" />
        <x-text-input id="reorder_level" name="reorder_level" type="number" min="0" class="mt-1 block w-full" :value="old('reorder_level', $part?->reorder_level ?? 0)" required />
        <x-input-error class="mt-2" :messages="$errors->get('reorder_level')" />
    </div>

    <div>
        <x-input-label for="unit_cost" :value="__('Unit Cost')" />
        <x-text-input id="unit_cost" name="unit_cost" type="number" min="0" step="0.01" class="mt-1 block w-full" :value="old('unit_cost', $part?->unit_cost ?? 0)" required />
        <x-input-error class="mt-2" :messages="$errors->get('unit_cost')" />
    </div>
</div>

<div class="flex items-center gap-2">
    <input type="hidden" name="is_active" value="0">
    <input id="is_active" name="is_active" type="checkbox" value="1" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" @checked(old('is_active', $part?->is_active ?? true))>
    <x-input-label for="is_active" :value="__('Active Part')" />
</div>
