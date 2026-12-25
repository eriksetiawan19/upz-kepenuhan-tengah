/*!
 * UPZ Kepenuhan Tengah — base-ajax.js
 * Helper request data ke backend. Dimuat SETELAH app.bundle.js template dan SweetAlert2.
 * Pola & nama fungsi mengikuti keuangan-new / wms-custom. Semua halaman wajib memakai helper ini,
 * jangan menulis $.ajax / fetch mentah.
 *
 * DAFTAR ISI
 *  0. Teks        — __(), teks plugin template dari lang/id/js.php
 *  1. Core        — BlockUI, UnBlockUI, getFormGroupId, serializeFormToNestedObject, appAlert
 *  2. Error       — errorAjaxResponse, removeInvalidClass, formValidation
 *  3. Request     — ajaxRequest, ajaxGetData, ajaxPostData, ajaxDeleteData, ajaxFormSubmit
 *  4. CRUD modal  — resetFormById, initSimpleModalCrud, handleAdd, handleEdit, handleDelete
 *  5. DataTables  — penanganan error request tabel
 *  6. Komponen form — initSelect2Ajax, select2AddButton, select2SelectNewOption, setDateValue, setPhoneValue, formatMinutes, modal bertumpuk
 *
 * Format response backend (ResponseHelper): { status: "success"|"error", message, data }.
 */

/* ==========================================================================
   0. Teks
   Teks JS diambil dari lang/id/js.php (window.APP_LANG, diisi layouts/partials/app-config).
   ========================================================================== */
function __(key, replace) {
  var text = (window.APP_LANG && Object.prototype.hasOwnProperty.call(window.APP_LANG, key)) ? window.APP_LANG[key] : key;
  $.each(replace || {}, function (name, value) {
    text = text.split(':' + name).join(value);
  });
  return text;
}

function appLocale() {
  return (window.APP_CONFIG && window.APP_CONFIG.locale) || 'id';
}

// Plugin template (app.bundle.js) memasang teks bawaan; timpa dengan teks dari lang/id/js.php agar seragam.
(function ($) {
  if ($.fn.dataTable) {
    $.extend(true, $.fn.dataTable.defaults, {
      language: {
        emptyTable: '<div class="app-dt-empty"><i class="ph-duotone ph-tray"></i><span>' + __('No data yet') + '</span></div>',
        zeroRecords: '<div class="app-dt-empty"><i class="ph-duotone ph-magnifying-glass"></i><span>' + __('No matching data') + '</span></div>',
        info: __('Showing _START_–_END_ of _TOTAL_ entries'),
        infoEmpty: __('Showing 0 entries'),
        infoFiltered: __('(filtered from _MAX_)'),
        lengthMenu: __('Show _MENU_'),
        loadingRecords: __('Loading...'),
        processing: '<span class="spinner-border spinner-border-sm text-primary" aria-hidden="true"></span>' + __('Loading data...'),
        aria: {
          sortAscending: __(': sort ascending'),
          sortDescending: __(': sort descending'),
          orderable: __('Click to sort'),
          orderableReverse: __('Click to reverse sort'),
          orderableRemove: __('Click to remove sort'),
          paginate: { first: __('First page'), previous: __('Previous'), next: __('Next'), last: __('Last page') }
        }
      }
    });
  }

  if (appLocale() === 'id') return;

  // select2 & flatpickr: template mengunci locale 'id'.
  if ($.fn.select2) $.fn.select2.defaults.set('language', appLocale());
  if (window.flatpickr && window.flatpickr.l10ns) window.flatpickr.l10ns.id = window.flatpickr.l10ns.default;

  // Tombol & judul dropdown "Kolom" bawaan AppDataTable.buildColumnToggle.
  if (window.AppDataTable && AppDataTable.buildColumnToggle) {
    var buildColumnToggle = AppDataTable.buildColumnToggle;
    AppDataTable.buildColumnToggle = function (api, tableEl, target) {
      var result = buildColumnToggle.apply(this, arguments);
      $('.app-dt-colvis-title').text(__('Show columns'));
      $('button:has(> .ph-columns)').each(function () {
        if ($(this).text().trim() === 'Kolom') $(this).html('<i class="ph ph-columns"></i>' + __('Columns'));
      });
      return result;
    };
  }
})(jQuery);

/* ==========================================================================
   1. Core
   ========================================================================== */
