/*!
 * Admin Template — app.bundle.js
 * Helper aplikasi (kode sendiri, tidak di-minify).
 * Dimuat SETELAH plugins.bundle.js, scripts.bundle.js, dan bundle plugin custom yang dipakai halaman.
 *
 * DAFTAR ISI
 *  1. Core util            — encodeUrlSafeBase64, setCookie, getCookie, escapeDatatableText
 *  2. Select2 helper        — select2Init, select2AjaxInit (signature sama dengan keuangan-new)
 *  3. Input numeric         — [data-input-numeric], inputNumericFormat, setInputNumeric
 *  4. DataTable             — initAjaxDataTable, reloadAjaxDataTable, generateDropdown, generateUserCell,
 *                             generateBadge, dtRowNumber, [data-app-datatable], mock APP_DATA
 *  5. Chart (ApexCharts)    — initApexChart, AppChart.color/formatShort/sparkline, ikut tema light/dark
 *  6. Auto-init plugin form — [data-app-select2], [data-app-flatpickr], [data-app-tagify], [data-app-summernote]
 *  7. Form kecil            — toggle password, OTP, penghitung karakter, validasi Bootstrap, tombol loading
 *  8. Init
 *
 * Inisialisasi ulang konten dinamis (mis. isi modal dari AJAX):
 *   AppForm.init(elementAtauSelector)
 */

/* ==========================================================================
   1. Core util
   ========================================================================== */
function encodeUrlSafeBase64(str) {
  var base64 = btoa(unescape(encodeURIComponent(str)));
  return base64.replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
}

function setCookie(name, value, days) {
  var expires = '';
  if (days) {
    var date = new Date();
    date.setTime(date.getTime() + days * 864e5);
    expires = '; expires=' + date.toUTCString();
  }
  document.cookie = name + '=' + encodeURIComponent(value) + expires + '; path=/; SameSite=Lax';
}

function getCookie(name) {
  var match = document.cookie.match(new RegExp('(?:^|; )' + name.replace(/[.$?*|{}()[\]\\/+^]/g, '\\$&') + '=([^;]*)'));
  return match ? decodeURIComponent(match[1]) : null;
}

// Escape teks untuk disisipkan ke HTML (entity yang sudah ada di-decode dulu agar tidak dobel).
function escapeDatatableText(value) {
  var decoded = $('<textarea>').html(value === null || value === undefined ? '' : String(value)).text();
  return $('<div>').text(decoded).html();
}

/* ==========================================================================
   2. Select2 helper
   ========================================================================== */
if (window.jQuery && jQuery.fn.select2) {
  jQuery.fn.select2.defaults.set('width', '100%');
  jQuery.fn.select2.defaults.set('language', 'id');
}

function select2Init(opts) {
  var element = opts.element;
  var placeholder = opts.placeholder === undefined ? 'Pilih data' : opts.placeholder;
  var multiple = !!opts.multiple;
  var allowClear = opts.allowClear === undefined ? true : opts.allowClear;

  $('select' + element + ':not(.normal)').each(function () {
    $(this).select2({
      dropdownParent: $(this).parent().parent(),
      width: '100%',
      placeholder: placeholder,
      allowClear: allowClear,
      multiple: multiple
    });
  });
}

function select2AjaxInit(opts) {
  var el = opts.element;
  var placeholder = opts.placeholder === undefined ? 'Pilih data' : opts.placeholder;
  var url = opts.url;
  var selectedValue = opts.selectedValue === undefined ? null : opts.selectedValue;
  var multiple = !!opts.multiple;
  var data = opts.data || {};
  var encodePayload = !!opts.encodePayload;
  var maxSelection = opts.maxSelection || 0;

  if ($(el).hasClass('select2-hidden-accessible')) $(el).select2('destroy');
  $(el).empty();

  // Penanda init terakhir agar response lama diabaikan bila elemen di-init ulang.
  var initToken = ($(el).data('select2InitToken') || 0) + 1;
  $(el).data('select2InitToken', initToken);

  var ajaxHeaders = {
    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
    'X-Requested-With': 'XMLHttpRequest'
  };

  $('select' + el + ':not(.normal)').each(function () {
    $(this).select2({
      dropdownParent: $(this).parent().parent(),
      width: '100%',
      placeholder: placeholder,
      allowClear: true,
      multiple: multiple,
      maximumSelectionLength: maxSelection,
      ajax: {
        url: url,
        type: 'GET',
        dataType: 'json',
        delay: 250,
        headers: ajaxHeaders,
        data: function (d) {
          var raw = $.extend({ term: d.term || '', page: d.page || 1 }, data);
          return encodePayload ? { d_payload: encodeUrlSafeBase64(JSON.stringify(raw)) } : raw;
        },
        processResults: function (resp, params) {
          params.page = params.page || 1;
          var page = (resp && resp.data) || {};
          var results = Array.isArray(page.data)
            ? page.data.map(function (item) { return { id: item.id, text: item.text }; })
            : [];
          return { results: results, pagination: { more: page.current_page < page.last_page } };
        },
        cache: true
      }
    });
  });

  if (selectedValue == null) return;

  var selectedIds = (Array.isArray(selectedValue) ? selectedValue : [selectedValue])
    .filter(function (id) { return id !== null && id !== undefined && id !== ''; });
  if (!selectedIds.length) return;

  $.ajax({
    url: url,
    type: 'GET',
    dataType: 'json',
    headers: ajaxHeaders,
    data: { d_payload: encodeUrlSafeBase64(JSON.stringify($.extend({ id: selectedIds }, data))) },
    success: function (resp) {
      if ($(el).data('select2InitToken') !== initToken) return;
      var items = resp && resp.data && resp.data.data;
      if (!items) return;
      items.forEach(function (item) {
        $(el).append(new Option(item.text, item.id, true, true));
      });
      $(el).trigger('change');
    }
  });
}

