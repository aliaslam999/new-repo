/**
 * Vehicle Filter - Searchable Combobox Component
 * @version 2.0.0
 * @description Handles vehicle make/model/year selection with search functionality
 */
(function(factory) {
    'use strict';
    
    // Wait for jQuery to be available
    if (typeof jQuery === 'undefined') {
        return;
    }
    
    // Execute when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() {
            factory(jQuery);
        });
    } else {
        factory(jQuery);
    }
})(function($) {
    'use strict';

    // Prevent multiple initializations
    if (window.__vehicleFilterInitialized) {
        return;
    }
    window.__vehicleFilterInitialized = true;

    // Configuration
    const CONFIG = {
        DEBOUNCE_DELAY: 200,
        INITIAL_LIMIT: 50,
        BATCH_SIZE: 25,
        SCROLL_THRESHOLD: 0.75,
        MAX_HEIGHT: 350
    };

    // Utility functions
    const Utils = {
        /**
         * Safely get array from response data
         * @param {*} data - Response data
         * @returns {Array}
         */
        toArray: function(data) {
            if (Array.isArray(data)) {
                return data;
            }
            if (data && typeof data === 'object') {
                return Object.values(data);
            }
            return [];
        },

        /**
         * Debounce function execution
         * @param {Function} func 
         * @param {number} wait 
         * @returns {Function}
         */
        debounce: function(func, wait) {
            let timeout;
            return function(...args) {
                clearTimeout(timeout);
                timeout = setTimeout(() => func.apply(this, args), wait);
            };
        },

        /**
         * Escape HTML to prevent XSS
         * @param {string} str 
         * @returns {string}
         */
        escapeHtml: function(str) {
            if (!str) return '';
            const div = document.createElement('div');
            div.textContent = str;
            return div.innerHTML;
        },

        /**
         * Build search URL from base URL
         * @param {string} baseUrl 
         * @param {string} type - 'makes' or 'models'
         * @returns {string|null}
         */
        buildSearchUrl: function(baseUrl, type) {
            if (!baseUrl) return null;
            
            const pattern = new RegExp(`\\/${type}(\\/)?$`);
            let searchUrl = baseUrl.replace(pattern, `/${type}/search`);
            
            if (!searchUrl.includes('/search')) {
                searchUrl = baseUrl.split('?')[0].replace(/\/$/, '') + '/search';
            }
            
            return searchUrl;
        },

        /**
         * Get CSRF token
         * @returns {string}
         */
        getCsrfToken: function() {
            const meta = document.querySelector('meta[name="csrf-token"]');
            return meta ? meta.getAttribute('content') : '';
        }
    };

    /**
     * SearchableCombobox Class
     * Creates a searchable dropdown from select/input element
     */
    class SearchableCombobox {
        constructor($element, options = {}) {
            this.$element = $element;
            this.options = Object.assign({
                makeId: null,
                disabled: false,
                placeholder: 'Type to search...'
            }, options);

            this.state = {
                items: [],
                displayedCount: 0,
                isLoading: false,
                hasMore: true,
                searchKeyword: '',
                selectedItem: null
            };

            this.$container = null;
            this.$input = null;
            this.$suggestions = null;
            this.$hiddenInput = null;
            this.searchTimeout = null;

            this._init();
        }

        _init() {
            this._createElements();
            this._setupUrls();
            this._bindEvents();
            this._initializeValue();
        }

        _createElements() {
            const isInput = this.$element.is('input');

            if (isInput) {
                this.$input = this.$element;
                
                if (!this.$input.parent().hasClass('vehicle-combobox-wrapper')) {
                    this.$input.wrap('<div class="vehicle-combobox-wrapper"></div>');
                }
                
                this.$container = this.$input.parent();
                this.$suggestions = $('<div class="vehicle-suggestions-list hidden"></div>');
                this.$hiddenInput = $('<input type="hidden" class="vehicle-combobox-hidden">');
                
                this.$container.append(this.$hiddenInput, this.$suggestions);
                this.$input.addClass('vehicle-combobox-input');
            } else {
                // Create wrapper for select element
                this.$container = $('<div class="vehicle-combobox-wrapper"></div>');
                
                const placeholder = this.$element.attr('aria-label') || 
                                   this.$element.attr('placeholder') || 
                                   this.options.placeholder;

                this.$input = $('<input>', {
                    type: 'text',
                    class: 'form-control vehicle-combobox-input',
                    placeholder: placeholder,
                    autocomplete: 'off',
                    spellcheck: 'false'
                });

                this.$suggestions = $('<div class="vehicle-suggestions-list hidden"></div>');
                this.$hiddenInput = $('<input type="hidden" class="vehicle-combobox-hidden">');

                this.$container.append(this.$input, this.$hiddenInput, this.$suggestions);
                this.$element.after(this.$container);

                // Hide original select
                this.$element.css({
                    display: 'none',
                    visibility: 'hidden',
                    position: 'absolute',
                    opacity: 0,
                    height: 0,
                    width: 0,
                    pointerEvents: 'none',
                    zIndex: -1
                }).attr('tabindex', '-1');
            }

            // Store make ID if provided
            if (this.options.makeId) {
                this.$container.data('make-id', this.options.makeId);
            }

            // Set disabled state
            const isDisabled = this.options.disabled || 
                              this.$element.prop('disabled') || 
                              this.$element.attr('disabled') !== undefined;
            this.$input.prop('disabled', isDisabled);
        }

        _setupUrls() {
            const dataUrl = this.$element.data('url') || this.$element.attr('data-url');
            let searchUrl = this.$element.data('search-url') || this.$element.attr('data-search-url');

            if (dataUrl) {
                this.$container.data('url', dataUrl);
                this.$input.attr('data-url', dataUrl);
            }

            if (!searchUrl && dataUrl) {
                // Build search URL from base URL
                if (dataUrl.includes('/makes')) {
                    searchUrl = Utils.buildSearchUrl(dataUrl, 'makes');
                } else if (dataUrl.includes('/models')) {
                    searchUrl = Utils.buildSearchUrl(dataUrl, 'models');
                }
            }

            if (searchUrl) {
                this.$container.data('search-url', searchUrl);
                this.$input.attr('data-search-url', searchUrl);
                this.$element.attr('data-search-url', searchUrl);
            }
        }

        _bindEvents() {
            const self = this;

            // Focus event
            this.$input.on('focus.vehicleCombobox', function(e) {
                if ($(this).prop('disabled')) return;
                e.stopPropagation();
                
                const value = $(this).val();
                if (value && value.length >= 1) {
                    self._search(value);
                } else {
                    self._loadInitialData();
                }
            });

            // Click event
            this.$input.on('click.vehicleCombobox', function(e) {
                if ($(this).prop('disabled')) return;
                e.stopPropagation();
                
                const value = $(this).val();
                if (value && value.length >= 1) {
                    self._search(value);
                } else {
                    self._loadInitialData();
                }
            });

            // Input event with debounce
            this.$input.on('input.vehicleCombobox', Utils.debounce(function() {
                if ($(this).prop('disabled')) return;
                
                const keyword = $(this).val();
                
                if (keyword.length >= 1) {
                    self._search(keyword);
                } else {
                    self._resetState();
                    self._hideSuggestions();
                }
            }, CONFIG.DEBOUNCE_DELAY));

            // Blur event - sync typed value if user typed but didn't select
            this.$input.on('blur.vehicleCombobox', function(e) {
                // Small delay to allow click events on suggestions to fire first
                setTimeout(function() {
                    self._syncTypedValue();
                }, 200);
            });

            // Keyboard events
            this.$input.on('keydown.vehicleCombobox', function(e) {
                if (e.key === 'Escape') {
                    self._hideSuggestions();
                } else if (e.key === 'Enter' && !self.$container.hasClass('active')) {
                    // If Enter is pressed and dropdown is closed, sync typed value
                    self._syncTypedValue();
                }
            });

            // Item selection
            this.$suggestions.on('click.vehicleCombobox', '.vehicle-suggestion-item', function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                const $item = $(this);
                self._selectItem({
                    id: $item.data('id'),
                    name: $item.data('name'),
                    year: $item.data('year')
                });
            });

            // Click outside to close
            $(document).on('click.vehicleCombobox', function(e) {
                if (!self.$container.is(e.target) && self.$container.has(e.target).length === 0) {
                    self._hideSuggestions();
                    // Sync typed value when dropdown is closed
                    setTimeout(function() {
                        self._syncTypedValue();
                    }, 100);
                }
            });

            // Prevent container click from bubbling
            this.$container.on('click.vehicleCombobox', function(e) {
                e.stopPropagation();
            });
        }

        _initializeValue() {
            if (this.$element.is('select') && this.$element.val()) {
                const $selected = this.$element.find('option:selected');
                if ($selected.length && $selected.val()) {
                    this.state.selectedItem = {
                        id: $selected.val(),
                        name: $selected.text(),
                        year: $selected.data('year')
                    };
                    this.$input.val(this.state.selectedItem.name);
                    this.$hiddenInput.val(this.state.selectedItem.id);
                }
            }
        }

        _getSearchUrl() {
            return this.$container.data('search-url') || 
                   this.$input.attr('data-search-url') || 
                   this.$element.data('search-url') || 
                   this.$element.attr('data-search-url');
        }

        _loadInitialData() {
            const searchUrl = this._getSearchUrl();
            if (!searchUrl) return;

            this._showLoading('Loading...');

            const requestData = { q: '', limit: CONFIG.INITIAL_LIMIT };
            
            // Add make_id for model search
            if (searchUrl.includes('/models/search')) {
                const makeId = this.$container.data('make-id');
                if (makeId) {
                    requestData.make_id = makeId;
                }
            }

            this._fetchData(searchUrl, requestData);
        }

        _search(keyword) {
            const searchUrl = this._getSearchUrl();
            
            if (!searchUrl) {
                this._showError('Search not available');
                return;
            }

            this.state.searchKeyword = keyword.trim();
            this._resetState();
            this._showLoading('Searching...');

            const requestData = { 
                q: this.state.searchKeyword, 
                limit: CONFIG.INITIAL_LIMIT 
            };

            // Add make_id for model search
            if (searchUrl.includes('/models/search')) {
                const makeId = this._getMakeId();
                if (makeId) {
                    requestData.make_id = makeId;
                }
            }

            this._fetchData(searchUrl, requestData);
        }

        _getMakeId() {
            let makeId = this.$container.data('make-id');
            
            if (!makeId) {
                // Try to get from parent container's make combobox
                const $parentContainer = this.$element.closest('.vehicle-widget, .vehicle-selector-hero-wrap, .vehicle-sidebar-filter');
                const $makeSelect = $parentContainer.find('.select-make-hero, #select-make');
                
                if ($makeSelect.length) {
                    const combobox = $makeSelect.data('combobox-instance');
                    if (combobox && combobox.getValue) {
                        makeId = combobox.getValue();
                    }
                }
            }
            
            return makeId;
        }

        _fetchData(url, data) {
            const self = this;

            $.ajax({
                url: url,
                method: 'GET',
                data: data,
                success: function(res) {
                    // Validate input hasn't changed during request
                    if (data.q && self.$input.val() !== data.q) {
                        return;
                    }

                    const items = Utils.toArray(res.data || res);
                    
                    if (items.length > 0) {
                        self._processResults(items);
                    } else {
                        self._showNoResults();
                    }
                },
                error: function(xhr, status, error) {
                    self._showError('Error loading data');
                }
            });
        }

        _processResults(items) {
            // Sort results: starts with query first, then alphabetically
            if (this.state.searchKeyword) {
                const query = this.state.searchKeyword.toLowerCase();
                items.sort((a, b) => {
                    const nameA = (a.name || a.year || '').toLowerCase();
                    const nameB = (b.name || b.year || '').toLowerCase();
                    
                    const startsWithA = nameA.startsWith(query);
                    const startsWithB = nameB.startsWith(query);
                    
                    if (startsWithA && !startsWithB) return -1;
                    if (!startsWithA && startsWithB) return 1;
                    
                    return nameA.localeCompare(nameB);
                });
            }

            this.state.items = items;
            this.state.hasMore = items.length >= CONFIG.INITIAL_LIMIT;
            this._renderItems();
        }

        _renderItems(append = false) {
            const items = this.state.items;
            const totalCount = items.length;

            if (totalCount === 0 && !append) {
                this._showNoResults();
                return;
            }

            let $results = this.$suggestions.find('.vehicle-suggestions-results');
            const itemsToRender = append 
                ? items.slice(this.state.displayedCount, this.state.displayedCount + CONFIG.BATCH_SIZE)
                : items.slice(0, CONFIG.BATCH_SIZE);

            if (!$results.length || !append) {
                // Create new results container
                let html = '';
                
                const searchUrl = this._getSearchUrl() || '';
                if (searchUrl.includes('/makes')) {
                    html += '<div class="vehicle-suggestions-title">Popular Makes</div>';
                }

                html += '<div class="vehicle-suggestions-results">';
                html += this._buildItemsHtml(itemsToRender);
                html += '</div>';

                // Add counter
                if (totalCount > CONFIG.BATCH_SIZE) {
                    html += `<div class="vehicle-suggestions-counter">Showing ${itemsToRender.length} of ${totalCount} results. Scroll for more...</div>`;
                } else if (totalCount > 0) {
                    html += `<div class="vehicle-suggestions-counter">${totalCount} result${totalCount > 1 ? 's' : ''} found</div>`;
                }

                this.$suggestions.html(html);
                this.state.displayedCount = itemsToRender.length;
                
                $results = this.$suggestions.find('.vehicle-suggestions-results');
                this._setupScrollHandler($results);
            } else {
                // Append items
                $results.append(this._buildItemsHtml(itemsToRender));
                this.state.displayedCount += itemsToRender.length;

                // Update counter
                const $counter = this.$suggestions.find('.vehicle-suggestions-counter');
                if ($counter.length) {
                    if (this.state.displayedCount < totalCount) {
                        $counter.text(`Showing ${this.state.displayedCount} of ${totalCount} results. Scroll for more...`);
                    } else {
                        $counter.text(`${totalCount} result${totalCount > 1 ? 's' : ''} found`);
                    }
                }
            }

            this._showSuggestions();
            
            // Apply scroll styling
            if ($results.length) {
                $results.css({
                    overflowY: 'auto',
                    maxHeight: CONFIG.MAX_HEIGHT + 'px'
                });
            }
        }

        _buildItemsHtml(items) {
            const keyword = this.state.searchKeyword;
            
            return items.map(item => {
                let displayName = Utils.escapeHtml(item.name || item.year || '');
                
                // Highlight matching text
                if (keyword) {
                    const regex = new RegExp(`(${Utils.escapeHtml(keyword)})`, 'gi');
                    displayName = displayName.replace(regex, '<b class="match-highlight">$1</b>');
                }

                return `<div class="vehicle-suggestion-item" 
                            data-id="${Utils.escapeHtml(item.id)}" 
                            data-name="${Utils.escapeHtml(item.name || item.year || '')}" 
                            data-year="${Utils.escapeHtml(item.year || '')}">${displayName}</div>`;
            }).join('');
        }

        _setupScrollHandler($results) {
            const self = this;
            
            $results.off('scroll.vehicleCombobox').on('scroll.vehicleCombobox', Utils.debounce(function() {
                const scrollTop = this.scrollTop;
                const scrollHeight = this.scrollHeight;
                const clientHeight = this.clientHeight;

                if (scrollTop + clientHeight >= scrollHeight * CONFIG.SCROLL_THRESHOLD) {
                    if (self.state.displayedCount < self.state.items.length && !self.state.isLoading) {
                        self._renderItems(true);
                    }
                }
            }, 50));
        }

        _selectItem(item) {
            this.state.selectedItem = item;
            this.$input.val(item.name || item.year || '');
            this.$hiddenInput.val(item.id);
            this.$element.val(item.id);

            // Highlight selected
            this.$suggestions.find('.vehicle-suggestion-item').removeClass('selected');
            this.$suggestions.find(`.vehicle-suggestion-item[data-id="${item.id}"]`).addClass('selected');

            this._hideSuggestions();

            // Trigger change events
            this.$element.trigger('change.vehicle-filter').trigger('change');
        }

        _showSuggestions() {
            this.$container.addClass('active');
            this.$suggestions.removeClass('hidden').css({
                display: 'flex',
                flexDirection: 'column',
                visibility: 'visible',
                opacity: 1,
                zIndex: 99999
            });
        }

        _hideSuggestions() {
            this.$container.removeClass('active');
            this.$suggestions.addClass('hidden').css({
                display: 'none',
                visibility: 'hidden',
                opacity: 0
            });
        }

        _showLoading(message) {
            this.$suggestions.html(`<div class="vehicle-suggestions-loading">${Utils.escapeHtml(message)}</div>`);
            this._showSuggestions();
        }

        _showError(message) {
            this.$suggestions.html(`<div class="vehicle-suggestions-error">${Utils.escapeHtml(message)}</div>`);
            this._showSuggestions();
        }

        _showNoResults() {
            const keyword = this.state.searchKeyword;
            const message = keyword 
                ? `No results found for "${Utils.escapeHtml(keyword)}"` 
                : 'No results found';
            this.$suggestions.html(`<div class="vehicle-suggestions-no-results">${message}</div>`);
            this._showSuggestions();
            this.state.hasMore = false;
        }

        _resetState() {
            this.state.items = [];
            this.state.displayedCount = 0;
            this.state.hasMore = true;
            this.state.isLoading = false;
        }

        // Sync typed value to hidden input if user typed but didn't select from list
        _syncTypedValue() {
            const typedValue = this.$input.val().trim();
            if (!typedValue) return;
            
            // If hidden input already has value, don't override
            if (this.$hiddenInput.val().trim()) return;
            
            // Try to find exact match in current items
            if (this.state.items && this.state.items.length > 0) {
                const exactMatch = this.state.items.find(item => {
                    const itemText = (item.name || item.year || '').trim();
                    return itemText.toLowerCase() === typedValue.toLowerCase();
                });
                
                if (exactMatch) {
                    // Found exact match, use it
                    this._selectItem(exactMatch);
                    return;
                }
            }
            
            // No exact match found, but user typed something
            // For make/model/year, ID = name, so use typed value as ID
            this.state.selectedItem = {
                id: typedValue,
                name: typedValue,
                year: typedValue
            };
            this.$hiddenInput.val(typedValue);
            this.$element.val(typedValue);
        }

        // Public API
        getValue() {
            // If hidden input has value, use it
            const hiddenValue = this.$hiddenInput.val().trim();
            if (hiddenValue) {
                return hiddenValue;
            }
            
            // Fallback: if user typed something but didn't select, use typed value
            const typedValue = this.$input.val().trim();
            if (typedValue) {
                // Sync it to hidden input for consistency
                this._syncTypedValue();
                return typedValue;
            }
            
            return '';
        }

        getSelectedItem() {
            return this.state.selectedItem;
        }

        setValue(id, name) {
            this.state.selectedItem = { id, name };
            this.$input.val(name);
            this.$hiddenInput.val(id);
            this.$element.val(id);
            this.$element.trigger('change.vehicle-filter').trigger('change');
        }

        clear() {
            this.state.selectedItem = null;
            this.$input.val('');
            this.$hiddenInput.val('');
            this.$element.val('');
            this._resetState();
            this.$element.trigger('change.vehicle-filter').trigger('change');
        }

        setMakeId(makeId) {
            this.$container.data('make-id', makeId);
        }

        enable() {
            this.$input.prop('disabled', false);
            this.$element.prop('disabled', false);
        }

        disable() {
            this.$input.prop('disabled', true);
            this.$element.prop('disabled', true);
        }

        destroy() {
            this.$input.off('.vehicleCombobox');
            this.$suggestions.off('.vehicleCombobox');
            this.$container.off('.vehicleCombobox');
            $(document).off('.vehicleCombobox');
        }
    }

    /**
     * VehicleSelector Class
     * Manages the make/model/year selection flow
     */
    class VehicleSelector {
        constructor($container) {
            this.$container = $container;
            
            // Prevent multiple initialization
            if ($container.data('vehicle-selector-initialized')) {
                return;
            }
            $container.data('vehicle-selector-initialized', true);

            this.comboboxes = {
                make: null,
                model: null,
                year: null
            };

            this.$elements = {
                make: this._findElement('make'),
                model: this._findElement('model'),
                year: this._findElement('year')
            };

            this._init();
        }

        _findElement(type) {
            const inputSelectors = {
                make: 'input.vehicle-make-input, input.select-make-hero, input#select-make',
                model: 'input.vehicle-model-input, input.select-model-hero, input#select-model',
                year: 'input.vehicle-year-input, input.select-year-hero, input#select-year'
            };

            const selectSelectors = {
                make: 'select.vehicle-make-select, select.select-make-hero, select#select-make, select#select-make-hidden',
                model: 'select.vehicle-model-select, select.select-model-hero, select#select-model, select#select-model-hidden',
                year: 'select.vehicle-year-select, select.select-year-hero, select#select-year, select#select-year-hidden'
            };

            let $element = this.$container.find(inputSelectors[type]);
            if (!$element.length) {
                $element = this.$container.find(selectSelectors[type]);
            }
            
            return $element;
        }

        _init() {
            if (!this.$elements.make.length) {
                return;
            }

            this._initMakeCombobox();
            this._initDependentFields();
            this._bindChangeHandlers();
            this._bindButtonHandlers();
        }

        _initMakeCombobox() {
            const $make = this.$elements.make;
            
            // Setup search URL if not present
            let searchUrl = $make.data('search-url') || $make.attr('data-search-url');
            if (!searchUrl) {
                const baseUrl = $make.data('url') || $make.attr('data-url');
                if (baseUrl && baseUrl.includes('/makes')) {
                    searchUrl = Utils.buildSearchUrl(baseUrl, 'makes');
                    $make.attr('data-search-url', searchUrl);
                }
            }

            this.comboboxes.make = new SearchableCombobox($make);
            $make.data('combobox-instance', this.comboboxes.make);

            // Hide original select if not input
            if (!$make.is('input')) {
                $make.css({
                    display: 'none',
                    visibility: 'hidden',
                    position: 'absolute',
                    opacity: 0,
                    height: 0,
                    width: 0
                }).attr('tabindex', '-1');
            }
        }

        _initDependentFields() {
            const makeId = this.comboboxes.make ? this.comboboxes.make.getValue() : this.$elements.make.val();

            // Model field
            if (this.$elements.model.length) {
                this._setFieldDisabled(this.$elements.model, !makeId);
            }

            // Year field
            if (this.$elements.year.length) {
                const modelId = this.$elements.model.length ? this.$elements.model.val() : null;
                this._setFieldDisabled(this.$elements.year, !makeId || !modelId);
            }
        }

        _setFieldDisabled($element, disabled) {
            $element.prop('disabled', disabled);
            
            // Also disable the combobox input if exists
            const $wrapper = $element.is('input') 
                ? $element.parent('.vehicle-combobox-wrapper')
                : $element.next('.vehicle-combobox-wrapper');
            
            if ($wrapper.length) {
                $wrapper.find('.vehicle-combobox-input').prop('disabled', disabled);
            }
        }

        _getInputElement($element) {
            if (!$element.length) return $();
            if ($element.is('input')) return $element;
            
            const $wrapper = $element.parent('.vehicle-combobox-wrapper');
            if ($wrapper.length) {
                return $wrapper.find('.vehicle-combobox-input');
            }
            
            const $nextWrapper = $element.next('.vehicle-combobox-wrapper');
            if ($nextWrapper.length) {
                return $nextWrapper.find('.vehicle-combobox-input');
            }
            
            return $();
        }

        _bindChangeHandlers() {
            const self = this;
            let isChangingMake = false;
            let isChangingModel = false;

            // Make change handler
            this.$elements.make.off('change.vehicle-filter').on('change.vehicle-filter', function() {
                if (isChangingMake) return;
                isChangingMake = true;

                const makeId = self.comboboxes.make ? self.comboboxes.make.getValue() : $(this).val();

                // Reset model and year
                self._resetField('model');
                self._resetField('year');

                if (makeId && self.$elements.model.length) {
                    self._initModelCombobox(makeId);
                    self._setFieldDisabled(self.$elements.model, false);
                    self._loadModels(makeId);
                }

                isChangingMake = false;
            });

            // Model change handler
            this.$elements.model.off('change.vehicle-filter').on('change.vehicle-filter', function() {
                if (isChangingModel) return;
                isChangingModel = true;

                const modelId = self.comboboxes.model ? self.comboboxes.model.getValue() : $(this).val();

                // Reset year
                self._resetField('year');

                if (modelId && self.$elements.year.length) {
                    self._initYearCombobox();
                    self._setFieldDisabled(self.$elements.year, false);
                    self._loadYears(modelId);
                }

                isChangingModel = false;
            });
        }

        _initModelCombobox(makeId) {
            if (this.comboboxes.model) {
                this.comboboxes.model.setMakeId(makeId);
                return;
            }

            const $model = this.$elements.model;
            
            // Setup search URL
            let searchUrl = $model.data('search-url') || $model.attr('data-search-url');
            if (!searchUrl) {
                const baseUrl = $model.data('url') || $model.attr('data-url');
                if (baseUrl && baseUrl.includes('/models')) {
                    searchUrl = Utils.buildSearchUrl(baseUrl, 'models');
                    $model.attr('data-search-url', searchUrl);
                }
            }

            this.comboboxes.model = new SearchableCombobox($model, { makeId, disabled: false });
            $model.data('combobox-instance', this.comboboxes.model);

            // Hide original select
            if (!$model.is('input')) {
                $model.css({
                    display: 'none',
                    visibility: 'hidden',
                    position: 'absolute',
                    opacity: 0,
                    height: 0,
                    width: 0
                });
            }
        }

        _initYearCombobox() {
            if (this.comboboxes.year) return;

            const $year = this.$elements.year;
            
            this.comboboxes.year = new SearchableCombobox($year, { disabled: false });
            $year.data('combobox-instance', this.comboboxes.year);

            // Hide original select
            if (!$year.is('input')) {
                $year.css({
                    display: 'none',
                    visibility: 'hidden',
                    position: 'absolute',
                    opacity: 0,
                    height: 0,
                    width: 0
                });
            }
        }

        _resetField(type) {
            if (this.comboboxes[type]) {
                this.comboboxes[type].clear();
            } else {
                const $element = this.$elements[type];
                if ($element.length) {
                    $element.empty().append(`<option value="">Select ${type.charAt(0).toUpperCase() + type.slice(1)}</option>`);
                }
            }
            this._setFieldDisabled(this.$elements[type], true);
        }

        _loadModels(makeId) {
            const $model = this.$elements.model;
            const searchUrl = $model.data('search-url') || $model.attr('data-search-url');
            const baseUrl = $model.data('url') || $model.attr('data-url');
            const url = searchUrl || baseUrl;

            if (!url) return;

            $.ajax({
                url: url,
                method: 'GET',
                data: { make_id: makeId, q: '', limit: CONFIG.INITIAL_LIMIT },
                success: function(res) {
                    const models = Utils.toArray(res.data || res);
                    models.slice(0, CONFIG.INITIAL_LIMIT).forEach(function(item) {
                        $model.append(`<option value="${item.id}" data-name="${Utils.escapeHtml(item.name)}">${Utils.escapeHtml(item.name)}</option>`);
                    });
                },
                error: function(xhr, status, error) {
                }
            });
        }

        _loadYears(modelId) {
            const self = this;
            const $year = this.$elements.year;
            const yearUrl = $year.data('url') || $year.attr('data-url');
            const makeId = this.comboboxes.make ? this.comboboxes.make.getValue() : this.$elements.make.val();

            if (!yearUrl || !makeId || !modelId) {
                return;
            }

            $.ajax({
                url: yearUrl,
                method: 'GET',
                data: { make_id: makeId, model_id: modelId },
                success: function(res) {
                    const years = Utils.toArray(res.data || res);
                    years.forEach(function(item) {
                        if (item && item.id) {
                            const yearValue = item.year || item.name || item.year_name || '';
                            $year.append(`<option value="${item.id}" data-year="${Utils.escapeHtml(yearValue)}">${Utils.escapeHtml(yearValue)}</option>`);
                        }
                    });
                },
                error: function(xhr, status, error) {
                }
            });
        }

        _bindButtonHandlers() {
            const self = this;

            // Hero search button
            this.$container.find('.btn-search-hero').off('click.vehicle-filter').on('click.vehicle-filter', function(e) {
                e.preventDefault();
                self._handleSearch(true);
            });

            // Widget save button
            this.$container.find('#btn-save-vehicle').off('click.vehicle-filter').on('click.vehicle-filter', function(e) {
                e.preventDefault();
                self._handleSearch(false);
            });
        }

        _handleSearch(redirectToProducts) {
            // Sync all typed values before validation
            if (this.comboboxes.make) {
                this.comboboxes.make._syncTypedValue();
            }
            if (this.comboboxes.model) {
                this.comboboxes.model._syncTypedValue();
            }
            if (this.comboboxes.year) {
                this.comboboxes.year._syncTypedValue();
            }
            
            // Small delay to ensure sync completes
            const self = this;
            setTimeout(function() {
                // Helper function to clean value
                function cleanValue(val) {
                    if (!val) return '';
                    return val.toString().trim().replace(/^[Qq]\s*/, '').trim();
                }

                // Try to get values from combobox first
                let makeId = self.comboboxes.make ? self.comboboxes.make.getValue() : self.$elements.make.val();
                let modelId = self.comboboxes.model ? self.comboboxes.model.getValue() : self.$elements.model.val();
                let yearId = self.comboboxes.year ? self.comboboxes.year.getValue() : self.$elements.year.val();

                // Fallback: use input value if hidden input is still empty
                if (!makeId && self.comboboxes.make) {
                    makeId = self.comboboxes.make.$input.val().trim();
                }
                if (!modelId && self.comboboxes.model) {
                    modelId = self.comboboxes.model.$input.val().trim();
                }
                if (!yearId && self.comboboxes.year) {
                    yearId = self.comboboxes.year.$input.val().trim();
                }

                // Additional fallback: Check for hero selector dropdowns (custom dropdown system)
                // This handles the case when hero selector appears from "Change Vehicle" button
                if (!makeId || !modelId || !yearId) {
                    // Check if we're in a hero selector container
                    const $heroContainer = self.$container.closest('.vehicle-selector-hero-wrap, .vehicle-selector-hero-container');
                    if ($heroContainer.length) {
                        // Try to get values from hero selector's hidden inputs
                        const makeInput = document.querySelector('#hero-make-dropdown .selected-value');
                        const modelInput = document.querySelector('#hero-model-dropdown .selected-value');
                        const yearInput = document.querySelector('#hero-year-dropdown .selected-value');
                        
                        const makeTrigger = document.querySelector('#hero-make-dropdown .dropdown-trigger');
                        const modelTrigger = document.querySelector('#hero-model-dropdown .dropdown-trigger');
                        const yearTrigger = document.querySelector('#hero-year-dropdown .dropdown-trigger');

                        // Sync values from hero selector if combobox values are empty
                        if (!makeId && makeInput) {
                            makeId = cleanValue(makeInput.value);
                            // If still empty, try trigger value
                            if (!makeId && makeTrigger) {
                                makeId = cleanValue(makeTrigger.value);
                            }
                        }
                        if (!modelId && modelInput) {
                            modelId = cleanValue(modelInput.value);
                            if (!modelId && modelTrigger) {
                                modelId = cleanValue(modelTrigger.value);
                            }
                        }
                        if (!yearId && yearInput) {
                            yearId = cleanValue(yearInput.value);
                            if (!yearId && yearTrigger) {
                                yearId = cleanValue(yearTrigger.value);
                            }
                        }
                    }
                }

                // Clean all values
                const makeIdFinal = cleanValue(makeId);
                const modelIdFinal = cleanValue(modelId);
                const yearIdFinal = cleanValue(yearId);

                if (!makeIdFinal || !modelIdFinal || !yearIdFinal) {
                    alert('Please select all fields');
                    return;
                }
                
                // Get names - try from combobox first, then from hero selector
                let makeName = self._getItemName('make');
                let modelName = self._getItemName('model');
                let yearName = self._getItemName('year', 'year');

                // Fallback to hero selector trigger values if names are empty
                if (!makeName || !modelName || !yearName) {
                    const $heroContainer = self.$container.closest('.vehicle-selector-hero-wrap, .vehicle-selector-hero-container');
                    if ($heroContainer.length) {
                        const makeTrigger = document.querySelector('#hero-make-dropdown .dropdown-trigger');
                        const modelTrigger = document.querySelector('#hero-model-dropdown .dropdown-trigger');
                        const yearTrigger = document.querySelector('#hero-year-dropdown .dropdown-trigger');
                        
                        if (!makeName && makeTrigger) {
                            makeName = cleanValue(makeTrigger.value);
                        }
                        if (!modelName && modelTrigger) {
                            modelName = cleanValue(modelTrigger.value);
                        }
                        if (!yearName && yearTrigger) {
                            yearName = cleanValue(yearTrigger.value);
                        }
                    }
                }
                
                const vehicleData = {
                    make_id: makeIdFinal,
                    model_id: modelIdFinal,
                    year_id: yearIdFinal,
                    make_name: makeName || makeIdFinal,
                    model_name: modelName || modelIdFinal,
                    year: yearName || yearIdFinal
                };

                $.ajax({
                    url: '/car-filter/save',
                    method: 'POST',
                    data: Object.assign({ _token: Utils.getCsrfToken() }, vehicleData),
                    success: function() {
                        $(document).trigger('vehicleSaved', [vehicleData]);
                        
                        if (redirectToProducts) {
                            window.location.href = '/products';
                        } else {
                            location.reload();
                        }
                    },
                    error: function(xhr, status, error) {
                        alert('Error saving vehicle selection');
                    }
                });
            }, 50);
        }

        _getItemName(type, property = 'name') {
            const combobox = this.comboboxes[type];
            const $element = this.$elements[type];

            if (combobox) {
                const item = combobox.getSelectedItem();
                if (item) {
                    return item[property] || item.name || '';
                }
            }

            const $selected = $element.find(':selected');
            if ($selected.length) {
                return property === 'year' 
                    ? ($selected.data('year') || $selected.text())
                    : $selected.text();
            }

            return '';
        }
    }

    /**
     * Initialize all vehicle selectors on the page
     */
    function initializeVehicleSelectors() {
        const selectors = [
            '.vehicle-selector-hero-wrap',
            '.vehicle-selector-hero-card',
            '.vehicle-widget',
            '.vehicle-dropdown-wrap',
            '.vehicle-sidebar-filter',
            '.vehicle-sidebar-filter-widget'
        ];

        $(selectors.join(', ')).each(function() {
            new VehicleSelector($(this));
        });

        // Initialize any remaining containers with vehicle elements
        $('[class*="vehicle-make-select"], [class*="select-make-hero"]')
            .closest('.card, .widget, .form-group, div')
            .filter(function() {
                return !$(this).data('vehicle-selector-initialized');
            })
            .each(function() {
                new VehicleSelector($(this));
            });
    }

    /**
     * Initialize global event handlers
     */
    function initializeGlobalHandlers() {
        // Clear vehicle handler
        $(document).on('click.vehicleFilter', '.btn-clear-vehicle, #btn-clear-vehicle, #btn-cancel-vehicle-detail', function(e) {
            e.preventDefault();
            const $btn = $(this);
            const originalText = $btn.text();
            
            $btn.prop('disabled', true).text('Clearing...');

            $.ajax({
                url: '/car-filter/clear',
                method: 'POST',
                data: { _token: Utils.getCsrfToken() },
                success: function() {
                    window.location.href = '/products';
                },
                error: function() {
                    location.reload();
                },
                complete: function() {
                    $btn.prop('disabled', false).text(originalText);
                }
            });
        });

        // Change vehicle handler
        $(document).on('click.vehicleFilter', '.btn-change-vehicle', function(e) {
            e.preventDefault();
            
            const $sidebarSelector = $('.vehicle-sidebar-filter-widget');
            if ($sidebarSelector.length) {
                $('html, body').animate({
                    scrollTop: $sidebarSelector.offset().top - 100
                }, 500);
                $sidebarSelector.find('.select-make-hero').focus();
            } else {
                window.location.href = '/#vehicle-selector';
            }
        });

        // Category search handler
        $(document).on('input.vehicleFilter', '#category-search-input', function() {
            const query = $(this).val().toLowerCase();
            
            $('.category-filter-item').each(function() {
                const text = $(this).find('label').text().toLowerCase();
                $(this).toggle(text.includes(query));
            });
        });
    }

    // Initialize when DOM is ready
    $(function() {
        initializeVehicleSelectors();
        initializeGlobalHandlers();
    });

    // Export for external use
    window.VehicleFilter = {
        SearchableCombobox: SearchableCombobox,
        VehicleSelector: VehicleSelector,
        Utils: Utils
    };
});
