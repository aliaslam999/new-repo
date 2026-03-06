/**
 * Category Search - Real-time filter untuk kategori
 * Namespace: CategorySearchApp untuk hindari konflik
 */
(function($) {
    'use strict';
    
    // Namespace untuk hindari konflik
    window.CategorySearchApp = {
        searchTimeout: null,
        debounceDelay: 300,
        
        init: function() {
            const self = this;
            
            // Initialize category search di halaman category grid
            const $searchInput = $('#category-search-input-grid');
            if ($searchInput.length) {
                $searchInput.on('input', function() {
                    self.handleSearch($(this).val());
                });
                
                // Clear search on escape
                $searchInput.on('keydown', function(e) {
                    if (e.key === 'Escape') {
                        $(this).val('').trigger('input');
                    }
                });
            }
            
            // Initialize category search di halaman produk (jika ada)
            const $productSearchInput = $('#category-search-input');
            if ($productSearchInput.length && !$searchInput.length) {
                $productSearchInput.on('input', function() {
                    self.handleProductCategorySearch($(this).val());
                });
            }
        },
        
        /**
         * Handle search di category grid page
         */
        handleSearch: function(searchTerm) {
            const self = this;
            
            // Clear previous timeout
            if (self.searchTimeout) {
                clearTimeout(self.searchTimeout);
            }
            
            // Debounce search
            self.searchTimeout = setTimeout(function() {
                const term = searchTerm.toLowerCase().trim();
                
                // Filter category list items
                $('.category-list-item').each(function() {
                    const $item = $(this);
                    const categoryName = $item.data('category-name') || '';
                    
                    if (term === '' || categoryName.includes(term)) {
                        $item.removeClass('hidden');
                    } else {
                        $item.addClass('hidden');
                    }
                });
                
                // Filter category grid items
                $('.category-grid-item').each(function() {
                    const $item = $(this);
                    const categoryName = $item.data('category-name') || '';
                    
                    if (term === '' || categoryName.includes(term)) {
                        $item.removeClass('hidden');
                    } else {
                        $item.addClass('hidden');
                    }
                });
                
                // Show/hide empty state
                self.updateEmptyState(term);
            }, self.debounceDelay);
        },
        
        /**
         * Handle search di product page category sidebar
         */
        handleProductCategorySearch: function(searchTerm) {
            const self = this;
            
            if (self.searchTimeout) {
                clearTimeout(self.searchTimeout);
            }
            
            self.searchTimeout = setTimeout(function() {
                const term = searchTerm.toLowerCase().trim();
                
                // Filter category filter items
                $('.bb-product-filter-item').each(function() {
                    const $item = $(this);
                    const $link = $item.find('.bb-product-filter-link');
                    const text = $link.text().toLowerCase();
                    
                    if (term === '' || text.includes(term)) {
                        $item.removeClass('hidden').show();
                    } else {
                        $item.addClass('hidden').hide();
                    }
                });
            }, self.debounceDelay);
        },
        
        /**
         * Update empty state jika tidak ada hasil
         */
        updateEmptyState: function(searchTerm) {
            const $gridWrapper = $('#category-grid-wrapper');
            const visibleItems = $gridWrapper.find('.category-grid-item:not(.hidden)').length;
            
            // Remove existing empty state
            $gridWrapper.find('.category-empty-state').remove();
            
            if (searchTerm && visibleItems === 0) {
                $gridWrapper.append(
                    '<div class="category-empty-state col-12 text-center py-5">' +
                    '<i class="fa fa-search fa-3x text-muted mb-3"></i>' +
                    '<p class="text-muted">No categories found matching "' + searchTerm + '"</p>' +
                    '</div>'
                );
            }
        }
    };
    
    // Initialize saat DOM ready
    $(document).ready(function() {
        CategorySearchApp.init();
    });
    
})(jQuery);