/* ==========================================================================
   3. Input numeric
   Markup: <input type="text" data-input-numeric data-decimals="0" data-target="id_hidden">
           <input type="hidden" id="id_hidden" name="nominal">
   Yang terlihat diformat (1.500.000), hidden menyimpan angka mentah (1500000).
   ========================================================================== */
function inputNumericPisah(nilai, decimals) {
  var parts = nilai.split(',');
  var berpemisah = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  if (decimals > 0 && parts[1] !== undefined) return berpemisah + ',' + parts[1].slice(0, decimals);
  return berpemisah;
}

function inputNumericMentah(tampilan, decimals) {
  var bersih = tampilan.replace(/\./g, '');
  return decimals > 0 ? bersih.replace(',', '.') : bersih.replace(/,/g, '');
}

function inputNumericFormat(el) {
  var $el = $(el);
  var decimals = parseInt($el.data('decimals') || 0, 10);
  var target = $el.data('target');
  var nilai = $el.val().replace(decimals > 0 ? /[^\d,]/g : /[^\d]/g, '');

  if (decimals > 0) {
    var bagian = nilai.split(',');
    nilai = bagian.length > 1 ? bagian[0] + ',' + bagian.slice(1).join('') : nilai;
  }

  if (nilai === '' || nilai === ',') {
    $el.val('');
    if (target) $('#' + target).val('').trigger('input');
    return;
  }

  $el.val(inputNumericPisah(nilai, decimals));
  if (target) $('#' + target).val(inputNumericMentah($el.val(), decimals)).trigger('input');
}

function setInputNumeric(id, nilai) {
  $('#' + id).val(nilai === null || nilai === undefined ? '' : nilai).trigger('change');
}

$(document).on('input', '[data-input-numeric]', function () {
  var el = this;
  var panjangSebelum = el.value.length;
  var posisi = el.selectionStart;

  inputNumericFormat(el);

  var posisiBaru = Math.max(0, posisi + (el.value.length - panjangSebelum));
  if (el.type === 'text') el.setSelectionRange(posisiBaru, posisiBaru);
});

$(document).on('blur', '[data-input-numeric]', function () {
  var $el = $(this);
  if (!$el.val().endsWith(',')) return;
  var decimals = parseInt($el.data('decimals') || 0, 10);
  $el.val($el.val().slice(0, -1));
  var target = $el.data('target');
  if (target) $('#' + target).val(inputNumericMentah($el.val(), decimals)).trigger('input');
});

// Mengisi dari kode: $('#id').val(1500000).trigger('change') atau setInputNumeric('id', 1500000).
$(document).on('change', '[data-input-numeric]', function () {
  var $el = $(this);
  var decimals = parseInt($el.data('decimals') || 0, 10);
  var target = $el.data('target');
  var teks = String($el.val() || '');

  if (teks === '') {
    if (target) $('#' + target).val('').trigger('input');
    return;
  }

  var terformat = /^\d{1,3}(\.\d{3})+(,\d+)?$/.test(teks) || teks.indexOf(',') !== -1;
  var mentah = terformat ? inputNumericMentah(teks, decimals) : teks;
  var angka = Number(mentah);
  if (isNaN(angka)) return;

  $el.val(angka.toLocaleString('id-ID', { minimumFractionDigits: decimals, maximumFractionDigits: decimals }));
  if (target) $('#' + target).val(mentah).trigger('input');
});

/* ==========================================================================
   4. DataTable (butuh plugins/custom/datatables)

   Server-side (pola CRUD):
     var table = initAjaxDataTable('#tabel_user', {
       ajax: { url: '/user/datatable', data: function (d) { d.status = $('#filter_status').val(); } },
       searchInput: '#tabel_user_search',      // input cari eksternal (debounce 500 ms)
       columnToggle: true,                     // dropdown tampil/sembunyi kolom (disimpan di cookie)
       columnToggleTarget: '#tabel_user_kolom',// tombol atau container; kosong = sebelum tabel
       encodePayload: true,                    // kirim sebagai { d_payload: base64 } seperti keuangan-new
       columns: [
         { data: 'DT_RowIndex', orderable: false, searchable: false },
         { data: 'nama', render: function (v, t, row) { return generateUserCell(row.nama, row.email); } },
         { data: 'aksi', orderable: false, searchable: false, className: 'text-end' }
       ]
     });
     reloadAjaxDataTable('#tabel_user');       // muat ulang, posisi halaman tetap

   Response server mengikuti format Yajra: { draw, recordsTotal, recordsFiltered, data: [...] }.

   Mock (tanpa backend): bila window.APP_DATA[url] berisi array dan window.APP_MOCK !== false,
   pencarian/urut/paging/filter dikerjakan di browser. Field tambahan dari ajax.data
   (mis. d.status) dipakai sebagai filter sama-dengan.

   Client-side (tabel HTML biasa):
     <input id="cari_proyek" type="search">
     <table data-app-datatable data-search="#cari_proyek" data-column-toggle="#kolom_proyek"
            data-page-length="10" data-order='[[1,"asc"]]'>
   ========================================================================== */