function BlockUI() {
  var el = document.getElementById('app_blockui');
  if (el) el.classList.add('show');
}

function UnBlockUI() {
  var el = document.getElementById('app_blockui');
  if (el) el.classList.remove('show');
}

function getFormGroupId(id) {
  return '#form_group_' + id;
}

function csrfToken() {
  var meta = document.querySelector('meta[name="csrf-token"]');
  return meta ? meta.content : '';
}

// name="a[b][]" → { a: { b: [...] } }
function serializeFormToNestedObject(form) {
  function parseKey(key) {
    return key.replace(/\]/g, '').split('[');
  }
  function assign(obj, keys, value) {
    var key = keys[0];
    if (keys.length === 1) {
      if (key === '') {
        if (!Array.isArray(obj)) obj = [];
        obj.push(value);
      } else {
        obj[key] = value;
      }
      return obj;
    }
    if (key === '') {
      if (!Array.isArray(obj)) obj = [];
      var last = obj[obj.length - 1];
      if (typeof last !== 'object' || last === null) {
        last = {};
        obj.push(last);
      }
      obj[obj.length - 1] = assign(last, keys.slice(1), value);
      return obj;
    }
    if (obj[key] === undefined) obj[key] = {};
    obj[key] = assign(obj[key], keys.slice(1), value);
    return obj;
  }

  var result = {};
  $(form).serializeArray().forEach(function (item) {
    result = assign(result, parseKey(item.name), item.value);
  });
  return result;
}

// SweetAlert dengan gaya tombol template.
var appSwal = Swal.mixin({
  buttonsStyling: false,
  customClass: {
    confirmButton: 'btn btn-primary',
    cancelButton: 'btn btn-light',
    denyButton: 'btn btn-danger'
  }
});

function appAlert(icon, title, text, opts) {
  return appSwal.fire($.extend({ icon: icon, title: title, html: text }, opts || {}));
}

/* ==========================================================================
   2. Error
   ========================================================================== */
function errorAjaxResponse(response) {
  var json = response.responseJSON || {};

  if (response.status === 401) {
    appAlert('error', __('Session expired'), json.message || __('Please sign in again.')).then(function () {
      window.location.href = (window.APP_CONFIG && window.APP_CONFIG.loginUrl) || '/login';
    });
  } else if (response.status === 419) {
    appAlert('error', __('Page expired'), __('Please reload this page.')).then(function () {
      location.reload();
    });
  } else if (response.status === 422 && json.errors) {
    var messages = [];
    $.each(json.errors, function (field, errs) { messages.push(errs.join('<br>')); });
    appAlert('error', __('Failed'), messages.join('<br>'));
  } else if (response.status >= 400 && json.message) {
    appAlert('error', __('Failed'), $('<div>').text(json.message).html());
  } else if (response.status >= 500) {
    appAlert('error', __('Failed'), __('A server error occurred.'));
  } else {
    appAlert('error', __('Failed'), __('Something went wrong, please try again.'));
  }
}

function removeInvalidClass(formSelector) {
  var $form = $(formSelector);
  $form.find('.is-invalid').removeClass('is-invalid');
  $form.find('.invalid-feedback').html('').removeClass('d-block');
}

function markInvalidInput($input, message) {
  $input.addClass('is-invalid');

  // Select2 menyembunyikan <select> aslinya, jadi tandai juga container-nya.
  $input.next('.select2').find('.select2-selection').addClass('is-invalid');
  // x-form-input-number: yang ber-name input hidden, tandai input tampilannya.
  if ($input.attr('type') === 'hidden' && $input.attr('id')) {
    $('[data-input-numeric][data-target="' + $input.attr('id') + '"]').addClass('is-invalid');
  }
  // x-form-phone: yang ber-name input hidden, tandai kolom angka & kode negaranya.
  if ($input.attr('type') === 'hidden' && $input.attr('id')) {
    var $phone = $('.app-phone[data-target="#' + $input.attr('id') + '"]');
    $phone.find('.app-phone-number').addClass('is-invalid');
    $phone.find('.select2-selection').addClass('is-invalid');
  }
  // x-form-date: flatpickr menampilkan altInput, input aslinya tersembunyi.
  if ($input[0] && $input[0]._flatpickr && $input[0]._flatpickr.altInput) {
    $($input[0]._flatpickr.altInput).addClass('is-invalid');
  }

  var $feedback = $input.nextAll('.invalid-feedback').first();
  if (!$feedback.length) $feedback = $input.closest('.form-group').find('.invalid-feedback').first();
  if ($feedback.length) $feedback.html($('<div>').text(message).html()).addClass('d-block');
}

