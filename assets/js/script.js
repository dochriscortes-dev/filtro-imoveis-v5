jQuery(document).ready(function($) {

    // 1. Initialize Select2
    $('#apaf-city-select').select2({
        minimumResultsForSearch: Infinity // Hide search box if not needed or remove this line
    });

    $('#apaf-neighborhood-select').select2({
        minimumResultsForSearch: Infinity
    });

    // 2. City -> Neighborhood AJAX
    $('#apaf-city-select').on('change', function() {
        var city = $(this).val();
        var $neighborhoodSelect = $('#apaf-neighborhood-select');

        // Reset and disable Neighborhood
        $neighborhoodSelect.html('<option value="">Carregando...</option>').prop('disabled', true);

        if (city) {
            $.ajax({
                url: apaf_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'get_neighborhoods',
                    city: city,
                    nonce: apaf_ajax.nonce
                },
                success: function(response) {
                    if (response.success) {
                        var options = '<option value="">Bairro</option>';
                        $.each(response.data, function(key, value) {
                            options += '<option value="' + key + '">' + value + '</option>';
                        });
                        $neighborhoodSelect.html(options).prop('disabled', false);
                    } else {
                        $neighborhoodSelect.html('<option value="">Erro ao carregar</option>');
                    }
                },
                error: function() {
                    $neighborhoodSelect.html('<option value="">Erro</option>');
                }
            });
        } else {
            $neighborhoodSelect.html('<option value="">Bairro</option>').prop('disabled', true);
        }
    });

    // 3. noUiSlider Logic
    var slider = document.getElementById('apaf-price-slider');
    var minInput = document.getElementById('apaf-price-min');
    var maxInput = document.getElementById('apaf-price-max');

    if (slider) {
        noUiSlider.create(slider, {
            start: [200000, 1000000], // Example start values
            connect: true,
            range: {
                'min': 0,
                'max': 5000000
            },
            step: 10000,
            format: {
                to: function(value) {
                    return 'R$ ' + Math.round(value).toLocaleString('pt-BR');
                },
                from: function(value) {
                    return Number(value.replace('R$', '').replace(/\./g, '').replace(/\s/g, ''));
                }
            }
        });

        // Update inputs on slider update
        slider.noUiSlider.on('update', function(values, handle) {
            if (handle === 0) {
                minInput.value = values[0];
            } else {
                maxInput.value = values[1];
            }
        });

        // Update slider on input change
        minInput.addEventListener('change', function() {
            slider.noUiSlider.set([this.value, null]);
        });

        maxInput.addEventListener('change', function() {
            slider.noUiSlider.set([null, this.value]);
        });
    }

    // 4. Modal Open/Close
    $('#apaf-open-modal').on('click', function(e) {
        e.preventDefault();
        $('#apaf-modal').addClass('open');
    });

    $('#apaf-close-modal, .apaf-modal-overlay').on('click', function() {
        $('#apaf-modal').removeClass('open');
    });

    // 5. Numeric Specs Button Logic
    $('.apaf-num-buttons button').on('click', function() {
        var $btn = $(this);
        var $parent = $btn.closest('.apaf-num-buttons');
        var targetInputId = $parent.data('target');
        var value = $btn.data('value');

        // Toggle active class
        $parent.find('button').removeClass('active');
        $btn.addClass('active');

        // Update hidden input
        $('#apaf_' + targetInputId).val(value);
    });

    // 6. Search Button Logic (Example)
    $('#apaf-search-btn, #apaf-apply-filters').on('click', function(e) {
        e.preventDefault();
        // Collect all data
        var data = {
            type: $('input[name="apaf_type"]:checked').val(),
            city: $('#apaf-city-select').val(),
            neighborhood: $('#apaf-neighborhood-select').val(),
            zone: $('#apaf-zone').val(),
            price_min: $('#apaf-price-min').val(),
            price_max: $('#apaf-price-max').val(),
            property_types: [],
            bedrooms: $('#apaf_bedrooms').val(),
            bathrooms: $('#apaf_bathrooms').val(),
            garages: $('#apaf_garages').val(),
            financing: $('input[name="apaf_financing"]').is(':checked') ? 1 : 0
        };

        $('input[name="tipo_imovel[]"]:checked').each(function() {
            data.property_types.push($(this).val());
        });

        console.log('Search Data:', data);
        alert('Filtros aplicados! Verifique o console para os dados.');
        $('#apaf-modal').removeClass('open');
    });

});
