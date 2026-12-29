@extends('layouts.master')
@section('title', 'Buat Permintaan Stok')
@section('content')
<div class="mb-3">
    <h4 class="mb-1">Buat Permintaan Stok</h4>
    <p class="text-muted mb-0">Pilih aplikasi tujuan, kemudian pilih barang dari katalog aplikasi tersebut. Item menggunakan nomor seri dan Accessories menggunakan mapping.</p>
</div>

@if($catalogError)
    <div class="alert alert-warning">
        <strong>Katalog belum tersedia.</strong> {{ $catalogError }}
        <div class="mt-1">Periksa konfigurasi koneksi, lalu muat ulang halaman ini.</div>
    </div>
@endif

<form method="POST" action="{{ route('employe.integration.store') }}">
    @csrf
    <div class="card">
        <div class="card-body">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Aplikasi Tujuan</label>
                    <select name="target_system" id="target-system" class="form-select" required {{ $catalogError ? 'data-catalog-error="1"' : '' }}>
                        @foreach($partners as $partner)
                            <option value="{{ $partner->system_code }}" {{ $selectedTarget === $partner->system_code ? 'selected' : '' }}>{{ $partner->name }}</option>
                        @endforeach
                    </select>
                    <small class="text-muted">Katalog akan dimuat ulang sesuai aplikasi tujuan.</small>
                </div>
                <div class="col-md-6 mb-3" id="division-wrap" style="{{ $selectedTarget === 'penjualan' ? '' : 'display: none;' }}">
                    <label class="form-label">Minta dari Divisi PenjualanApp</label>
                    <select name="division_id" id="division-id" class="form-select"
                        {{ $selectedTarget === 'penjualan' ? 'required' : '' }}
                        {{ ($selectedTarget !== 'penjualan' || $catalogError) ? 'disabled' : '' }}>
                        <option value="">Pilih divisi sumber stok</option>
                        @foreach($catalog['divisions'] as $division)
                            <option value="{{ $division['id'] }}" {{ (string) $selectedDivisionId === (string) $division['id'] ? 'selected' : '' }}>
                                {{ $division['name'] }}
                            </option>
                        @endforeach
                    </select>
                    <small class="text-muted" id="division-help">
                        {{ $selectedTarget === 'penjualan' ? 'Pilih divisi sumber stok PenjualanApp.' : 'Tidak berlaku untuk aplikasi tujuan ini. Pilihan divisi aktif hanya jika tujuan adalah PenjualanApp.' }}
                    </small>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Nomor Referensi</label>
                    <input name="reference" class="form-control" value="{{ old('reference') }}" placeholder="Opsional">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Catatan</label>
                    <input name="notes" class="form-control" value="{{ old('notes') }}" placeholder="Keterangan permintaan">
                </div>
            </div>

            @if($errors->any())
                <div class="alert alert-danger">{{ $errors->first() }}</div>
            @endif

            <div id="integration-lines">
                <div class="border rounded p-3 mb-3 integration-line">
                    <div class="d-flex justify-content-between mb-2">
                        <strong>Barang diminta</strong>
                        <button type="button" class="btn btn-sm btn-outline-danger remove-line">Hapus</button>
                    </div>
                    <div class="row">
                        <div class="col-lg-6 mb-2">
                            <label class="form-label">Barang dari {{ $partners->firstWhere('system_code', $selectedTarget)?->name ?? $selectedTarget }}</label>
                            <select class="form-select catalog-item" required {{ $catalogError ? 'disabled' : '' }}>
                                <option value="">Pilih barang</option>
                                <optgroup label="Accessories">
                                    @foreach($catalog['accessories'] as $item)
                                        <option value="accessory:{{ $item['remote_item_id'] }}:{{ $item['integration_uuid'] }}"
                                            data-division-id="{{ $item['divisi_id'] ?? '' }}" data-type="accessory" data-remote-id="{{ $item['remote_item_id'] }}"
                                            data-uuid="{{ $item['integration_uuid'] }}" data-name="{{ $item['name'] }}"
                                            data-serial="" data-stock="{{ $item['quantity'] }}">
                                            {{ $item['name'] }} — stok tersedia: {{ $item['quantity'] }}
                                        </option>
                                    @endforeach
                                </optgroup>
                                <optgroup label="Item (Serial Number)">
                                    @foreach($catalog['items'] as $item)
                                        <option value="item:{{ $item['remote_item_id'] }}:{{ $item['serial_number'] }}"
                                            data-division-id="{{ $item['divisi_id'] ?? '' }}" data-type="item" data-remote-id="{{ $item['remote_item_id'] }}"
                                            data-uuid="" data-name="{{ $item['name'] }}"
                                            data-serial="{{ $item['serial_number'] }}" data-category-name="{{ $item['category_name'] ?? '' }}" data-stock="1">
                                            {{ $item['name'] }} — {{ $item['serial_number'] }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            </select>
                            <small class="text-muted catalog-stock"></small>
                        </div>
                        <div class="col-lg-2 col-md-4 mb-2">
                            <label class="form-label">Jenis</label>
                            <input class="form-control item-type-label" value="" readonly>
                            <input type="hidden" class="field-type" name="lines[0][item_type]">
                        </div>
                        <div class="col-lg-2 col-md-4 mb-2">
                            <label class="form-label">Jumlah</label>
                            <input type="number" min="1" value="1" class="form-control field-quantity" name="lines[0][quantity]" required>
                        </div>
                        <div class="col-lg-2 col-md-4 mb-2">
                            <label class="form-label">Nomor Seri</label>
                            <input class="form-control field-serial" readonly>
                            <input type="hidden" class="field-remote-id" name="lines[0][remote_item_id]">
                            <input type="hidden" class="field-name" name="lines[0][name]">
                            <input type="hidden" class="field-uuid" name="lines[0][integration_uuid]">
                            <input type="hidden" class="field-serial-hidden" name="lines[0][serial_number]">
                            <input type="hidden" class="field-category-name" name="lines[0][category_name]">
                        </div>
                    </div>
                </div>
            </div>

            <button type="button" id="add-line" class="btn btn-outline-primary" {{ $catalogError ? 'disabled' : '' }}>
                <i class="bx bx-plus"></i> Tambah Barang
            </button>
            <div class="d-flex justify-content-end gap-2 mt-4">
                <a href="{{ route('employe.integration.outgoing') }}" class="btn btn-light">Batal</a>
                <button class="btn btn-primary" type="submit" {{ $catalogError ? 'disabled' : '' }}>Kirim Permintaan</button>
            </div>
        </div>
    </div>
</form>
@endsection

@push('js')
<script>
const initializeIntegrationForm = function () {
    const wrapper = document.getElementById('integration-lines');
    const addButton = document.getElementById('add-line');
    const divisionSelect = document.getElementById('division-id');
    const targetSelect = document.getElementById('target-system');
    const divisionWrap = document.getElementById('division-wrap');
    function reloadCatalogForTarget() {
        if (!targetSelect) return;

        const url = new URL(window.location.href);
        url.searchParams.set('target_system', targetSelect.value);
        url.searchParams.delete('division_id');
        window.location.href = url.toString();
    }

    // Select2 memicu event change melalui jQuery. addEventListener native saja
    // tidak cukup untuk menangkap perubahan sintetis dari Select2.
    if (targetSelect && window.jQuery) {
        window.jQuery(targetSelect).off('change.integrationTarget')
            .on('change.integrationTarget', reloadCatalogForTarget);
    } else if (targetSelect) {
        targetSelect.addEventListener('change', reloadCatalogForTarget);
    }
    function updateDivisionControl() {
        if (!divisionSelect || !targetSelect) return;
        const isPenjualan = targetSelect.value === 'penjualan';
        const catalogUnavailable = {{ $catalogError ? 'true' : 'false' }};
        const shouldDisable = !isPenjualan || catalogUnavailable;

        // Selector divisi hanya ditampilkan ketika aplikasi tujuan adalah PenjualanApp.
        if (divisionWrap) {
            divisionWrap.style.display = isPenjualan ? '' : 'none';
        }

        // Atur native select dan instance Select2 sekaligus. Select2 dapat tetap
        // membuka dropdown jika hanya properti DOM yang diubah setelah inisialisasi.
        divisionSelect.disabled = shouldDisable;
        divisionSelect.required = isPenjualan && !catalogUnavailable;
        if (window.jQuery) {
            const $division = window.jQuery(divisionSelect);
            $division.prop('disabled', shouldDisable);
            $division.attr('aria-disabled', shouldDisable ? 'true' : 'false');
            $division.trigger('change.select2');

            // Kunci juga elemen visual Select2. Pada beberapa inisialisasi tema,
            // native select sudah disabled tetapi container dropdown masih menerima klik.
            const $select2Container = $division.next('.select2-container');
            $select2Container
                .toggleClass('select2-container--disabled', shouldDisable)
                .attr('aria-disabled', shouldDisable ? 'true' : 'false')
                .css({
                    'pointer-events': shouldDisable ? 'none' : '',
                    'opacity': shouldDisable ? '0.65' : ''
                });
        }

        const help = document.getElementById('division-help');
        if (help) {
            help.textContent = isPenjualan
                ? 'Pilih divisi sumber stok PenjualanApp.'
                : 'Tidak berlaku untuk aplikasi tujuan ini. Pilihan divisi aktif hanya jika tujuan adalah PenjualanApp.';
        }
    }

    // Cegah dropdown Select2 terbuka saat divisi tidak relevan.
    if (window.jQuery && divisionSelect) {
        window.jQuery(divisionSelect).on('select2:opening', function (event) {
            if (divisionSelect.disabled || targetSelect.value !== 'penjualan') {
                event.preventDefault();
            }
        });
    }
    updateDivisionControl();
    let index = 1;

    // Simpan katalog asli setiap baris. Daftar yang ditampilkan selalu dibangun ulang
    // dari divisi terpilih, sehingga opsi divisi lain benar-benar tidak ada di dropdown.
    const originalCatalogOptions = new WeakMap();

    function filterCatalog() {
        // Select2 dapat menampilkan label terpilih sementara nilai select native belum
        // tersinkron pada beberapa kondisi; baca nilai melalui jQuery bila tersedia.
        const selectedDivision = divisionSelect ? (window.jQuery
            ? window.jQuery(divisionSelect).val()
            : divisionSelect.value) : '';
        const divisionId = String(selectedDivision || '');
        const requiresDivision = targetSelect && targetSelect.value === 'penjualan';
        const catalogUnavailable = {{ $catalogError ? 'true' : 'false' }};

        wrapper.querySelectorAll('.catalog-item').forEach(function (select) {
            if (!originalCatalogOptions.has(select)) {
                originalCatalogOptions.set(select, Array.from(select.children).map(function (node) {
                    return node.cloneNode(true);
                }));
            }

            const previousValue = select.value;
            const wasSelect2 = window.jQuery
                && window.jQuery.fn.select2
                && window.jQuery(select).hasClass('select2-hidden-accessible');

            if (wasSelect2) {
                window.jQuery(select).select2('destroy');
            }

            // Bangun ulang dropdown: hanya barang dengan divisi_id yang sama yang dimasukkan.
            select.replaceChildren();
            const placeholder = document.createElement('option');
            placeholder.value = '';
            placeholder.textContent = 'Pilih barang';
            select.appendChild(placeholder);

            let matchingOptions = 0;
            originalCatalogOptions.get(select).forEach(function (group) {
                if (group.tagName !== 'OPTGROUP') return;

                const filteredGroup = group.cloneNode(false);
                Array.from(group.children).forEach(function (option) {
                    // PenjualanApp memiliki divisi sumber sehingga katalog wajib dibatasi
                    // ke divisi yang dipilih. Partner Rental tidak memiliki selector divisi.
                    if (!requiresDivision || (divisionId && String(option.dataset.divisionId || '') === divisionId)) {
                        filteredGroup.appendChild(option.cloneNode(true));
                        matchingOptions++;
                    }
                });

                if (filteredGroup.children.length) {
                    select.appendChild(filteredGroup);
                }
            });

            // Jangan mengunci dropdown hanya karena event Select2 belum tersinkron.
            // Saat belum ada divisi, dropdown tetap aktif tetapi hanya berisi placeholder.
            select.disabled = catalogUnavailable;
            if (previousValue && !Array.from(select.options).some(option => option.value === previousValue)) {
                select.value = '';
            }

            const row = select.closest('.integration-line');
            const stockLabel = row.querySelector('.catalog-stock');
            if (!catalogUnavailable && divisionId && matchingOptions === 0) {
                stockLabel.textContent = 'Tidak ada barang tersedia pada divisi ini.';
            } else if (!select.value) {
                stockLabel.textContent = '';
            }

            updateRow(row);
            // Inisialisasi kembali Select2 setelah opsi katalog selesai dibangun.
            // Ini menjaga tampilan dropdown tetap sinkron dengan opsi native terbaru.
            if (window.initializeSelect2) {
                window.initializeSelect2(select);
            }
            if (window.jQuery) {
                window.jQuery(select).trigger('change.select2');
            }
        });
    }
    // Tangani perubahan native dan event Select2 agar filter selalu dijalankan
    // ketika pengguna memilih divisi dari dropdown yang sudah di-enhance.
    if (divisionSelect) {
        divisionSelect.addEventListener('change', filterCatalog);
        if (window.jQuery) window.jQuery(divisionSelect).on('select2:select select2:clear', filterCatalog);
    }

    function updateRow(row) {
        const select = row.querySelector('.catalog-item');
        const option = select.options[select.selectedIndex];
        const selected = option && option.dataset.type;
        row.querySelector('.field-type').value = selected || '';
        row.querySelector('.item-type-label').value = selected === 'item' ? 'Item' : (selected === 'accessory' ? 'Accessories' : '');
        row.querySelector('.field-remote-id').value = selected ? option.dataset.remoteId : '';
        row.querySelector('.field-name').value = selected ? option.dataset.name : '';
        row.querySelector('.field-uuid').value = selected ? option.dataset.uuid : '';
        row.querySelector('.field-serial').value = selected === 'item' ? option.dataset.serial : '';
        row.querySelector('.field-serial-hidden').value = selected === 'item' ? option.dataset.serial : '';
        row.querySelector('.field-category-name').value = selected === 'item' ? (option.dataset.categoryName || '') : '';
        const quantity = row.querySelector('.field-quantity');
        quantity.max = selected === 'accessory' ? option.dataset.stock : 1;
        quantity.value = selected === 'item' ? 1 : (quantity.value || 1);
        quantity.readOnly = selected === 'item';
        row.querySelector('.catalog-stock').textContent = selected === 'accessory'
            ? 'Stok katalog saat ini: ' + option.dataset.stock
            : (selected === 'item' ? 'Item menggunakan satu unit per nomor seri.' : '');
    }

    wrapper.addEventListener('change', function (event) {
        if (event.target.matches('.catalog-item')) updateRow(event.target.closest('.integration-line'));
    });

    // Select2 mengirim event melalui jQuery. Sinkronkan juga field hidden ketika
    // pilihan berubah dan sekali lagi tepat sebelum browser mengirim form.
    if (window.jQuery) {
        window.jQuery(wrapper).on('select2:select select2:clear', '.catalog-item', function () {
            updateRow(this.closest('.integration-line'));
        });
    }

    const requestForm = wrapper.closest('form');
    requestForm.addEventListener('submit', function () {
        wrapper.querySelectorAll('.integration-line').forEach(function (row) {
            updateRow(row);
        });
    });

    addButton.addEventListener('click', function () {
        const clone = wrapper.querySelector('.integration-line').cloneNode(true);
        // Hilangkan markup Select2 hasil clone agar setiap baris memiliki instance baru.
        clone.querySelectorAll('.select2-container').forEach(function (container) {
            container.remove();
        });
        clone.querySelectorAll('select').forEach(function (select) {
            select.classList.remove('select2-hidden-accessible');
            select.removeAttribute('data-select2-id');
            select.removeAttribute('aria-hidden');
            select.removeAttribute('tabindex');
            select.style.removeProperty('display');
        });
        clone.querySelectorAll('[name]').forEach(function (field) {
            field.name = field.name.replace(/lines\[0\]/, 'lines[' + index + ']');
        });
        clone.querySelectorAll('input').forEach(function (field) {
            if (field.classList.contains('field-quantity')) field.value = 1;
            else field.value = '';
        });
        const clonedCatalogSelect = clone.querySelector('.catalog-item');
        clonedCatalogSelect.selectedIndex = 0;
        clone.querySelector('.catalog-stock').textContent = '';
        clone.querySelectorAll('select').forEach(function (select) {
            select.classList.remove('select2-hidden-accessible');
            select.removeAttribute('data-select2-id');
            select.removeAttribute('aria-hidden');
            select.removeAttribute('tabindex');
        });
        // Baris baru harus memiliki salinan katalog lengkap, bukan hanya opsi divisi aktif.
        const sourceCatalogSelect = wrapper.querySelector('.integration-line .catalog-item');
        if (sourceCatalogSelect && originalCatalogOptions.has(sourceCatalogSelect)) {
            originalCatalogOptions.set(
                clonedCatalogSelect,
                originalCatalogOptions.get(sourceCatalogSelect).map(node => node.cloneNode(true))
            );
        }
        wrapper.appendChild(clone);
        filterCatalog();
        index++;
    });

    wrapper.addEventListener('click', function (event) {
        if (event.target.closest('.remove-line')) {
            const rows = wrapper.querySelectorAll('.integration-line');
            if (rows.length > 1) event.target.closest('.integration-line').remove();
        }
    });

    wrapper.querySelectorAll('.integration-line').forEach(updateRow);
    filterCatalog();
};

// Jalankan setelah initializer Select2 global dari layout selesai.
// Jika memakai DOMContentLoaded native, callback halaman dapat berjalan
// sebelum callback jQuery ready yang memasang Select2 pada elemen awal.
if (window.jQuery) {
    window.jQuery(initializeIntegrationForm);
} else if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeIntegrationForm);
} else {
    initializeIntegrationForm();
}
</script>
@endpush