function formValidation(errorResponse, formSelector) {
  $.each(errorResponse.errors || {}, function (key, messages) {
    var segments = key.split('.');
    var field = segments[0];
    var index = segments.length > 1 && /^\d+$/.test(segments[segments.length - 1])
      ? parseInt(segments[segments.length - 1], 10)
      : null;

    // Field bersarang: "daftar.0.nama" → name="daftar[0][nama]"
    if (segments.length > 1) {
      var nested = field + segments.slice(1).map(function (s) { return '[' + s + ']'; }).join('');
      var $nested = $(formSelector + ' [name="' + nested + '"]');
      if ($nested.length) {
        $nested.each(function () { markInvalidInput($(this), messages[0]); });
        return;
      }
    }

    var $input = $(formSelector + ' [name="' + field + '"], ' + formSelector + ' [name="' + field + '[]"]');
    if (!$input.length) {
      // Error untuk grup isian (mis. "days", "cycle"): tampilkan di wadah x-form-group id="{field}".
      var $groupFeedback = $(formSelector + ' ' + getFormGroupId(key.replace(/\./g, '_'))).children('.invalid-feedback');
      if ($groupFeedback.length) $groupFeedback.text(messages[0]).addClass('d-block');
      return;
    }
    if (index !== null && $input.length > 1) $input = $input.eq(index);

    $input.each(function () { markInvalidInput($(this), messages[0]); });
  });

  var $first = $(formSelector).find('.is-invalid').first();
  if ($first.length) $first.trigger('focus');
}

/* ==========================================================================
   3. Request
   ========================================================================== */
/**
 * Opsi: url, method (POST|PUT|DELETE|PATCH), data (object/FormData), confirm {title,text,confirmText},
 * beforeSubmit(data), onSuccess(res), onError(xhr), showSuccessAlert, formSelector,
 * encodePayload, blockUI, showErrorAlert, submitButton (tombol yang diberi state loading).
 */
function ajaxRequest(opts) {
  var o = $.extend({
    method: 'POST',
    data: {},
    confirm: null,
    beforeSubmit: null,
    onSuccess: null,
    onError: null,
    showSuccessAlert: true,
    successText: __('Success!'),
    errorText: __('Failed to process data!'),
    formSelector: null,
    encodePayload: false,
    blockUI: true,
    showErrorAlert: true,
    submitButton: null
  }, opts);

  var submit = function () {
    if (typeof o.beforeSubmit === 'function') o.beforeSubmit(o.data);
    if (o.blockUI) BlockUI();
    if (o.submitButton && window.AppButton) AppButton.loading(o.submitButton, true);

    var payload = o.data instanceof FormData ? Object.fromEntries(o.data) : $.extend({}, o.data);
    var method = String(o.method).toUpperCase();
    if (['PUT', 'PATCH', 'DELETE'].indexOf(method) !== -1) {
      payload._method = method;
      method = 'POST';
    }
    if (o.encodePayload) {
      payload = { _method: payload._method, d_payload: encodeUrlSafeBase64(JSON.stringify(payload)) };
    }

    var done = function () {
      if (o.blockUI) UnBlockUI();
      if (o.submitButton && window.AppButton) AppButton.loading(o.submitButton, false);
    };

    return $.ajax({
      url: o.url,
      type: method,
      contentType: 'application/json',
      headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrfToken(), Accept: 'application/json' },
      data: JSON.stringify(payload),
      dataType: 'json',
      success: function (res) {
        done();
        if (res && res.status === 'success') {
          if (o.showSuccessAlert) {
            appSwal.fire({
              icon: 'success',
              title: __('Success'),
              text: res.message || o.successText,
              timer: 1000,
              timerProgressBar: true
            }).then(function () {
              if (typeof o.onSuccess === 'function') o.onSuccess(res);
            });
          } else if (typeof o.onSuccess === 'function') {
            o.onSuccess(res);
          }
        } else if (o.showErrorAlert) {
          appAlert('error', __('Failed'), (res && res.message) || o.errorText);
        }
      },
      error: function (xhr) {
        done();
        if (o.showErrorAlert) {
          if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors && o.formSelector) {
            formValidation(xhr.responseJSON, o.formSelector);
          } else {
            errorAjaxResponse(xhr);
          }
        }
        if (typeof o.onError === 'function') o.onError(xhr);
      }
    });
  };

  if (o.confirm) {
    appSwal.fire({
      icon: 'warning',
      title: o.confirm.title || 'Konfirmasi',
      text: o.confirm.text || __('Are you sure?'),
      showCancelButton: true,
      confirmButtonText: o.confirm.confirmText || __('Yes, continue'),
      cancelButtonText: o.confirm.cancelText || __('Cancel'),
      reverseButtons: true,
      customClass: {
        confirmButton: 'btn ' + (o.confirm.danger ? 'btn-danger' : 'btn-primary'),
        cancelButton: 'btn btn-light'
      }
    }).then(function (result) {
      if (result.isConfirmed) submit();
    });
    return null;
  }

  return submit();
}

