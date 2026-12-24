@extends('layouts.master')
@section('title', 'DAFTAR ALAT')
@section('content')
    <div class="card">
        <div class="card-head">
            <div class="row">
                <div class="col-6">
                    <div class="container mt-3">
                    </div>
                </div>
                <div class="col-6">
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Add Item"
                       href="{{ route('employe.item.create') }}" class="btn btn-dnd float-end me-3 mt-3 btn-sm shadow">
                        <i class="bx bx-plus"></i>
                    </a>
                </div>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table id="example4" class="table table-striped table-bordered" style="width:100%">
                    <thead>
                    <tr>
                        <th width="2%">No</th>
                        <th>Nama</th>
                        <th>No Seri</th>
                        <th class="text-center">Status</th>
                        <th class="text-center">Pelanggan</th>
                        <th class="text-center">Periode</th>
                        <th class="text-center">Gambar</th>
                        <th class="text-center" width="15%">Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($items as $key => $data)
                        <tr>
                            <td data-index="{{ $key + 1 }}">{{ $key + 1 }}</td>
                            <td>
                                <a href="{{ route('employe.item.show', $data->id) }}" class="text-dark">{{ $data->name }}</a>
                            </td>
                            <td>{{ $data->cat->name }}-{{ $data->no_seri }}</td>
                            <td class="text-center">
                                @if($data->status == 2)
                                    <span class="badge bg-secondary">Rent</span>
                                @elseif($data->status == 0)
                                    <span class="badge bg-success">Ready</span>
                                @elseif($data->status == 1)
                                    <span class="badge bg-danger">Maintenance</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if($data->status == 2 && isset($rentalMap[$data->id]))
                                    @foreach($rentalMap[$data->id] as $rental)
                                        <div>
                                            <strong>{{ $rental['customer_name'] }}</strong><br>
                                        </div>
                                    @endforeach
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if($data->status == 2 && isset($rentalMap[$data->id]))
                                    @foreach($rentalMap[$data->id] as $rental)
                                        {{ formatId($rental['date_start']) }}
                                        <div class="text-center">s.d</div>
                                        {{ formatId($rental['date_end']) }}
                                    @endforeach
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if($data->image)
                                    <button data-bs-toggle="modal" data-bs-target="#exampleModal{{ $data->id }}"
                                            class="btn btn-dnd btn-sm lni lni-eye" title="view">
                                    </button>
                                    <div class="modal fade" id="exampleModal{{ $data->id }}" tabindex="-1"
                                         aria-labelledby="exampleModalLabel" aria-hidden="true">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title" id="exampleModalLabel">Images</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"
                                                            aria-label="Close"></button>
                                                </div>
                                                <div class="modal-body">
                                                    @php
                                                        $images = json_decode($data->image);
                                                    @endphp
                                                    @if($images && count($images) > 0)
                                                        <div class="d-flex flex-wrap">
                                                            @foreach($images as $image)
                                                                <div class="p-2">
                                                                    <img src="{{ asset('images/item/' . $image) }}" alt="" class="img-fluid img-thumbnail">
                                                                </div>
                                                            @endforeach
                                                        </div>
                                                    @else
                                                        <span class="text-danger">Images Not Found!</span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @else
                                    <span class="text-danger">Kosong</span>
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('employe.item.destroy', $data->id) }}" data-confirm-delete="true"
                                   class="btn btn-danger btn-sm bx bx-trash float-end" data-bs-toggle="tooltip"
                                   data-bs-placement="top" title="Delete">
                                </a>
                                <a href="{{ route('employe.item.edit', $data->id) }}"
                                   class="btn btn-sm btn-dnd bx bx-edit float-end me-1"
                                   data-bs-toggle="tooltip" data-bs-placement="top" title="Edit">
                                </a>
                                <button data-bs-toggle="modal"
                                        data-bs-target="#exampleVerticallycenteredModal{{ $data->id }}"
                                        class="btn btn-success btn-sm float-end bx bx-shield-quarter me-1"
                                        data-bs-placement="top" title="Maintenance">
                                </button>
                                <div class="modal fade" id="exampleVerticallycenteredModal{{ $data->id }}" tabindex="-1"
                                     aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title">Description Maintenance</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"
                                                        aria-label="Close"></button>
                                            </div>
                                            <form action="{{ route('employe.mainten.store') }}" method="POST">
                                                @csrf
                                                <div class="modal-body">
                                                    <input value="{{ $data->id }}" type="hidden" name="item_id"
                                                           class="form-control">
                                                    <label class="col-form-label">Description</label>
                                                    <textarea name="descript" class="form-control"
                                                              placeholder="Enter Description"></textarea>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary"
                                                            data-bs-dismiss="modal">Close
                                                    </button>
                                                    <button type="submit" class="btn btn-primary">Save<i
                                                            class="bx bx-save"></i></button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                                <button data-bs-toggle="modal" data-bs-target="#exampleLargeModal{{ $data->id }}"
                                        class="btn btn-warning btn-sm bx bx-dollar float-end me-1" title="view">
                                </button>
                                <div class="modal fade" id="exampleLargeModal{{ $data->id }}" tabindex="-1"
                                     aria-hidden="true">
                                    <div class="modal-dialog modal-lg">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title">Description Sale</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"
                                                        aria-label="Close"></button>
                                            </div>
                                            <div class="modal-body">
                                                <form action="{{ route('employe.item.sale') }}" method="POST">
                                                    @csrf
                                                    <div class="modal-body">
                                                        <input value="{{ $data->id }}" type="hidden" name="item_id"
                                                               class="form-control">
                                                        <label class="col-form-label">Tanggal</label>
                                                        <input name="created_at" type="text" class="form-control datepicker"
                                                                  placeholder="Enter Date" autocomplete="off">

                                                        <label class="col-form-label">Description</label>
                                                        <textarea name="descript" class="form-control"
                                                                  placeholder="Enter Description"></textarea>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary"
                                                                data-bs-dismiss="modal">Close
                                                        </button>
                                                        <button type="submit" class="btn btn-primary">Save<i
                                                                class="bx bx-save"></i></button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@push('head')
    <link href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css" rel="stylesheet"/>
@endpush

@push('js')
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

    <script>
        $('.datepicker').flatpickr({
            dateFormat: 'Y-m-d',
            allowInput: true
        });
        $(document).ready(function() {
            var table = $('#example4').DataTable();

            // Mengurutkan ulang nomor saat tabel diurutkan atau difilter
            table.on('order.dt search.dt', function() {
                let i = 1;
                table.cells(null, 0, { search: 'applied', order: 'applied' }).every(function(cell) {
                    this.data(i++);
                });
            }).draw();
        });
    </script>
@endpush