var APP_DT_LANGUAGE = {
  emptyTable: '<div class="app-dt-empty"><i class="ph-duotone ph-tray"></i><span>Belum ada data</span></div>',
  zeroRecords: '<div class="app-dt-empty"><i class="ph-duotone ph-magnifying-glass"></i><span>Data tidak ditemukan</span></div>',
  info: 'Menampilkan _START_–_END_ dari _TOTAL_ data',
  infoEmpty: 'Menampilkan 0 data',
  infoFiltered: '(disaring dari _MAX_)',
  lengthMenu: 'Tampilkan _MENU_',
  loadingRecords: 'Memuat...',
  processing: '<span class="spinner-border spinner-border-sm text-primary" aria-hidden="true"></span>Memuat data...',
  search: 'Cari:',
  searchPlaceholder: 'Cari...',
  paginate: {
    first: '<i class="ph ph-caret-double-left"></i>',
    previous: '<i class="ph ph-caret-left"></i>',
    next: '<i class="ph ph-caret-right"></i>',
    last: '<i class="ph ph-caret-double-right"></i>'
  },
  aria: {
    sortAscending: ': urutkan naik',
    sortDescending: ': urutkan turun',
    orderable: 'Klik untuk mengurutkan',
    orderableReverse: 'Klik untuk membalik urutan',
    orderableRemove: 'Klik untuk menghapus urutan',
    paginate: { first: 'Halaman pertama', previous: 'Sebelumnya', next: 'Berikutnya', last: 'Halaman terakhir' }
  }
};

if (window.jQuery && jQuery.fn.dataTable) {
  jQuery.extend(true, jQuery.fn.dataTable.defaults, {
    language: APP_DT_LANGUAGE,
    // Kotak cari bawaan disembunyikan: pakai input cari eksternal di toolbar card.
    layout: {
      topStart: null,
      topEnd: null,
      bottomStart: ['pageLength', 'info'],
      bottomEnd: 'paging'
    },
    lengthMenu: [10, 20, 50, 100],
    pageLength: 10,
    autoWidth: false
  });
}

// Render nomor urut untuk tabel client-side: { data: null, render: dtRowNumber, orderable: false }
function dtRowNumber(data, type, row, meta) {
  return meta.row + meta.settings._iDisplayStart + 1;
}

var AppDataTable = (function ($) {
  'use strict';

  var STANDARD_KEYS = ['draw', 'columns', 'order', 'start', 'length', 'search'];
  var SKIP_TOGGLE = ['', 'no', 'no.', '#', 'aksi'];

  function getPath(obj, path) {
    if (typeof path !== 'string') return undefined;
    return path.split('.').reduce(function (o, k) { return o == null ? undefined : o[k]; }, obj);
  }

  /* --- Mock server-side dari window.APP_DATA ---------------------------- */
  function mockResponse(rows, d) {
    var result = rows.slice();

    Object.keys(d).forEach(function (key) {
      if (STANDARD_KEYS.indexOf(key) !== -1) return;
      var val = d[key];
      if (val === '' || val === null || val === undefined) return;
      if (!rows.length || !(key in rows[0])) return;
      result = result.filter(function (r) { return String(r[key]) === String(val); });
    });

    var term = d.search && d.search.value ? String(d.search.value).toLowerCase() : '';
    if (term) {
      var keys = (d.columns || [])
        .filter(function (c) { return c.searchable !== false && c.searchable !== 'false' && typeof c.data === 'string'; })
        .map(function (c) { return c.data; });
      result = result.filter(function (r) {
        return keys.some(function (k) {
          var v = getPath(r, k);
          return v != null && String(v).toLowerCase().indexOf(term) !== -1;
        });
      });
    }

    (d.order || []).slice(0, 1).forEach(function (o) {
      var col = d.columns && d.columns[o.column];
      if (!col || typeof col.data !== 'string') return;
      var dir = o.dir === 'desc' ? -1 : 1;
      result.sort(function (a, b) {
        var x = getPath(a, col.data), y = getPath(b, col.data);
        if (typeof x === 'number' && typeof y === 'number') return (x - y) * dir;
        return String(x == null ? '' : x).localeCompare(String(y == null ? '' : y), 'id', { numeric: true }) * dir;
      });
    });

    var start = d.start || 0;
    var page = d.length === -1 ? result.slice(start) : result.slice(start, start + d.length);
    return {
      draw: d.draw,
      recordsTotal: rows.length,
      recordsFiltered: result.length,
      data: page.map(function (r, i) { return $.extend({}, r, { DT_RowIndex: start + i + 1 }); })
    };
  }

  function mockRows(url) {
    if (window.APP_MOCK === false || !url || !window.APP_DATA) return null;
    var rows = window.APP_DATA[url];
    return Array.isArray(rows) ? rows : null;
  }

  /* --- Input cari eksternal --------------------------------------------- */
  function bindSearch(api, input, delay) {
    var $input = $(input);
    if (!$input.length) return;
    var timer = null;
    $input.on('input', function () {
      var value = this.value;
      clearTimeout(timer);
      timer = setTimeout(function () { api.search(value).draw(); }, delay);
    });
  }

  /* --- Tampil/sembunyi kolom -------------------------------------------- */
  function buildColumnToggle(api, tableEl, target) {
    var tableId = tableEl.id || ('dt_' + Math.random().toString(36).slice(2, 8));
    var cookieName = 'dt_col_vis_' + tableId;
    var saved = {};
    try { saved = JSON.parse(getCookie(cookieName) || '{}') || {}; } catch (e) { saved = {}; }

    var items = '';
    api.columns().every(function (index) {
      var $header = $(this.header());
      var title = $header.text().trim();
      if (SKIP_TOGGLE.indexOf(title.toLowerCase()) !== -1 || $header.hasClass('dt-no-toggle')) return;
      if (saved[index] !== undefined) this.visible(saved[index], false);
      var id = 'dt_col_' + tableId + '_' + index;
      items +=
        '<label class="app-dt-colvis-item" for="' + id + '">' +
          '<input class="form-check-input" type="checkbox" id="' + id + '" data-column="' + index + '"' +
          (this.visible() ? ' checked' : '') + '>' +
          '<span>' + escapeDatatableText(title) + '</span>' +
        '</label>';
    });
    api.columns.adjust();
    if (api.responsive) api.responsive.recalc();

    var $menu = $(
      '<div class="dropdown-menu dropdown-menu-end app-dt-colvis">' +
        '<div class="app-dt-colvis-title">Tampilkan kolom</div>' + items +
      '</div>'
    );
    var buttonHtml =
      '<button type="button" class="btn btn-light btn-sm">' +
        '<i class="ph ph-columns"></i>Kolom' +
      '</button>';

    var $target = target && target !== true ? $(target) : $();
    var $button;
    if ($target.is('button, a')) {
      $button = $target;
      $button.after($menu);
    } else if ($target.length) {
      $target.html(buttonHtml).append($menu);
      $button = $target.children('button').first();
    } else {
      var $wrap = $('<div class="d-flex justify-content-end mb-2"></div>').html(buttonHtml).append($menu);
      $(tableEl).closest('.dt-container').before($wrap);
      $button = $wrap.children('button').first();
    }
    $button.attr({ 'data-bs-toggle': 'dropdown', 'data-bs-auto-close': 'outside', 'aria-expanded': 'false' });
    if (!$button.parent().is('.dropdown, .btn-group')) $button.add($menu).wrapAll('<div class="dropdown d-inline-block"></div>');

    $menu.on('change', 'input[data-column]', function () {
      api.column($(this).data('column')).visible(this.checked);
      api.columns.adjust();
      if (api.responsive) api.responsive.recalc();
      var state = {};
      api.columns().every(function (idx) { state[idx] = this.visible(); });
      setCookie(cookieName, JSON.stringify(state), 365);
    });
  }

  return {
    mockResponse: mockResponse,
    mockRows: mockRows,
    bindSearch: bindSearch,
    buildColumnToggle: buildColumnToggle
  };
})(jQuery);