function ajaxGetData(opts) {
  BlockUI();
  return $.ajax({
    url: opts.url,
    type: 'GET',
    dataType: 'json',
    headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
    success: function (res) {
      UnBlockUI();
      if (res && res.status === 'success') {
        if (typeof opts.onSuccess === 'function') opts.onSuccess(res);
      } else {
        appAlert('error', __('Failed'), (res && res.message) || __('Data not found'));
      }
    },
    error: function (xhr) {
      UnBlockUI();
      errorAjaxResponse(xhr);
    }
  });
}

function ajaxPostData(opts) {
  return ajaxRequest(opts);
}

function ajaxDeleteData(opts) {
  return ajaxRequest($.extend({}, opts, {
    method: 'DELETE',
    confirm: {
      title: __('Delete data?'),
      text: opts.textConfirm || __('Deleted data cannot be restored.'),
      confirmText: __('Yes, delete'),
      danger: true
    }
  }));
}

// Mengikat submit form ke ajaxRequest. Data diambil dari form (nested name didukung).
function ajaxFormSubmit(opts) {
  var formId = opts.formId.charAt(0) === '#' ? opts.formId : '#' + opts.formId;
  var rest = $.extend({}, opts);
  delete rest.formId;
  delete rest.confirmBeforeSubmit;

  $(formId).off('submit.ajax').on('submit.ajax', function (e) {
    e.preventDefault();
    removeInvalidClass(formId);
    ajaxRequest($.extend({
      method: 'POST',
      confirm: opts.confirmBeforeSubmit ? { text: __('Are you sure you want to process this data?') } : null,
      submitButton: $(formId).find('[type="submit"]').first()
    }, rest, {
      data: serializeFormToNestedObject(formId),
      formSelector: formId
    }));
  });
}

/* ==========================================================================
   4. CRUD modal
   ========================================================================== */
function resetFormById(formId) {
  var $form = $(formId);
  if (!$form.length) return;
  $form[0].reset();
  $form.find('select').val(null).trigger('change');
  $form.find('[data-input-numeric]').trigger('change');
  $form.find('input').each(function () {
    if (!this._flatpickr) return;
    if (this.defaultValue) this._flatpickr.setDate(this.defaultValue, false);
    else this._flatpickr.clear(false);
  });
  $form.find('[data-app-maxlength]').trigger('input');
  $form.removeClass('was-validated');
  removeInvalidClass(formId);
}

function resolveRowId(el) {
  var id = $(el).data('id');
  return id !== undefined ? id : $(el).closest('tr').data('id');
}

/**
 * CRUD modal standar (tambah/edit/hapus) untuk satu entity.
 * Opsi: btnAdd, formModal, formId, createUrl, showUrlPattern, updateUrlPattern, deleteUrlPattern (pakai ':id'),
 * beforeCreateModalOpen(), beforeEditModalOpen(data), onSuccessProcess(res), onSuccessCreate/Update/Delete(res),
 * editSelector ('.edit-data'), deleteSelector ('.delete-data'), customActions [{selector, handler(el)}].
 */
