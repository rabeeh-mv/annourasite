/**
 * Magazine Manager — Custom Admin JavaScript
 */

document.addEventListener('DOMContentLoaded', function () {
  'use strict';

  // Modal handlers
  document.querySelectorAll('[data-open-modal]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var modalId = btn.getAttribute('data-open-modal');
      var modal = document.getElementById(modalId);
      if (modal) {
        modal.classList.add('is-open');

        // Optional pre-fill data attributes
        var subId = btn.getAttribute('data-sub-id');
        if (subId) {
          var input = modal.querySelector('input[name="subscription_id"]');
          if (input) input.value = subId;
        }

        var payId = btn.getAttribute('data-payment-id');
        if (payId) {
          var payInput = modal.querySelector('input[name="payment_id"]');
          if (payInput) payInput.value = payId;
        }

        var issueId = btn.getAttribute('data-issue-id');
        if (issueId) {
          var issueInput = modal.querySelector('input[name="issue_id"]');
          if (issueInput) issueInput.value = issueId;
        }

        var submissionId = btn.getAttribute('data-submission-id');
        if (submissionId) {
          var subInput = modal.querySelector('input[name="submission_id"]');
          if (subInput) subInput.value = submissionId;
        }
      }
    });
  });

  document.querySelectorAll('[data-close-modal]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var modal = btn.closest('.am-modal');
      if (modal) modal.classList.remove('is-open');
    });
  });

  // Close modal on escape
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      document.querySelectorAll('.am-modal.is-open').forEach(function (modal) {
        modal.classList.remove('is-open');
      });
    }
  });

  // Table filter reload
  document.querySelectorAll('.am-table-filter select').forEach(function (select) {
    select.addEventListener('change', function () {
      select.form && select.form.submit();
    });
  });
});
