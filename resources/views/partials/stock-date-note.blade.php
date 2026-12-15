<div class="row g-3 mb-4">
    <div class="col-sm-5">
        <label for="date" class="form-label">Date</label>
        <input id="date" name="date" type="date" required max="{{ now()->toDateString() }}"
               value="{{ old('date', now()->toDateString()) }}"
               class="form-control @error('date') is-invalid @enderror">
        @error('date') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-sm-7">
        <label for="note" class="form-label">Note <span class="text-body-secondary">(optional)</span></label>
        <input id="note" name="note" type="text" maxlength="255" value="{{ old('note') }}"
               class="form-control @error('note') is-invalid @enderror">
        @error('note') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>
