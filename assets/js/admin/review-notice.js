/**
 * ScriptsLab review notice actions.
 *
 * @package ScriptsLab
 */

(function ($) {
  'use strict';

  const settings = window.scriptsLabReview || {};

  /**
   * Send the chosen action and hide the notice.
   *
   * @param {jQuery} $notice Notice element.
   * @param {string} action  AJAX action.
   */
  const sendAction = ($notice, action) => {
    $notice.css('opacity', 0.5);
    $.post(settings.ajaxUrl, { action, nonce: settings.nonce }).always(() => $notice.fadeOut());
  };

  $(document).on('click', '.cvx-review-notice .cvx-review-action', (event) => {
    const $button = $(event.currentTarget);
    sendAction($button.closest('.cvx-review-notice'), $button.data('cvxAction'));
  });

  // Dismissing the notice with the core "×" button means "maybe later".
  $(document).on('click', '.cvx-review-notice .notice-dismiss', (event) => {
    sendAction($(event.currentTarget).closest('.cvx-review-notice'), 'scriptslab_review_later');
  });
})(jQuery);
