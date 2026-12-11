<div class="mb-3">
<label for="preparation_days" class="form-label">Additional preparation days</label>
<input class="form-control" type="number" id="preparation_days" name="preparation_days" min="0" max="90" required value="{{ old('preparation_days', $product->preparation_days ?? 0) }}">
<small class="text-muted">Added to the estimated transit time. Enter 0 for ready-to-dispatch products.</small>
@error('preparation_days')<div class="text-danger">{{ $message }}</div>@enderror
</div>
