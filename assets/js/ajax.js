jQuery(document).ready(function($) {
    // স্টুডেন্ট সার্চ AJAX
    $('#search-students').on('click', function() {
        $.ajax({
            url: sms_ajax_object.ajax_url,
            type: 'POST',
            data: {
                action: 'search_students',
                class: $('.student-filter[name="class"]').val(),
                section: $('.student-filter[name="section"]').val()
            },
            success: function(response) {
                $('#student-results').html(response);
            }
        });
    });
});