<div class="form-group mb-3">
    <label class="form-label">Bundle Items (SKUs)</label>
    <div id="bundle-items-container">
        @if(isset($items) && $items->count() > 0)
            @foreach($items as $index => $item)
                <div class="bundle-item-row mb-2 p-3 border rounded" data-index="{{ $index }}">
                    <div class="row g-3">
                        <div class="col-md-5">
                            <label class="form-label small">SKU</label>
                            <select name="items[{{ $index }}][sku_id]" class="form-select" required>
                                <option value="">Select SKU</option>
                                @foreach($availableSkus as $sku)
                                    <option value="{{ $sku->id }}" {{ $item->sku_id == $sku->id ? 'selected' : '' }}>
                                        {{ $sku->sku }} - {{ $sku->name ?: 'N/A' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small">Quantity</label>
                            <input type="number" name="items[{{ $index }}][quantity]" 
                                   class="form-control" 
                                   value="{{ $item->quantity ?? 1 }}" 
                                   min="1" 
                                   required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small">Order</label>
                            <input type="number" name="items[{{ $index }}][order]" 
                                   class="form-control" 
                                   value="{{ $item->order ?? $index }}" 
                                   min="0">
                        </div>
                        <div class="col-md-1 d-flex align-items-end">
                            <button type="button" class="btn btn-sm btn-danger remove-item" onclick="removeBundleItem(this)">
                                <i class="ti ti-trash"></i>
                            </button>
                        </div>
                    </div>
                </div>
            @endforeach
        @else
            <div class="bundle-item-row mb-2 p-3 border rounded" data-index="0">
                <div class="row g-3">
                    <div class="col-md-5">
                        <label class="form-label small">SKU</label>
                        <select name="items[0][sku_id]" class="form-select" required>
                            <option value="">Select SKU</option>
                            @foreach($availableSkus as $sku)
                                <option value="{{ $sku->id }}">
                                    {{ $sku->sku }} - {{ $sku->name ?: 'N/A' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small">Quantity</label>
                        <input type="number" name="items[0][quantity]" 
                               class="form-control" 
                               value="1" 
                               min="1" 
                               required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small">Order</label>
                        <input type="number" name="items[0][order]" 
                               class="form-control" 
                               value="0" 
                               min="0">
                    </div>
                    <div class="col-md-1 d-flex align-items-end">
                        <button type="button" class="btn btn-sm btn-danger remove-item" onclick="removeBundleItem(this)">
                            <i class="ti ti-trash"></i>
                        </button>
                    </div>
                </div>
            </div>
        @endif
    </div>
    <button type="button" class="btn btn-sm btn-primary mt-2" onclick="addBundleItem()">
        <i class="ti ti-plus me-1"></i> Add SKU
    </button>
</div>

<script>
    let bundleItemIndex = {{ isset($items) && $items->count() > 0 ? $items->count() : 1 }};

    function addBundleItem() {
        const container = document.getElementById('bundle-items-container');
        const template = container.querySelector('.bundle-item-row').cloneNode(true);
        
        // Update index
        template.setAttribute('data-index', bundleItemIndex);
        
        // Update input names
        template.querySelectorAll('input, select').forEach(input => {
            const name = input.getAttribute('name');
            if (name) {
                input.setAttribute('name', name.replace(/\[\d+\]/, '[' + bundleItemIndex + ']'));
            }
        });
        
        // Reset values
        template.querySelectorAll('input[type="number"]').forEach(input => {
            if (input.name.includes('quantity')) {
                input.value = 1;
            } else if (input.name.includes('order')) {
                input.value = bundleItemIndex;
            }
        });
        
        template.querySelectorAll('select').forEach(select => {
            select.value = '';
        });
        
        container.appendChild(template);
        bundleItemIndex++;
    }

    function removeBundleItem(button) {
        const container = document.getElementById('bundle-items-container');
        if (container.children.length > 1) {
            button.closest('.bundle-item-row').remove();
        } else {
            alert('At least one item is required.');
        }
    }
</script>