function initSimpleModalCrud(options) {
  var o = $.extend({
    editSelector: '.edit-data',
    deleteSelector: '.delete-data',
    customActions: []
  }, options);

  var run = function (res, fn) {
    if (typeof o.onSuccessProcess === 'function') o.onSuccessProcess(res);
    if (typeof fn === 'function') fn(res);
  };
  var setTitle = function (mode) {
    var $title = $(o.formModal).find('.modal-title');
    var base = $title.data('title') || $title.text();
    $title.data('title', base).text(__(mode === 'create' ? 'Add :title' : 'Edit :title', { title: base }));
  };

  var openCreate = function () {
    resetFormById(o.formId);
    if (typeof o.beforeCreateModalOpen === 'function') o.beforeCreateModalOpen();
    setTitle('create');
    $(o.formModal).modal('show');
    ajaxFormSubmit({
      formId: o.formId,
      url: o.createUrl,
      onSuccess: function (res) {
        $(o.formModal).modal('hide');
        run(res, o.onSuccessCreate);
      }
    });
  };

  if (o.btnAdd) $(document).on('click', o.btnAdd, openCreate);

  if (o.editSelector) {
    $(document).on('click', o.editSelector, function (e) {
      e.preventDefault();
      var id = resolveRowId(this);
      resetFormById(o.formId);
      ajaxGetData({
        url: o.showUrlPattern.replace(':id', id),
        onSuccess: function (res) {
          if (typeof o.beforeEditModalOpen === 'function') o.beforeEditModalOpen(res.data);
          setTitle('edit');
          $(o.formModal).modal('show');
          ajaxFormSubmit({
            formId: o.formId,
            url: o.updateUrlPattern.replace(':id', id),
            method: 'PUT',
            onSuccess: function (r) {
              $(o.formModal).modal('hide');
              run(r, o.onSuccessUpdate);
            }
          });
        }
      });
    });
  }

  if (o.deleteSelector) {
    $(document).on('click', o.deleteSelector, function (e) {
      e.preventDefault();
      ajaxDeleteData({
        url: o.deleteUrlPattern.replace(':id', resolveRowId(this)),
        onSuccess: function (res) { run(res, o.onSuccessDelete); }
      });
    });
  }

  o.customActions.forEach(function (action) {
    $(document).on('click', action.selector, function (e) {
      e.preventDefault();
      action.handler(this, resolveRowId(this));
    });
  });

  return { openCreate: openCreate };
}

// Pola terpisah (wms-custom): dipakai bila modal berasal dari komponen reusable (x-data.*).
// Dibuka dari tombol "Add New Data" di dropdown select2 → setelah sukses, data baru ({id, text} dari
// respons store) langsung dipilih di select asal. fillForm(originSelect) menerima select asal itu (atau null).
function handleAdd(o) {
  $(document).on('click', o.button, function () {
    var originSelect = $(this).closest('.select2-dropdown').data('originSelect') || null;
    if (originSelect) $(originSelect).select2('close');

    resetFormById(o.formId);
    if (typeof o.fillForm === 'function') o.fillForm(originSelect);
    $(o.modalId).modal('show');
    ajaxFormSubmit({
      formId: o.formId,
      url: o.routeStore,
      onSuccess: function (res) {
        $(o.modalId).modal('hide');
        if (originSelect) select2SelectNewOption(originSelect, res && res.data);
        if (typeof o.onSuccess === 'function') o.onSuccess(res, originSelect);
      }
    });
  });
}

function handleEdit(o) {
  $(document).on('click', o.buttonClass || '.edit-data', function (e) {
    e.preventDefault();
    var id = resolveRowId(this);
    resetFormById(o.formId);
    ajaxGetData({
      url: o.routeShow.replace(':id', id),
      onSuccess: function (res) {
        if (typeof o.fillForm === 'function') o.fillForm(res.data);
        $(o.modalId).modal('show');
        ajaxFormSubmit({
          formId: o.formId,
          url: o.routeUpdate.replace(':id', id),
          method: 'PUT',
          onSuccess: function (r) {
            $(o.modalId).modal('hide');
            if (typeof o.onSuccess === 'function') o.onSuccess(r);
          }
        });
      }
    });
  });
}

function handleDelete(o) {
  $(document).on('click', o.buttonClass || '.delete-data', function (e) {
    e.preventDefault();
    ajaxDeleteData({
      url: o.routeDelete.replace(':id', resolveRowId(this)),
      onSuccess: function (res) {
        if (typeof o.onSuccess === 'function') o.onSuccess(res);
      }
    });
  });
}

