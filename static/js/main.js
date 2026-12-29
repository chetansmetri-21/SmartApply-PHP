/**
 * SmartApply – Online Student Registration Portal
 * Interactive JavaScript & jQuery Validation / UI Handlers
 */

$(document).ready(function () {
  'use strict';

  // --------------------------------------------------------------------------
  // 1. Sticky Header Shadow & Mobile Navigation Toggle
  // --------------------------------------------------------------------------
  $(window).on('scroll', function () {
    if ($(this).scrollTop() > 16) {
      $('#siteHeader').addClass('scrolled');
    } else {
      $('#siteHeader').removeClass('scrolled');
    }
  });

  $('#navToggle').on('click', function () {
    var $nav = $('#mainNav');
    var isOpen = $nav.hasClass('is-open');
    $nav.toggleClass('is-open');
    $(this).attr('aria-expanded', String(!isOpen));
  });

  // Close mobile menu when a nav link is clicked
  $('.nav-link').on('click', function () {
    $('#mainNav').removeClass('is-open');
    $('#navToggle').attr('aria-expanded', 'false');
  });

  // --------------------------------------------------------------------------
  // 2. Dismissible Flash Notifications
  // --------------------------------------------------------------------------
  $(document).on('click', '.alert-close', function () {
    $(this).closest('.alert').fadeOut(200, function () {
      $(this).remove();
    });
  });

  if ($('.js-auto-dismiss').length) {
    setTimeout(function () {
      $('.js-auto-dismiss').fadeOut(400);
    }, 6500);
  }

  // --------------------------------------------------------------------------
  // 3. Password Visibility Toggle
  // --------------------------------------------------------------------------
  $(document).on('click', '.js-toggle-password', function () {
    var targetSelector = $(this).data('target');
    var $input = $(targetSelector);
    if (!$input.length) return;

    var isPassword = $input.attr('type') === 'password';
    $input.attr('type', isPassword ? 'text' : 'password');
    $(this).text(isPassword ? 'Hide' : 'Show');
  });

  // --------------------------------------------------------------------------
  // 4. Home Page Course Category Filter Tabs
  // --------------------------------------------------------------------------
  $('.filter-tab').on('click', function () {
    var category = $(this).data('category');
    $('.filter-tab').removeClass('active');
    $(this).addClass('active');

    $('.course-card').each(function () {
      var cardCat = $(this).data('category');
      if (category === 'all' || cardCat === category) {
        $(this).stop(true, true).fadeIn(220);
      } else {
        $(this).stop(true, true).hide();
      }
    });
  });

  // --------------------------------------------------------------------------
  // 5. Validation Helpers
  // --------------------------------------------------------------------------
  function setFieldError($field, message) {
    var $group = $field.closest('.form-group');
    $field.removeClass('is-valid').addClass('is-invalid');
    $group.find('.field-error').text(message);
  }

  function clearFieldError($field) {
    var $group = $field.closest('.form-group');
    $field.removeClass('is-invalid').addClass('is-valid');
    $group.find('.field-error').text('');
  }

  function isValidEmail(email) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email);
  }

  function calculateAge(dobString) {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(dobString)) return -1;
    var parts = dobString.split('-');
    var year = parseInt(parts[0], 10);
    var month = parseInt(parts[1], 10) - 1;
    var day = parseInt(parts[2], 10);
    var dob = new Date(year, month, day);
    if (
      isNaN(dob.getTime()) ||
      dob.getFullYear() !== year ||
      dob.getMonth() !== month ||
      dob.getDate() !== day
    ) {
      return -1;
    }
    var today = new Date();
    var age = today.getFullYear() - dob.getFullYear();
    var m = today.getMonth() - dob.getMonth();
    if (m < 0 || (m === 0 && today.getDate() < dob.getDate())) {
      age--;
    }
    return age;
  }

  // --------------------------------------------------------------------------
  // 6. Password Strength Meter (Registration Page)
  // --------------------------------------------------------------------------
  $('#regPassword').on('input', function () {
    var val = $(this).val();
    var score = 0;

    if (val.length >= 8) score++;
    if (/[a-z]/.test(val) && /[A-Z]/.test(val)) score++;
    if (/\d/.test(val)) score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;

    var widths = ['0%', '25%', '50%', '75%', '100%'];
    var colors = ['#e2e8f0', '#dc2626', '#d97706', '#2563eb', '#16a34a'];
    var labels = ['Enter a strong password (min 8 chars)', 'Weak', 'Fair', 'Good', 'Strong'];

    $('#strengthFill').css({
      width: widths[score],
      backgroundColor: colors[score]
    });
    $('#strengthLabel').text('Password strength: ' + labels[score]);

    if ($('#confirmPassword').val() !== '') {
      validateRegField('confirmPassword');
    }
  });

  // --------------------------------------------------------------------------
  // 7. Student Registration Form Validation (Client-Side via jQuery)
  // --------------------------------------------------------------------------
  var $regForm = $('#registrationForm');

  function validateRegField(fieldId) {
    var $el = $('#' + fieldId);
    if (!$el.length) return true;
    var val = $.trim($el.val());

    switch (fieldId) {
      case 'fullName':
        if (val.length < 3 || !/^[A-Za-z\s.'-]+$/.test(val)) {
          setFieldError($el, 'Please enter a valid full name (at least 3 letters).');
          return false;
        }
        clearFieldError($el);
        return true;

      case 'regEmail':
        if (!isValidEmail(val)) {
          setFieldError($el, 'Please enter a valid email address.');
          return false;
        }
        clearFieldError($el);
        return true;

      case 'phone':
        if (!/^[6-9]\d{9}$/.test(val)) {
          setFieldError($el, 'Enter a valid 10-digit mobile number.');
          return false;
        }
        clearFieldError($el);
        return true;

      case 'dob':
        var age = calculateAge(val);
        if (!val || age < 15 || age > 65) {
          setFieldError($el, 'Applicant must be between 15 and 65 years old.');
          return false;
        }
        clearFieldError($el);
        return true;

      case 'gender':
        if (!val) {
          setFieldError($el, 'Please select your gender.');
          return false;
        }
        clearFieldError($el);
        return true;

      case 'address':
        if (val.length < 8) {
          setFieldError($el, 'Please enter your complete residential address.');
          return false;
        }
        clearFieldError($el);
        return true;

      case 'city':
      case 'state':
        if (val.length < 2) {
          setFieldError($el, 'This field is required.');
          return false;
        }
        clearFieldError($el);
        return true;

      case 'pincode':
        if (!/^\d{6}$/.test(val)) {
          setFieldError($el, 'Enter a valid 6-digit PIN code.');
          return false;
        }
        clearFieldError($el);
        return true;

      case 'prevSchool':
      case 'boardUniversity':
        if (val.length < 2) {
          setFieldError($el, 'Please enter your institution / board details.');
          return false;
        }
        clearFieldError($el);
        return true;

      case 'passingYear':
        var yr = parseInt(val, 10);
        var currentYr = new Date().getFullYear();
        if (isNaN(yr) || yr < 1995 || yr > currentYr + 1) {
          setFieldError($el, 'Enter a valid passing year.');
          return false;
        }
        clearFieldError($el);
        return true;

      case 'percentage':
        var pct = parseFloat(val);
        if (isNaN(pct) || pct < 0 || pct > 100) {
          setFieldError($el, 'Enter percentage between 0 and 100.');
          return false;
        }
        clearFieldError($el);
        return true;

      case 'course':
        if (!val) {
          setFieldError($el, 'Please choose your desired course.');
          return false;
        }
        clearFieldError($el);
        return true;

      case 'regPassword':
        if (val.length < 8 || !/[A-Za-z]/.test(val) || !/\d/.test(val)) {
          setFieldError($el, 'Password must be at least 8 characters with letters and numbers.');
          return false;
        }
        clearFieldError($el);
        return true;

      case 'confirmPassword':
        if (val === '' || val !== $('#regPassword').val()) {
          setFieldError($el, 'Passwords do not match.');
          return false;
        }
        clearFieldError($el);
        return true;
    }
    return true;
  }

  if ($regForm.length) {
    var regFieldIds = [
      'fullName', 'regEmail', 'phone', 'dob', 'gender',
      'address', 'city', 'state', 'pincode',
      'prevSchool', 'boardUniversity', 'passingYear', 'percentage',
      'course', 'regPassword', 'confirmPassword'
    ];

    $.each(regFieldIds, function (_, id) {
      $('#' + id).on('blur change', function () {
        validateRegField(id);
      });
    });

    $regForm.on('submit', function (e) {
      var allValid = true;
      var $firstInvalid = null;

      $.each(regFieldIds, function (_, id) {
        if (!validateRegField(id)) {
          allValid = false;
          if (!$firstInvalid) {
            $firstInvalid = $('#' + id);
          }
        }
      });

      if (!$('#termsCheck').is(':checked')) {
        allValid = false;
        $('#termsError').text('Please confirm the applicant declaration to proceed.');
        if (!$firstInvalid) {
          $firstInvalid = $('#termsCheck');
        }
      } else {
        $('#termsError').text('');
      }

      if (!allValid) {
        e.preventDefault();
        if ($firstInvalid && $firstInvalid.length) {
          $('html, body').animate({
            scrollTop: $firstInvalid.offset().top - 120
          }, 350);
          $firstInvalid.focus();
        }
      }
    });
  }

  // --------------------------------------------------------------------------
  // 8. Student & Admin Login Form Validation
  // --------------------------------------------------------------------------
  $('#loginForm, #adminLoginForm').on('submit', function (e) {
    var valid = true;
    var $form = $(this);

    $form.find('[data-required="true"]').each(function () {
      var $input = $(this);
      var val = $.trim($input.val());
      if (val === '') {
        setFieldError($input, 'This field is required.');
        valid = false;
      } else if ($input.attr('type') === 'email' && !isValidEmail(val)) {
        setFieldError($input, 'Please enter a valid email address.');
        valid = false;
      } else {
        clearFieldError($input);
      }
    });

    if (!valid) {
      e.preventDefault();
    }
  });

  // --------------------------------------------------------------------------
  // 9. Home Contact Form Validation & AJAX Submission
  // --------------------------------------------------------------------------
  $('#contactForm').on('submit', function (e) {
    e.preventDefault();
    var $form = $(this);
    var $feedback = $('#contactFeedback');
    var $submitBtn = $('#contactSubmitBtn');

    var $name = $('#contactName');
    var $email = $('#contactEmail');
    var $subject = $('#contactSubject');
    var $message = $('#contactMessage');

    var ok = true;
    if ($.trim($name.val()).length < 2) {
      setFieldError($name, 'Please enter your name.');
      ok = false;
    } else {
      clearFieldError($name);
    }

    if (!isValidEmail($.trim($email.val()))) {
      setFieldError($email, 'Please enter a valid email.');
      ok = false;
    } else {
      clearFieldError($email);
    }

    if ($.trim($subject.val()).length < 3) {
      setFieldError($subject, 'Please enter a short subject.');
      ok = false;
    } else {
      clearFieldError($subject);
    }

    if ($.trim($message.val()).length < 10) {
      setFieldError($message, 'Message must be at least 10 characters.');
      ok = false;
    } else {
      clearFieldError($message);
    }

    if (!ok) return;

    $submitBtn.prop('disabled', true).text('Sending...');
    $feedback.empty();

    $.ajax({
      url: $form.attr('action'),
      method: 'POST',
      data: $form.serialize(),
      dataType: 'json'
    })
      .done(function (res) {
        if (res && res.success) {
          var $alert = $('<div class="alert alert-success"></div>').append($('<span></span>').text(res.message));
          $feedback.empty().append($alert);
          $form[0].reset();
          $form.find('.form-control').removeClass('is-valid is-invalid');
        } else {
          var errMsg = (res && res.message) ? res.message : 'Unable to send message right now.';
          var $errAlert = $('<div class="alert alert-error"></div>').append($('<span></span>').text(errMsg));
          $feedback.empty().append($errAlert);
        }
      })
      .fail(function () {
        var $failAlert = $('<div class="alert alert-error"></div>').append(
          $('<span></span>').text('Server error occurred. Please ensure the PHP web server is running.')
        );
        $feedback.empty().append($failAlert);
      })
      .always(function () {
        $submitBtn.prop('disabled', false).text('Send Inquiry');
      });
  });

  // --------------------------------------------------------------------------
  // 10. Admin Dashboard: Modals (Update Status & Delete Confirmation)
  // --------------------------------------------------------------------------
  $(document).on('click', '.js-open-status-modal', function () {
    var id = $(this).data('id');
    var appId = $(this).data('app-id');
    var name = $(this).data('name');
    var status = $(this).data('status');
    var remarks = $(this).data('remarks') || '';

    $('#modalStudentId').val(id);
    $('#modalStudentLabel').text(name + ' (' + appId + ')');
    $('#modalStatusSelect').val(status);
    $('#modalRemarksInput').val(remarks);
    $('#statusModal').addClass('is-open');
  });

  $(document).on('click', '.js-open-delete-modal', function () {
    var id = $(this).data('id');
    var appId = $(this).data('app-id');
    var name = $(this).data('name');

    $('#deleteStudentId').val(id);
    $('#deleteStudentName').text(name);
    $('#deleteStudentAppId').text(appId);
    $('#deleteModal').addClass('is-open');
  });

  $(document).on('click', '.js-close-modal', function () {
    $(this).closest('.modal-backdrop').removeClass('is-open');
  });

  $(document).on('click', '.modal-backdrop', function (e) {
    if ($(e.target).hasClass('modal-backdrop')) {
      $(this).removeClass('is-open');
    }
  });

  // Quick instant client-side row filter on Admin search box typing (alongside server filter)
  $('#adminSearchInput').on('keyup', function () {
    var query = $(this).val().toLowerCase().trim();
    var visibleCount = 0;

    $('#studentsTable tbody tr.student-row').each(function () {
      var text = $(this).text().toLowerCase();
      var match = text.indexOf(query) !== -1;
      $(this).toggle(match);
      if (match) visibleCount++;
    });

    if ($('#liveFilterCount').length) {
      $('#liveFilterCount').text(visibleCount);
    }
  });
});
