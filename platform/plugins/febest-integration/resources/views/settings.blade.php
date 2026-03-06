@extends(BaseHelper::getAdminMasterLayoutTemplate())

@section('content')
    <div class="widget">
        <div class="widget-body">
            <form action="{{ route('febest-integration.settings.update') }}" method="POST">
                @csrf
                @method('PUT')

                <div class="form-group mb-3">
                    <label for="base_url">Base URL</label>
                    <input type="text" class="form-control" id="base_url" name="base_url" 
                           value="{{ old('base_url', $config['base_url'] ?? '') }}" 
                           placeholder="https://api.febest.eu/api-v2">
                    <small class="form-text text-muted">FEBEST API base URL</small>
                </div>

                <div class="form-group mb-3">
                    <label for="user">User (Email)</label>
                    <input type="email" class="form-control" id="user" name="user" 
                           value="{{ old('user', $config['user'] ?? '') }}">
                </div>

                <div class="form-group mb-3">
                    <label for="password">Password</label>
                    <input type="password" class="form-control" id="password" name="password" 
                           placeholder="Leave empty to keep current password">
                    <small class="form-text text-muted">Leave empty if you don't want to change the password</small>
                </div>

                <div class="form-group mb-3">
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" id="enabled" name="enabled" 
                               value="1" {{ old('enabled', $config['enabled'] ?? false) ? 'checked' : '' }}>
                        <label class="form-check-label" for="enabled">Enable FEBEST Integration</label>
                    </div>
                </div>

                <div class="form-group mb-3">
                    <label for="catalog_mode">Catalog Mode</label>
                    <select class="form-control" id="catalog_mode" name="catalog_mode">
                        <option value="db" {{ old('catalog_mode', $config['catalog_mode'] ?? 'db') === 'db' ? 'selected' : '' }}>DB (Local Products)</option>
                        <option value="api" {{ old('catalog_mode', $config['catalog_mode'] ?? 'db') === 'api' ? 'selected' : '' }}>API (SKU List)</option>
                    </select>
                    <small class="form-text text-muted">
                        <strong>Note:</strong> SKU sync will always save to both Local Products and SKU Management tables, regardless of this setting.<br>
                        <strong>DB Mode:</strong> Use Local Products as primary catalog source for frontend display.<br>
                        <strong>API Mode:</strong> Use SKU Management as primary catalog source for frontend display.
                    </small>
                </div>

                <div class="form-group mb-3">
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" id="price_enabled" name="price_enabled" 
                               value="1" {{ old('price_enabled', $config['price_enabled'] ?? true) ? 'checked' : '' }}>
                        <label class="form-check-label" for="price_enabled">Enable Price Sync</label>
                    </div>
                </div>

                <div class="form-group mb-3">
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" id="inventory_enabled" name="inventory_enabled" 
                               value="1" {{ old('inventory_enabled', $config['inventory_enabled'] ?? true) ? 'checked' : '' }}>
                        <label class="form-check-label" for="inventory_enabled">Enable Inventory Sync</label>
                    </div>
                </div>

                <div class="form-group mb-3">
                    <label for="warehouses">Warehouses (comma-separated)</label>
                    <input type="text" class="form-control" id="warehouses" name="warehouses" 
                           value="{{ old('warehouses', implode(',', $config['warehouses_enabled'] ?? [])) }}" 
                           placeholder="EE,EE-Backorder">
                </div>

                <div class="form-group mb-3">
                    <label for="strategy_stock">Stock Strategy</label>
                    <select class="form-control" id="strategy_stock" name="strategy_stock">
                        <option value="sum" {{ old('strategy_stock', $config['strategy_stock'] ?? 'priority') === 'sum' ? 'selected' : '' }}>Sum (Add all warehouses)</option>
                        <option value="priority" {{ old('strategy_stock', $config['strategy_stock'] ?? 'priority') === 'priority' ? 'selected' : '' }}>Priority (First available)</option>
                    </select>
                </div>

                <div class="form-group mb-3">
                    <label for="priority_warehouses">Priority Warehouses (comma-separated)</label>
                    <input type="text" class="form-control" id="priority_warehouses" name="priority_warehouses" 
                           value="{{ old('priority_warehouses', implode(',', $config['priority_warehouses'] ?? [])) }}" 
                           placeholder="EE,EE-Backorder">
                </div>

                <div class="form-group mb-3">
                    <label for="cache_ttl_price_minutes">Price Cache TTL (minutes)</label>
                    <input type="number" class="form-control" id="cache_ttl_price_minutes" name="cache_ttl_price_minutes" 
                           value="{{ old('cache_ttl_price_minutes', $config['cache_ttl_price_minutes'] ?? 30) }}" min="1">
                </div>

                <div class="form-group mb-3">
                    <label for="cache_ttl_stock_minutes">Stock Cache TTL (minutes)</label>
                    <input type="number" class="form-control" id="cache_ttl_stock_minutes" name="cache_ttl_stock_minutes" 
                           value="{{ old('cache_ttl_stock_minutes', $config['cache_ttl_stock_minutes'] ?? 10) }}" min="1">
                </div>

                <button type="submit" class="btn btn-primary">Save Settings</button>
            </form>
        </div>
    </div>
@endsection

