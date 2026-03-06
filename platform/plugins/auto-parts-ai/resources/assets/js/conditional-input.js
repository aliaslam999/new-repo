(function($) {
    $(document).ready(function() {

        console.log('AutoPartsAi conditional JS loaded!');  

        var $select = $('#input_type_select');

        if (!$select.length) {
            console.warn('input_type_select not found on this page');
            return;
        }

        console.log('Select2 active?', !!$select.data('select2'));

        function toggleFields() {
            var val = $select.val() || '';
            console.log('Value changed to:', val);

            if (val === 'csv') {
                $('#csv_wrapper').show();
                $('#url_wrapper').hide();
            } else if (val === 'url') {
                $('#csv_wrapper').hide();
                $('#url_wrapper').show();
            } else {
                $('#csv_wrapper').hide();
                $('#url_wrapper').hide();
            }
        }

      
        $select.off('.autoPartsConditional')
               .on('change.autoPartsConditional', toggleFields)
               .on('select2:select.autoPartsConditional', toggleFields)
               .on('select2:unselect.autoPartsConditional', toggleFields)
               .on('change.select2.autoPartsConditional', toggleFields);

        
        setTimeout(toggleFields, 600);
        setTimeout(toggleFields, 2000);  // extra for very late init
    });
})(jQuery);