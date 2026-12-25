/*!
 * UPZ Kepenuhan Tengah — map.js
 * Peta Leaflet + OpenStreetMap. Dimuat lewat @push('js_plugin') SETELAH leaflet.js, hanya di halaman yang memakai peta.
 *
 *  createAppMap(el)               — peta dasar; titik tengah dari data-lat / data-lng / data-zoom elemen
 *  setMapPickerValue(el, lat, lng) — isi x-form-map dari JS (mis. modal edit)
 *  initMosqueMap(el, points)      — peta sebaran masjid
 */
function createAppMap(el) {
  var map = L.map(el, { scrollWheelZoom: false }).setView([Number(el.dataset.lat), Number(el.dataset.lng)], Number(el.dataset.zoom));
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>'
  }).addTo(map);
  // Zoom dengan scroll hanya setelah peta diklik, agar scroll halaman/modal tidak tersangkut di peta.
  map.on('click focus', function () { map.scrollWheelZoom.enable(); });
  map.on('mouseout', function () { map.scrollWheelZoom.disable(); });
  return map;
}

/* Pemilih lokasi (x-form-map): klik peta / geser penanda ↔ dua input koordinat. */
function parseCoordinate(value, limit) {
  var text = String(value).trim().replace(',', '.');
  var number = Number(text);
  return text === '' || !isFinite(number) || Math.abs(number) > limit ? null : number;
}

function mapPickerSync(el, focus) {
  var picker = el.appMapPicker;
  if (!picker) return;
  var lat = parseCoordinate(picker.$lat.val(), 90);
  var lng = parseCoordinate(picker.$lng.val(), 180);

  if (lat === null || lng === null) {
    if (picker.marker) picker.marker.remove();
    picker.marker = null;
    if (focus) picker.map.setView([Number(el.dataset.lat), Number(el.dataset.lng)], Number(el.dataset.zoom));
    return;
  }
  if (!picker.marker) {
    picker.marker = L.marker([lat, lng], { draggable: true, autoPan: true }).addTo(picker.map);
    picker.marker.on('dragend', function () { mapPickerWrite(el, picker.marker.getLatLng()); });
  }
  picker.marker.setLatLng([lat, lng]);
  if (focus) picker.map.setView([lat, lng], Math.max(picker.map.getZoom(), 16));
}

function mapPickerWrite(el, latLng) {
  var point = latLng.wrap();
  el.appMapPicker.$lat.val(point.lat.toFixed(7));
  el.appMapPicker.$lng.val(point.lng.toFixed(7));
  mapPickerSync(el, false);
}

function setMapPickerValue(selector, lat, lng) {
  var el = $(selector)[0];
  el.appMapPicker.$lat.val(lat === null || lat === undefined ? '' : lat);
  el.appMapPicker.$lng.val(lng === null || lng === undefined ? '' : lng);
  mapPickerSync(el, true);
}

function initMapPicker(el) {
  if (el.appMapPicker) return;
  var picker = el.appMapPicker = { $lat: $(el.dataset.latitude), $lng: $(el.dataset.longitude), map: createAppMap(el), marker: null };

  picker.map.on('click', function (e) { mapPickerWrite(el, e.latlng); });
  picker.$lat.add(picker.$lng).on('input', function () {
    // Tempelan "1.0523, 100.4611" (format salin Google Maps) dipecah ke kedua kolom.
    var pair = this.value.match(/^\s*(-?\d+(?:\.\d+)?)\s*,\s*(-?\d+\.\d+)\s*$/);
    if (pair) {
      picker.$lat.val(pair[1]);
      picker.$lng.val(pair[2]);
    }
    mapPickerSync(el, true);
  }).on('change', function () {
    this.value = this.value.trim().replace(',', '.');
  });
  $(el).closest('.app-map-picker').on('click', '[data-app-map-clear]', function () { setMapPickerValue(el, null, null); });

  // form.reset() mengosongkan input setelah event reset.
  $(el).closest('form').on('reset', function () { setTimeout(function () { mapPickerSync(el, true); }, 0); });
  // Ukuran peta di dalam modal baru diketahui setelah modal tampil.
  $(el).closest('.modal').on('shown.bs.modal', function () {
    picker.map.invalidateSize();
    mapPickerSync(el, true);
  });
  mapPickerSync(el, true);
}

/* Peta sebaran masjid. points: [{name, address, rt_rw, chairman_name, staff_count, is_active, latitude, longitude}] */
function initMosqueMap(selector, points) {
  var map = createAppMap($(selector)[0]);
  var markers = points.map(function (point) {
    var $popup = $('<div>').append($('<strong>').text(point.name));
    [
      [point.address, point.rt_rw ? 'RT/RW ' + point.rt_rw : null].filter(Boolean).join(', '),
      point.chairman_name ? __('Chairman: :name', { name: point.chairman_name }) : '',
      __(':count staff', { count: point.staff_count }),
      point.is_active ? '' : __('Mosque inactive')
    ].filter(Boolean).forEach(function (line) { $popup.append($('<div>').text(line)); });

    return L.marker([point.latitude, point.longitude], { title: point.name, alt: point.name, opacity: point.is_active ? 1 : 0.5 })
      .bindPopup($popup[0])
      .addTo(map);
  });
  if (markers.length) map.fitBounds(L.featureGroup(markers).getBounds(), { padding: [40, 40], maxZoom: 16 });
  return map;
}

$(function () {
  $('[data-app-map-picker]').each(function () { initMapPicker(this); });
});