function initAjaxDataTable(selector, options) {
  options = options || {};
  var customDataFn = options.ajax && options.ajax.data;
  var ajaxUrl = options.ajax && options.ajax.url;
  var searchInput = options.searchInput;
  var enableColumnToggle = !!options.columnToggle;
  var columnToggleTarget = options.columnToggleTarget || null;
  var encodePayload = options.encodePayload === undefined ? true : !!options.encodePayload;
  var userInitComplete = options.initComplete;

  var restOptions = $.extend({}, options);
  ['ajax', 'searchInput', 'columnToggle', 'columnToggleTarget', 'encodePayload', 'initComplete']
    .forEach(function (k) { delete restOptions[k]; });

  var mock = AppDataTable.mockRows(ajaxUrl);
  var ajax = mock
    ? function (d, callback) {
        if (typeof customDataFn === 'function') customDataFn(d);
        var rows = AppDataTable.mockRows(ajaxUrl) || [];
        setTimeout(function () { callback(AppDataTable.mockResponse(rows, d)); }, 300);
      }
    : $.extend(true, {
        url: ajaxUrl,
        type: 'POST',
        dataType: 'json',
        headers: {
          'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
          'X-Requested-With': 'XMLHttpRequest'
        }
      }, options.ajax, {
        data: function (d) {
          if (typeof customDataFn === 'function') customDataFn(d);
          return encodePayload ? { d_payload: encodeUrlSafeBase64(JSON.stringify(d)) } : d;
        }
      });

  var defaultOptions = {
    responsive: true,
    processing: true,
    serverSide: true,
    order: [],
    columnDefs: [{ responsivePriority: 1, targets: [0, -1] }],
    ajax: ajax,
    initComplete: function (settings, json) {
      var api = this.api();
      if (searchInput) AppDataTable.bindSearch(api, searchInput, 500);
      if (enableColumnToggle) AppDataTable.buildColumnToggle(api, api.table().node(), columnToggleTarget);
      if (typeof userInitComplete === 'function') userInitComplete.call(this, settings, json);
    }
  };

  return $(selector).DataTable($.extend(true, {}, defaultOptions, restOptions));
}

function reloadAjaxDataTable(selector, resetPaging) {
  $(selector).DataTable().ajax.reload(null, !!resetPaging);
}

// Dropdown aksi baris. innerHtml berisi <a class="dropdown-item">...</a>
// Menu memakai posisi fixed agar tidak terpotong wrapper tabel.
function generateDropdown(innerHtml) {
  if (!innerHtml || !String(innerHtml).trim()) return '';
  return '' +
    '<div class="dropdown">' +
      '<button type="button" class="btn btn-icon btn-sm btn-light" data-bs-toggle="dropdown" ' +
        'data-bs-popper-config=\'{"strategy":"fixed"}\' aria-expanded="false" aria-label="Aksi">' +
        '<i class="ph ph-dots-three-vertical"></i>' +
      '</button>' +
      '<div class="dropdown-menu dropdown-menu-end">' + innerHtml + '</div>' +
    '</div>';
}

// Cell user: avatar inisial (atau foto), nama, keterangan.
// opts: { avatar: 'url-foto', color: 'primary|success|info|warning|danger|gray', href: '#', meta: 'baris ketiga' }
function generateUserCell(nama, keterangan, opts) {
  opts = opts || {};
  var namaText = $('<textarea>').html(nama === null || nama === undefined ? '' : String(nama)).text().trim();
  var inisial = (namaText || '?').split(/\s+/).slice(0, 2).map(function (w) { return w.charAt(0); }).join('').toUpperCase();
  var color = opts.color ? ' app-soft-' + opts.color : '';
  var avatar = opts.avatar
    ? '<span class="app-avatar app-avatar-sm"><img src="' + escapeDatatableText(opts.avatar) + '" alt=""></span>'
    : '<span class="app-avatar app-avatar-sm' + color + '">' + escapeDatatableText(inisial) + '</span>';
  var name = opts.href
    ? '<a href="' + escapeDatatableText(opts.href) + '" class="app-cell-user-name">' + escapeDatatableText(namaText || '-') + '</a>'
    : '<span class="app-cell-user-name">' + escapeDatatableText(namaText || '-') + '</span>';
  return '' +
    '<div class="app-cell-user">' + avatar +
      '<div class="min-w-0">' + name +
        (keterangan ? '<small>' + escapeDatatableText(keterangan) + '</small>' : '') +
        (opts.meta ? '<small>' + escapeDatatableText(opts.meta) + '</small>' : '') +
      '</div>' +
    '</div>';
}