/* ==========================================================================
   5. DataTables — error request (sesi habis, CSRF kedaluwarsa, dll.) pakai alert yang sama
   ========================================================================== */
if ($.fn.dataTable) {
  $.fn.dataTable.ext.errMode = 'none';
  $(document).on('xhr.dt', function (e, settings, json, xhr) {
    if (xhr && xhr.status >= 400) errorAjaxResponse(xhr);
  });
}

/* ==========================================================================
   6. Komponen form
   ========================================================================== */

/**
 * Inisialisasi (ulang) <select data-app-select2-ajax="url"> dari x-form-select2-ajax.
 * Opsi diambil dari atribut (url, data-placeholder, data-filter, data-selected, multiple);
 * overrides menimpa: { selectedValue, data, placeholder, url }.
 *   initSelect2Ajax('#role', { selectedValue: data.role });   // modal edit
 *   initSelect2Ajax('#kota', { data: { provinsi: $('#provinsi').val() } });   // select bertingkat
 */
function initSelect2Ajax(selector, overrides) {
  $(selector).each(function () {
    var $el = $(this);
    if (!this.id) return;
    var opts = $.extend({
      element: '#' + this.id,
      url: $el.attr('data-app-select2-ajax'),
      placeholder: $el.attr('data-placeholder'),
      multiple: this.multiple,
      data: $el.data('filter') || {},
      selectedValue: $el.data('selected')
    }, overrides || {});
    select2AjaxInit(opts);
    select2AddButton(this, $el.attr('data-add-button'));
  });
}

/**
 * Tombol "Add New Data" di bawah dropdown select2 (prop addButton x-form-select2-ajax).
 * Klik ditangani handleAdd komponen master x-data.* yang memakai id tombol yang sama.
 */
function select2AddButton(select, buttonId) {
  var $select = $(select);
  $select.off('select2:open.appAdd');
  if (!buttonId) return;

  $select.on('select2:open.appAdd', function () {
    var instance = $select.data('select2');
    var $dropdown = instance ? instance.$dropdown.filter('.select2-dropdown').add(instance.$dropdown.find('.select2-dropdown')).first() : $();
    if (!$dropdown.length) return;
    // Dibaca handleAdd: data baru langsung dipilih di select asal.
    $dropdown.data('originSelect', select);
    if ($dropdown.find('#' + buttonId).length) return;
    $dropdown.append(
      $('<div class="app-select2-add">').append(
        $('<button type="button" class="btn btn-sm btn-light-primary w-100">')
          .attr('id', buttonId)
          .append('<i class="ph ph-plus"></i>', document.createTextNode(__('Add New Data')))
      )
    );
  });
}

/** Tambahkan & pilih opsi {id, text} di select2 (single/multiple), mis. data yang baru dibuat. */
function select2SelectNewOption(select, item) {
  var $select = $(select);
  if (!$select.length || !item || item.id === null || item.id === undefined) return;

  var id = String(item.id);
  if (!$select.find('option').filter(function () { return this.value === id; }).length) {
    $select.append(new Option(item.text, id, false, false));
  }
  var values = $select.prop('multiple') ? ($select.val() || []).filter(function (v) { return v !== id; }).concat(id) : id;
  $select.val(values).trigger('change');
}

/** Durasi menit → "8 j 30 m" / "8h 30m" sesuai bahasa. */
function formatMinutes(minutes) {
  minutes = parseInt(minutes, 10) || 0;
  var hours = Math.floor(minutes / 60);
  var rest = minutes % 60;
  if (!hours) return __(':minutes m', { minutes: rest });
  return rest ? __(':hours h :minutes m', { hours: hours, minutes: rest }) : __(':hours h', { hours: hours });
}

/** Isi x-form-date dari JS (format Y-m-d / Y-m-d H:i / H:i; array untuk range). Kosong = hapus. */
function setDateValue(selector, value) {
  var el = $(selector)[0];
  if (!el) return;
  if (!el._flatpickr) { $(el).val(value || ''); return; }
  if (value === null || value === undefined || value === '' || (Array.isArray(value) && !value.length)) el._flatpickr.clear();
  else el._flatpickr.setDate(value, true);
}

/*
 * x-form-phone: kode negara (select2) + kolom angka → input hidden ber-name berisi E.164 (+6281234567890).
 *   setPhoneValue('#phone', data.phone);   // modal edit
 *   initPhoneInputs(elemen);               // markup yang ditambahkan lewat JS
 */
