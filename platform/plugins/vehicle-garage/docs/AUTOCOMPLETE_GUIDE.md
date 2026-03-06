# Autocomplete and Search Guide

This guide explains how to use the brand autocomplete and OEM/Analog search features.

## Overview

The autocomplete system helps users find products quickly by:
- Suggesting brand names as they type
- Suggesting part numbers based on brand selection
- Normalizing part numbers for accurate matching

## Part Number Normalization

All part numbers are automatically normalized to ensure consistent searching:

**Normalization Rules:**
- Remove all spaces and tabs
- Convert to uppercase
- Keep dashes (do not remove)
- Collapse multiple dashes to single dash

**Examples:**
- `" 0 2 7 6 - z51f "` → `"0276-Z51F"`
- `" 4605 C428 "` → `"4605C428"`
- `"97 - 00399"` → `"97-00399"`

## API Endpoints

### Brand Autocomplete

**Get OEM Brands**
```
GET /api/brands/oem?q=mi
```

Returns up to 20 brand suggestions starting with the query:
```json
[
  {"value": "MITSUBISHI"},
  {"value": "MINI"},
  ...
]
```

**Get Analog Brands**
```
GET /api/brands/analog?q=rt
```

Returns up to 20 brand suggestions starting with the query:
```json
[
  {"value": "RTS"},
  {"value": "RTM"},
  ...
]
```

### Part Number Suggestions

**Get OEM Number Suggestions**
```
GET /api/suggest/oem?brand=MITSUBISHI&q=460
```

Returns up to 20 normalized part numbers matching the prefix:
```json
[
  "4605C428",
  "4605-C428",
  "4605C429",
  ...
]
```

**Get Analog Number Suggestions**
```
GET /api/suggest/analog?brand=RTS&q=97-
```

Returns up to 20 normalized part numbers matching the prefix:
```json
[
  "97-00399",
  "97-00400",
  ...
]
```

### Product Search

**Search Products**
```
GET /api/search/products?mode=oem&q=4605C428&brand=MITSUBISHI
```

Parameters:
- `mode`: `sku`, `oem`, or `analog`
- `q`: Search query (part number)
- `brand`: Brand name (required for OEM/Analog mode)

Returns products matching the search criteria with fitment status.

## Frontend Implementation Example

### Search Mode Selector

```html
<select id="search-mode">
    <option value="sku">Search by SKU</option>
    <option value="oem">Search by OEM Number</option>
    <option value="analog">Search by Analog Number</option>
</select>
```

### Brand Autocomplete (OEM Mode)

```javascript
const brandInput = document.getElementById('brand-input');
let brandTimeout;

brandInput.addEventListener('input', function() {
    clearTimeout(brandTimeout);
    const query = this.value;
    
    if (query.length < 2) {
        hideSuggestions();
        return;
    }
    
    brandTimeout = setTimeout(() => {
        fetch(`/api/brands/oem?q=${encodeURIComponent(query)}`)
            .then(response => response.json())
            .then(brands => {
                showBrandSuggestions(brands);
            });
    }, 300);
});
```

### Part Number Autocomplete

```javascript
const partNumberInput = document.getElementById('part-number-input');
const brand = document.getElementById('brand-input').value;
let partTimeout;

partNumberInput.addEventListener('input', function() {
    clearTimeout(partTimeout);
    const query = this.value;
    
    if (query.length < 2 || !brand) {
        hideSuggestions();
        return;
    }
    
    partTimeout = setTimeout(() => {
        fetch(`/api/suggest/oem?brand=${encodeURIComponent(brand)}&q=${encodeURIComponent(query)}`)
            .then(response => response.json())
            .then(suggestions => {
                showPartNumberSuggestions(suggestions);
            });
    }, 300);
});
```

### Auto-normalize on Blur

```javascript
partNumberInput.addEventListener('blur', function() {
    // Normalize the input for display
    const normalized = normalizePartNumber(this.value);
    this.value = normalized;
});

function normalizePartNumber(input) {
    // Remove spaces, uppercase, keep dashes
    return input
        .replace(/\s+/g, '')
        .toUpperCase()
        .replace(/-+/g, '-')
        .trim();
}
```

### Submit Search

```javascript
document.getElementById('search-form').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const mode = document.getElementById('search-mode').value;
    const query = document.getElementById('part-number-input').value;
    const brand = document.getElementById('brand-input').value;
    
    // Backend will normalize again (source of truth)
    fetch(`/api/search/products?mode=${mode}&q=${encodeURIComponent(query)}&brand=${encodeURIComponent(brand)}`)
        .then(response => response.json())
        .then(data => {
            displaySearchResults(data.products);
        });
});
```

## Caching

All autocomplete endpoints use caching to improve performance:

- **Brand lists**: Cached for 24 hours
- **Part number suggestions**: Cached for 5 minutes

Cache keys are based on the query parameters, so identical queries return cached results instantly.

## Performance Tips

1. **Debounce input**: Wait 300-500ms after user stops typing before making API calls
2. **Minimum query length**: Only search when user has typed at least 2 characters
3. **Limit results**: API returns maximum 20 suggestions to keep response fast
4. **Use prefix matching**: Brand autocomplete uses prefix matching (LIKE 'query%') for better performance

## Error Handling

Always handle errors gracefully:

```javascript
fetch('/api/brands/oem?q=mi')
    .then(response => {
        if (!response.ok) {
            throw new Error('Network error');
        }
        return response.json();
    })
    .then(brands => {
        showBrandSuggestions(brands);
    })
    .catch(error => {
        console.error('Error fetching brands:', error);
        // Show user-friendly error message
    });
```

