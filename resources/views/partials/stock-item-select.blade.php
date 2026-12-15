<div class="mb-3">
    <label for="item_id" class="form-label">Item</label>
    <select id="item_id" name="item_id" required class="form-select @error('item_id') is-invalid @enderror">
        <option value="">Choose item…</option>
        @foreach ($items as $item)
            <option value="{{ $item->id }}" @selected(old('item_id', request('item_id')) == $item->id)>
                {{ $item->code }} — {{ $item->name }} (in stock: {{ $item->stock }} {{ $item->unit }})
            </option>
        @endforeach
    </select>
    @error('item_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>
