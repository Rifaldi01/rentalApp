@extends('layouts.master')
@section('title', 'Riwayat Transfer Stok')
@section('content')
<div class="mb-3"><h4 class="mb-1">Riwayat Transfer Stok</h4><p class="text-muted mb-0">Lihat catatan seluruh permintaan, pengiriman, penerimaan, dan retur stok antar aplikasi.</p></div>
<div class="card"><div class="card-body"><div class="table-responsive"><table id="integrationTransfersTable" class="table table-striped table-hover align-middle w-100">
<thead><tr><th>Referensi</th><th>Arah</th><th>Barang</th><th>Status</th><th>Waktu selesai</th></tr></thead><tbody>
@foreach($transfers as $transfer)
<tr><td>{{ $transfer->reference ?: $transfer->transfer_uuid }}</td><td>{{ $transfer->direction === 'incoming' ? (($partners->get($transfer->requester_system)?->name ?? $transfer->requester_system).' → RentalDND') : ('RentalDND → '.($partners->get($transfer->provider_system)?->name ?? $transfer->provider_system)) }}</td><td>@foreach($transfer->lines as $line)<div>{{ $line->name }} · {{ $line->quantity }}</div>@endforeach</td><td>{{ strtoupper(str_replace('_', ' ', $transfer->status)) }}</td><td><span data-order="{{ ($transfer->received_at ?: $transfer->returned_at ?: $transfer->updated_at)->timestamp }}">{{ ($transfer->received_at ?: $transfer->returned_at ?: $transfer->updated_at)->format('d/m/Y H:i') }}</span></td></tr>
@endforeach
</tbody></table></div></div></div>

@push('js')
<script>
$(function () {
    var selector = '#integrationTransfersTable';
    if ($.fn.DataTable && !$.fn.DataTable.isDataTable(selector)) {
        $(selector).DataTable({
            pageLength: 10,
            lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
            order: [[4, 'desc']],
            autoWidth: false,
            language: {
                search: 'Cari:',
                lengthMenu: 'Tampilkan _MENU_ data',
                info: 'Menampilkan _START_–_END_ dari _TOTAL_ data',
                infoEmpty: 'Tidak ada data',
                zeroRecords: 'Data tidak ditemukan',
                emptyTable: 'Belum ada riwayat transfer.',
                paginate: { first: 'Awal', last: 'Akhir', next: 'Berikutnya', previous: 'Sebelumnya' }
            },
        });
    }
});
</script>
@endpush
@endsection
