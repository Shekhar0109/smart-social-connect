jQuery(document).ready(function ($) {

    /* ==========================
       INIT WORDPRESS COLOR PICKER
    ========================== */
    $('.swb-color-field').wpColorPicker();


    /* ==========================
       Smooth fade in
    ========================== */
    $('.wrap').hide().fadeIn(300);


    /* ==========================
       Tab hover animation
    ========================== */
    $('.nav-tab').hover(
        function () { $(this).css('transform', 'translateY(-2px)'); },
        function () { $(this).css('transform', 'translateY(0)'); }
    );

});