// Badge soft: generateBadge('Aktif', 'success', true) → badge dengan titik
function generateBadge(text, variant, dot) {
  return '<span class="badge' + (dot ? ' badge-dot' : '') + ' app-soft-' + (variant || 'primary') + '">' +
    escapeDatatableText(text) + '</span>';
}

/* --- Auto-init tabel client-side: <table data-app-datatable> ------------- */
function initDataTableAuto(scope) {
  if (!$.fn.DataTable) return;
  var $scope = $(scope || document);
  $scope.find('table[data-app-datatable]').addBack('table[data-app-datatable]').each(function () {
    if ($.fn.dataTable.isDataTable(this)) return;
    var $table = $(this);
    var data = this.dataset;
    var options = {
      responsive: data.responsive !== 'false',
      columnDefs: [
        { targets: 'dt-no-sort', orderable: false },
        { targets: 'dt-no-search', searchable: false }
      ]
    };
    if (data.paging === 'false') {
      options.paging = false;
      options.layout = { bottomStart: 'info', bottomEnd: null };
    }
    var api = $table.DataTable(options);
    if (data.search) AppDataTable.bindSearch(api, data.search, 150);
    if (data.columnToggle) {
      AppDataTable.buildColumnToggle(api, this, data.columnToggle === 'true' ? null : data.columnToggle);
    }
  });
}

/* ==========================================================================
   5. Chart (butuh plugins/custom/apexcharts)

   var chart = initApexChart('#chart_penjualan', {
     chart: { type: 'area', height: 300 },
     colors: ['primary', 'success'],          // token tema atau warna CSS biasa
     series: [{ name: 'Penjualan', data: [...] }],
     xaxis: { categories: [...] }
   });
   chart.updateSeries([...]);                 // instance ApexCharts biasa

   - Font, warna teks, grid, tooltip, dan legend mengikuti token template.
   - Token warna: primary, success, info, warning, danger, gray, muted, border,
     atau nama CSS variable ('--bs-primary'). Di-resolve ulang saat tema berganti.
   - Ganti tema (event app:theme-change) → semua chart diperbarui otomatis.
   - Sparkline untuk kartu statistik: AppChart.sparkline('#el', [data], 'success')
   ========================================================================== */