function phoneDialCodes($country) {
  return $country.find('option').map(function () { return this.value; }).get()
    .sort(function (a, b) { return b.length - a.length; });
}

// Pecah nomor tersimpan jadi [kode negara, nomor]. Data lama tanpa '+' (mis. 0812...) dianggap nomor lokal negara default.
function splitPhone(value, defaultDial, dialCodes) {
  var raw = String(value || '').trim();
  var digits = raw.replace(/\D/g, '');
  if (!digits) return [defaultDial, ''];

  if (raw.charAt(0) === '+' || digits.charAt(0) !== '0') {
    var dial = dialCodes.filter(function (d) { return digits.indexOf(d) === 0; })[0];
    if (dial && (raw.charAt(0) === '+' || dial === defaultDial)) {
      return [dial, digits.slice(dial.length).replace(/^0+/, '')];
    }
  }
  return [defaultDial, digits.replace(/^0+/, '')];
}

function syncPhone($group) {
  var dial = $group.find('select.app-phone-country').val();
  var number = $group.find('.app-phone-number').val();
  $($group.data('target')).val(number ? '+' + dial + number : '');
}

function setPhoneValue(target, value) {
  var $group = $('.app-phone[data-target="' + target + '"]');
  if (!$group.length) return;
  var $country = $group.find('select.app-phone-country');
  var parts = splitPhone(value, String($country.data('default')), phoneDialCodes($country));
  $country.val(parts[0]).trigger('change.select2');
  $group.find('.app-phone-number').val(parts[1]);
  syncPhone($group);
}

function initPhoneInputs(root) {
  $(root || document).find('.app-phone select.app-phone-country:not(.select2-hidden-accessible)').each(function () {
    var $modal = $(this).closest('.modal');
    $(this).select2({
      width: 'style',
      dropdownAutoWidth: true,
      // Di modal, dropdown harus menempel ke modal: kalau ke body, focus trap Bootstrap membuat kolom cari tak bisa diketik.
      dropdownParent: $modal.length ? $modal : $(document.body),
      templateSelection: function (item) { return item.element ? $(item.element).data('short') : item.text; }
    });
    var $group = $(this).closest('.app-phone');
    setPhoneValue($group.data('target'), $($group.data('target')).val());
  });
}

// Hanya angka, tanpa 0 di depan. Tempelan berformat internasional (+62 812-3456) ikut memindahkan kode negaranya.
$(document).on('input', '.app-phone .app-phone-number', function () {
  var $group = $(this).closest('.app-phone');
  if (this.value.trim().charAt(0) === '+') {
    var $country = $group.find('select.app-phone-country');
    var parts = splitPhone(this.value, String($country.data('default')), phoneDialCodes($country));
    $country.val(parts[0]).trigger('change.select2');
    this.value = parts[1];
  } else {
    this.value = this.value.replace(/\D/g, '').replace(/^0+/, '');
  }
  syncPhone($group);
});

// resetFormById() mengosongkan semua <select> → kembalikan kode negara ke default.
$(document).on('change', '.app-phone select.app-phone-country', function () {
  if (!this.value) $(this).val(String($(this).data('default'))).trigger('change.select2');
  syncPhone($(this).closest('.app-phone'));
});

/*
 * Modal bertumpuk (mis. modal master x-data.* dibuka dari modal form lain): modal & backdrop yang
 * terbuka belakangan dinaikkan z-index-nya; saat ditutup, body tetap terkunci selama masih ada modal terbuka.
 */
$(document).on('show.bs.modal', '.modal', function () {
  var depth = $('.modal.show').not(this).length;
  if (!depth) return;
  $(this).css('z-index', 1055 + depth * 10);
  setTimeout(function () {
    $('.modal-backdrop').last().css('z-index', 1050 + depth * 10);
  }, 0);
});
$(document).on('hidden.bs.modal', '.modal', function () {
  $(this).css('z-index', '');
  if ($('.modal.show').length) $('body').addClass('modal-open');
});

// base-ajax dimuat di akhir <body>, jadi seluruh markup halaman sudah ada.
initSelect2Ajax('select[data-app-select2-ajax]:not(.select2-hidden-accessible)');
initPhoneInputs();
