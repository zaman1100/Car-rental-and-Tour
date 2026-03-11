(function($){
    'use strict';

    function openModal() {
        $('#trcm-car-modal').addClass('is-open');
        $('body').addClass('trcm-no-scroll');
    }

    function closeModal() {
        $('#trcm-car-modal').removeClass('is-open');
        $('body').removeClass('trcm-no-scroll');
    }

    function handleCarGrid() {
        $(document).on('click', '.trcm-book-now', function(e){
            e.preventDefault();
            var carId = $(this).data('car-id');
            if (!carId) return;

            var $details = $('#trcm-modal-car-details');
            var $response = $('#trcm-car-booking-response');
            $details.html('<p>Loading...</p>');
            $response.removeClass('trcm-success trcm-error').text('');
            $('#trcm_booking_car_id').val(carId);

            $.post(TRCM.ajax_url, {
                action: 'trcm_get_car',
                nonce: TRCM.nonce,
                car_id: carId
            }, function(resp){
                if (resp && resp.success) {
                    $details.html(resp.data.html);
                    $('#trcm_booking_car_id').val(resp.data.car_id);
                    openModal();
                } else {
                    $details.html('<p>Could not load car details.</p>');
                    openModal();
                }
            }, 'json');
        });

        // Close modal
        $(document).on('click', '.trcm-modal-close, .trcm-modal-overlay', function(){
            closeModal();
        });
        $(document).on('keyup', function(e){
            if (e.key === 'Escape') {
                closeModal();
            }
        });

        // Car booking form submit
        $('#trcm-car-booking-form').on('submit', function(e){
            e.preventDefault();
            var $form = $(this);
            var $resp = $('#trcm-car-booking-response');
            $resp.removeClass('trcm-success trcm-error').text('Submitting...');

            $.post(TRCM.ajax_url, $form.serialize(), function(resp){
                if (resp && resp.success) {
                    $resp.addClass('trcm-success').text(resp.data.message || 'Booking submitted.');
                    $form[0].reset();
                } else {
                    $resp.addClass('trcm-error').text((resp && resp.data && resp.data.message) ? resp.data.message : 'Error submitting booking.');
                }
            }, 'json');
        });
    }

    function handleTourBookingForm() {
        var $form = $('#trcm-tour-booking-form');
        if (!$form.length) return;

        var $resp = $('#trcm-tour-booking-response');

        $form.on('submit', function(e){
            e.preventDefault();
            $resp.removeClass('trcm-success trcm-error').text('Submitting...');

            $.post(TRCM.ajax_url, $form.serialize(), function(resp){
                if (resp && resp.success) {
                    $resp.addClass('trcm-success').text(resp.data.message || 'Booking submitted.');
                    $form[0].reset();
                } else {
                    $resp.addClass('trcm-error').text((resp && resp.data && resp.data.message) ? resp.data.message : 'Error submitting booking.');
                }
            }, 'json');
        });
    }

    function handleFaqAccordion() {
        $(document).on('click', '.trcm-accordion-header', function(){
            var $item = $(this).closest('.trcm-accordion-item');
            $item.toggleClass('is-open');
            $item.find('.trcm-accordion-body').slideToggle(150);
        });
    }

    $(document).ready(function(){
        handleCarGrid();
        handleTourBookingForm();
        handleFaqAccordion();
    });

})(jQuery);