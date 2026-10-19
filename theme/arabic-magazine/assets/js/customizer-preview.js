/**
 * Customizer Live Preview JavaScript
 * Arabic Magazine Theme
 */

(function ($) {
  'use strict';

  // Site title
  wp.customize('blogname', function (value) {
    value.bind(function (newVal) {
      $('.am-header__site-name, .am-footer .am-header__site-name').text(newVal);
    });
  });

  // Site description
  wp.customize('blogdescription', function (value) {
    value.bind(function (newVal) {
      $('.am-footer__desc').text(newVal);
    });
  });

  // Accent color
  wp.customize('am_accent_color', function (value) {
    value.bind(function (newVal) {
      document.documentElement.style.setProperty('--clr-accent', newVal);
    });
  });

})(jQuery);