var AppChart = (function ($) {
  'use strict';

  var TOKENS = {
    primary: '--bs-primary',
    success: '--bs-success',
    info: '--bs-info',
    warning: '--bs-warning',
    danger: '--bs-danger',
    gray: '--app-text-muted',
    muted: '--app-text-muted',
    border: '--app-border',
    text: '--app-text',
    heading: '--app-heading',
    surface: '--app-surface'
  };
  var PALETTE = ['primary', 'success', 'warning', 'info', 'danger', 'gray'];
  var LOCALE_ID = {
    name: 'id',
    options: {
      months: ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'],
      shortMonths: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
      days: ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'],
      shortDays: ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'],
      toolbar: {
        exportToSVG: 'Unduh SVG', exportToPNG: 'Unduh PNG', exportToCSV: 'Unduh CSV', menu: 'Menu',
        selection: 'Pilihan', selectionZoom: 'Perbesar pilihan', zoomIn: 'Perbesar', zoomOut: 'Perkecil',
        pan: 'Geser', reset: 'Atur ulang zoom'
      }
    }
  };

  var instances = [];

  function cssVar(name) {
    return getComputedStyle(document.documentElement).getPropertyValue(name).trim();
  }

  // 'primary' → '#1B84FF', '--app-border' → nilai variabel, warna lain dikembalikan apa adanya.
  function color(token) {
    if (typeof token !== 'string') return token;
    if (TOKENS[token]) return cssVar(TOKENS[token]) || token;
    if (token.indexOf('--') === 0) return cssVar(token) || token;
    return token;
  }

  function resolveColors(list) {
    return (list || PALETTE).map(color);
  }

  function isDark() {
    return document.documentElement.getAttribute('data-bs-theme') === 'dark';
  }

  // 1500 → "1,5 rb", 2300000 → "2,3 jt", 4100000000 → "4,1 M"
  function formatShort(value, digits) {
    var n = Number(value) || 0;
    var abs = Math.abs(n);
    var units = [[1e12, ' T'], [1e9, ' M'], [1e6, ' jt'], [1e3, ' rb']];
    for (var i = 0; i < units.length; i++) {
      if (abs >= units[i][0]) {
        return (n / units[i][0]).toLocaleString('id-ID', { maximumFractionDigits: digits === undefined ? 1 : digits }) + units[i][1];
      }
    }
    return n.toLocaleString('id-ID');
  }

  // Opsi dasar yang bergantung pada tema (dihitung ulang setiap ganti tema).
  function themeOptions(type) {
    var muted = cssVar('--app-text-muted');
    var border = cssVar('--app-border');
    var surface = cssVar('--app-surface');
    var heading = cssVar('--app-heading');
    var circular = ['donut', 'pie', 'polarArea', 'radialBar'].indexOf(type) !== -1;

    var opts = {
      chart: {
        fontFamily: cssVar('--app-font-sans') || 'inherit',
        foreColor: muted,
        background: 'transparent',
        defaultLocale: 'id',
        locales: [LOCALE_ID],
        toolbar: { show: false },
        zoom: { enabled: false },
        parentHeightOffset: 0
      },
      theme: { mode: isDark() ? 'dark' : 'light' },
      grid: {
        borderColor: border,
        strokeDashArray: 4,
        padding: { top: -8, right: 8, left: 8 },
        xaxis: { lines: { show: false } }
      },
      dataLabels: { enabled: false },
      legend: {
        fontSize: '13px',
        fontWeight: 500,
        labels: { colors: muted },
        markers: { size: 6, strokeWidth: 0, offsetX: -3 },
        itemMargin: { horizontal: 10, vertical: 4 }
      },
      tooltip: { theme: isDark() ? 'dark' : 'light', style: { fontSize: '12px' } },
      xaxis: {
        axisBorder: { show: false },
        axisTicks: { show: false },
        crosshairs: { stroke: { color: border, dashArray: 4 } },
        labels: { style: { colors: muted, fontSize: '12px' } }
      },
      yaxis: { labels: { style: { colors: muted, fontSize: '12px' } } },
      states: { hover: { filter: { type: 'darken', value: 0.92 } } },
      plotOptions: {
        bar: { borderRadius: 4, borderRadiusApplication: 'end', columnWidth: '50%' },
        radialBar: {
          track: { background: cssVar('--app-hover-bg'), strokeWidth: '100%' },
          dataLabels: {
            name: { color: muted, fontSize: '13px', fontWeight: 500 },
            value: { color: heading, fontSize: '22px', fontWeight: 700 },
            total: { color: muted }
          }
        },
        pie: {
          donut: {
            size: '72%',
            labels: {
              name: { color: muted, fontSize: '13px' },
              value: { color: heading, fontSize: '22px', fontWeight: 700 },
              total: { color: muted, fontSize: '13px', fontWeight: 500 }
            }
          }
        }
      }
    };
    // Potongan donut/pie dipisah garis warna permukaan card.
    if (circular && type !== 'radialBar') opts.stroke = { width: 2, colors: [surface] };
    return opts;
  }

  // Gabungkan: tema ← opsi pengguna; token warna diubah ke nilai CSS.
  function build(userOptions) {
    var type = (userOptions.chart && userOptions.chart.type) || 'line';
    var merged = $.extend(true, {}, themeOptions(type), userOptions);
    merged.colors = resolveColors(userOptions.colors);
    if (userOptions.fill && userOptions.fill.gradient && userOptions.fill.gradient.gradientToColors) {
      merged.fill.gradient.gradientToColors = resolveColors(userOptions.fill.gradient.gradientToColors);
    }
    if (userOptions.stroke && userOptions.stroke.colors) merged.stroke.colors = resolveColors(userOptions.stroke.colors);
    if (userOptions.markers && userOptions.markers.colors) merged.markers.colors = resolveColors(userOptions.markers.colors);
    return merged;
  }

  function init(selector, userOptions) {
    if (!window.ApexCharts) return null;
    var el = typeof selector === 'string' ? document.querySelector(selector) : (selector && selector.jquery ? selector[0] : selector);
    if (!el) return null;
    if (el._appChart) el._appChart.destroy();

    userOptions = userOptions || {};
    var chart = new window.ApexCharts(el, build(userOptions));
    chart.render();
    el._appChart = chart;
    instances.push({ el: el, chart: chart, options: userOptions });
    return chart;
  }

  function refreshAll() {
    instances = instances.filter(function (it) { return document.body.contains(it.el) && it.el._appChart === it.chart; });
    instances.forEach(function (it) {
      var latest = $.extend(true, {}, it.options, { series: it.chart.w.config.series });
      it.chart.updateOptions(build(latest), false, false);
    });
  }

  // Sparkline kecil untuk kartu statistik.
  function sparkline(selector, data, colorToken, opts) {
    return init(selector, $.extend(true, {
      chart: { type: 'area', height: 48, sparkline: { enabled: true } },
      colors: [colorToken || 'primary'],
      series: [{ name: (opts && opts.name) || 'Nilai', data: data }],
      stroke: { width: 2, curve: 'smooth' },
      fill: { type: 'gradient', gradient: { opacityFrom: 0.35, opacityTo: 0, stops: [0, 100] } },
      tooltip: { x: { show: false }, marker: { show: false }, fixed: { enabled: false } }
    }, opts || {}));
  }

  // Ganti tema → warna chart diperbarui (setelah atribut data-bs-theme terpasang).
  document.addEventListener('app:theme-change', function () {
    setTimeout(refreshAll, 0);
  });

  return {
    init: init,
    sparkline: sparkline,
    color: color,
    colors: resolveColors,
    formatShort: formatShort,
    refresh: refreshAll,
    get: function (selector) {
      var el = typeof selector === 'string' ? document.querySelector(selector) : selector;
      return el ? el._appChart || null : null;
    }
  };
})(jQuery);

function initApexChart(selector, options) {
  return AppChart.init(selector, options);
}

/* ==========================================================================
   6. Auto-init plugin form
   ========================================================================== */
