/**
 * اسکریپت پیشخان: انتخاب تصویر روکش و انتخاب گروهی محصولات.
 * (توضیحات فارسی، مطابق سیاست کدنویسی پروژه)
 */
(function ($) {
  'use strict';

  $(function () {
    /* ---------- انتخاب تصویر روکش ---------- */
    var frame = null;

    $('#slp-pick').on('click', function (event) {
      event.preventDefault();

      if (!window.wp || !wp.media) {
        return;
      }

      if (!frame) {
        frame = wp.media({
          title: 'انتخاب تصویر روکش پروف',
          button: { text: 'استفاده از این تصویر' },
          library: { type: 'image' },
          multiple: false,
        });

        frame.on('select', function () {
          var attachment = frame.state().get('selection').first().toJSON();
          var url = attachment.sizes && attachment.sizes.medium ? attachment.sizes.medium.url : attachment.url;

          $('#slp-overlay').val(attachment.id);
          $('#slp-preview').attr('src', url);
          $('#slp-preview-wrap').show();
        });
      }

      frame.open();
    });

    $('#slp-clear').on('click', function (event) {
      event.preventDefault();
      $('#slp-overlay').val('');
      $('#slp-preview').attr('src', '');
      $('#slp-preview-wrap').hide();
    });

    /* ---------- انتخاب همه در کاتالوگ ---------- */
    $('#slp-all').on('change', function () {
      var checked = $(this).prop('checked');
      $('.slp-table tbody input[type="checkbox"]').prop('checked', checked);
    });

    /* ---------- نمایش/پنهان کردن انتخاب مخاطب ---------- */
    $('select[name="slp_action"]').on('change', function () {
      var isAudience = $(this).val() === 'set_audience';
      $('select[name="slp_audience"]').toggle(isAudience);
    }).trigger('change');
  });
})(jQuery);