var AppForm = (function ($) {
  'use strict';

  function find(scope, selector) {
    var $scope = $(scope || document);
    return $scope.find(selector).addBack(selector);
  }

  /* --- Select2 ---------------------------------------------------------
     <select data-app-select2 data-placeholder="Pilih..." data-allow-clear="true">
     data-app-select2="icon"   → option boleh punya data-icon="ph ph-..."
     data-app-select2="avatar" → option boleh punya data-avatar="AB" / data-color="success"
     data-hide-search="true"   → sembunyikan kolom cari
     Di dalam .modal, dropdown otomatis menempel ke modal.
  ---------------------------------------------------------------------- */
  function select2Template(mode) {
    return function (item) {
      if (!item.id || !item.element) return item.text;
      var $opt = $(item.element);
      var text = $('<span>').text(item.text).html();

      if (mode === 'icon' && $opt.data('icon')) {
        return $('<span class="app-select2-option"><i class="' + $opt.data('icon') + '"></i>' + text + '</span>');
      }
      if (mode === 'avatar') {
        var initial = $opt.data('avatar') || item.text.charAt(0);
        var color = $opt.data('color') || 'primary';
        return $('<span class="app-select2-option"><span class="app-avatar app-avatar-xs app-soft-' + color + '">' +
          $('<span>').text(initial).html() + '</span>' + text + '</span>');
      }
      return item.text;
    };
  }

  function initSelect2(scope) {
    if (!$.fn.select2) return;
    find(scope, 'select[data-app-select2]').each(function () {
      var $el = $(this);
      if ($el.hasClass('select2-hidden-accessible')) return;
      var mode = $el.attr('data-app-select2');
      var $modal = $el.closest('.modal');
      var options = {
        width: '100%',
        dropdownParent: $modal.length ? $modal : $(document.body)
      };
      if ($el.data('hide-search')) options.minimumResultsForSearch = Infinity;
      if (mode === 'icon' || mode === 'avatar') {
        options.templateResult = select2Template(mode);
        options.templateSelection = select2Template(mode);
      }
      $el.select2(options);
    });
  }

  /* --- Flatpickr -------------------------------------------------------
     <input data-app-flatpickr="date|datetime|time|range|multiple|month">
     data-inline="true" → kalender tampil langsung
     data-min-date / data-max-date → batas tanggal (format Y-m-d atau "today")
  ---------------------------------------------------------------------- */
  var flatpickrPresets = {
    date: { dateFormat: 'Y-m-d', altInput: true, altFormat: 'j F Y' },
    datetime: { enableTime: true, time_24hr: true, dateFormat: 'Y-m-d H:i', altInput: true, altFormat: 'j F Y, H:i' },
    time: { enableTime: true, noCalendar: true, time_24hr: true, dateFormat: 'H:i' },
    range: { mode: 'range', dateFormat: 'Y-m-d', altInput: true, altFormat: 'j M Y' },
    multiple: { mode: 'multiple', dateFormat: 'Y-m-d', altInput: true, altFormat: 'j M Y', conjunction: ', ' },
    month: { dateFormat: 'Y-m', altInput: true, altFormat: 'F Y' }
  };

  function initFlatpickr(scope) {
    if (!window.flatpickr) return;
    find(scope, '[data-app-flatpickr]').each(function () {
      if (this._flatpickr) return;
      var preset = flatpickrPresets[this.getAttribute('data-app-flatpickr')] || flatpickrPresets.date;
      var options = $.extend({ locale: 'id', disableMobile: true }, preset);
      var data = this.dataset;
      if (data.inline === 'true') options.inline = true;
      if (data.minDate) options.minDate = data.minDate;
      if (data.maxDate) options.maxDate = data.maxDate;
      var $modal = $(this).closest('.modal');
      if ($modal.length) options.appendTo = $modal[0];

      // Input wajib: altInput yang readonly tidak ikut divalidasi browser,
      // jadi izinkan ketik manual dan pindahkan atribut required ke input tampilan.
      var required = this.required;
      if (required) options.allowInput = true;

      var fp = window.flatpickr(this, options);
      if (required && fp.altInput) fp.altInput.required = true;
    });
  }

  /* --- Tagify (butuh plugins/custom/tagify) -----------------------------
     <input data-app-tagify value="a, b">
     data-whitelist="Satu,Dua,Tiga" → saran dropdown
     data-enforce="true"            → hanya boleh dari whitelist
     data-max-tags="5"              → batas jumlah tag
  ---------------------------------------------------------------------- */
  function initTagify(scope) {
    if (!window.Tagify) return;
    find(scope, 'input[data-app-tagify], textarea[data-app-tagify]').each(function () {
      if (this.__tagify) return;
      var data = this.dataset;
      var whitelist = data.whitelist ? data.whitelist.split(',').map(function (s) { return s.trim(); }) : [];
      var options = {
        whitelist: whitelist,
        enforceWhitelist: data.enforce === 'true',
        maxTags: data.maxTags ? parseInt(data.maxTags, 10) : Infinity,
        dropdown: { enabled: whitelist.length ? 0 : false, maxItems: 20, closeOnSelect: false, highlightFirst: true }
      };
      new window.Tagify(this, options);
    });
  }

  /* --- Summernote (butuh plugins/custom/summernote) ---------------------
     <textarea name="isi" data-app-summernote>...</textarea>
     data-app-summernote="basic|full|air" → preset toolbar (kosong = basic)
     data-height="200"                    → tinggi area tulis (px)
     placeholder="..."                    → placeholder editor
     required                             → divalidasi oleh form[data-app-validate]
     disabled                             → editor tidak bisa diubah
     Isi HTML selalu disinkron ke <textarea>, jadi ikut terkirim saat submit.
     Gambar dari toolbar disisipkan sebagai base64; untuk upload ke server
     pakai callbacks.onImageUpload saat init manual.
     PENTING: sanitasi HTML di server sebelum disimpan/ditampilkan.
  ---------------------------------------------------------------------- */
  var summernoteToolbars = {
    basic: [
      ['font', ['bold', 'italic', 'underline', 'clear']],
      ['para', ['ul', 'ol']],
      ['insert', ['link']]
    ],
    full: [
      ['style', ['style']],
      ['font', ['bold', 'italic', 'underline', 'strikethrough', 'clear']],
      ['color', ['color']],
      ['para', ['ul', 'ol', 'paragraph']],
      ['table', ['table']],
      ['insert', ['link', 'picture', 'hr']],
      ['view', ['fullscreen', 'codeview', 'undo', 'redo']]
    ],
    air: [
      ['font', ['bold', 'italic', 'underline', 'clear']],
      ['color', ['color']],
      ['para', ['ul', 'ol']],
      ['insert', ['link']]
    ]
  };

  function initSummernote(scope) {
    if (!$.fn.summernote) return;
    find(scope, 'textarea[data-app-summernote]').each(function () {
      var $el = $(this);
      if ($el.next('.note-editor').length) return;
      var mode = $el.attr('data-app-summernote') || 'basic';
      var data = this.dataset;

      // Textarea asli disembunyikan, jadi validasi browser dipindah ke helper validasi form.
      if (this.required) {
        this.required = false;
        $el.attr('data-app-required', '');
      }

      $el.summernote({
        lang: 'id-ID',
        height: data.height ? parseInt(data.height, 10) : (mode === 'full' ? 240 : 160),
        placeholder: $el.attr('placeholder') || '',
        airMode: mode === 'air',
        toolbar: summernoteToolbars[mode] || summernoteToolbars.basic,
        popover: mode === 'air' ? { air: summernoteToolbars.air } : undefined,
        dialogsInBody: true,
        disableDragAndDrop: mode !== 'full',
        callbacks: {
          onChange: function (contents) {
            $el.val($el.summernote('isEmpty') ? '' : contents);
            $el.closest('form.was-validated').length && validateSummernote($el);
          }
        }
      });

      if (this.disabled) $el.summernote('disable');
    });
  }

  // Validasi editor wajib; return true bila valid.
  function validateSummernote($el) {
    var valid = !$el.summernote('isEmpty');
    $el.next('.note-editor').toggleClass('is-invalid', !valid).toggleClass('is-valid', valid);
    $el.toggleClass('is-invalid', !valid);
    return valid;
  }

  return {
    initSelect2: initSelect2,
    initFlatpickr: initFlatpickr,
    initTagify: initTagify,
    initSummernote: initSummernote,
    validateSummernote: validateSummernote,
    init: function (scope) {
      initSelect2(scope);
      initFlatpickr(scope);
      initTagify(scope);
      initSummernote(scope);
    }
  };
})(jQuery);

/* ==========================================================================
   7. Form kecil
   ========================================================================== */
(function ($) {
  'use strict';

  // Toggle password: <button data-app-password-toggle="#id_input">
  $(document).on('click', '[data-app-password-toggle]', function () {
    var $input = $($(this).attr('data-app-password-toggle'));
    var show = $input.attr('type') === 'password';
    $input.attr('type', show ? 'text' : 'password');
    $(this).find('i').attr('class', show ? 'ph ph-eye-slash' : 'ph ph-eye');
    $(this).attr('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
  });

  // OTP: <div data-app-otp> berisi beberapa <input maxlength="1">
  $(document).on('input', '[data-app-otp] input', function () {
    this.value = this.value.replace(/\D/g, '').slice(0, 1);
    if (this.value) $(this).next('input').trigger('focus');
  });
  $(document).on('keydown', '[data-app-otp] input', function (e) {
    if (e.key === 'Backspace' && !this.value) $(this).prev('input').trigger('focus');
  });
  $(document).on('paste', '[data-app-otp] input', function (e) {
    var text = (e.originalEvent.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '');
    if (!text) return;
    e.preventDefault();
    var $inputs = $(this).closest('[data-app-otp]').find('input');
    $inputs.each(function (i) { this.value = text.charAt(i) || ''; });
    $inputs.eq(Math.min(text.length, $inputs.length) - 1).trigger('focus');
  });

  // Penghitung karakter: <textarea maxlength="200" data-app-maxlength="#id_counter">
  function updateCounter(el) {
    var $counter = $($(el).attr('data-app-maxlength'));
    $counter.text(el.value.length + ' / ' + el.getAttribute('maxlength'));
  }
  $(document).on('input', '[data-app-maxlength]', function () { updateCounter(this); });

  // Validasi Bootstrap: <form data-app-validate novalidate>
  // Editor Summernote wajib (textarea[data-app-required]) ikut dicek.
  $(document).on('submit', 'form[data-app-validate]', function (e) {
    var editorValid = true;
    var $firstEditor = null;
    $(this).find('textarea[data-app-summernote][data-app-required]').each(function () {
      var $el = $(this);
      if (!$el.next('.note-editor').length) return;
      if (!AppForm.validateSummernote($el)) {
        editorValid = false;
        $firstEditor = $firstEditor || $el;
      }
    });

    var nativeValid = this.checkValidity();
    if (!nativeValid || !editorValid) {
      e.preventDefault();
      e.stopImmediatePropagation();
      if (!nativeValid) $(this).find(':invalid').first().trigger('focus');
      else $firstEditor.summernote('focus');
    }
    $(this).addClass('was-validated');
  });

  // Tombol loading: AppButton.loading('#btn', true|false)
  window.AppButton = {
    loading: function (btn, state) {
      var $btn = $(btn);
      if (state) {
        $btn.data('app-original-html', $btn.html());
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm" aria-hidden="true"></span>' +
          ($btn.data('loading-text') || 'Memproses...'));
      } else {
        $btn.prop('disabled', false).html($btn.data('app-original-html') || $btn.html());
      }
    }
  };

  /* ==========================================================================
     8. Init
     ========================================================================== */
  $(function () {
    AppForm.init(document);
    initDataTableAuto(document);
    $('[data-app-maxlength]').each(function () { updateCounter(this); });
  });
})(jQuery);
