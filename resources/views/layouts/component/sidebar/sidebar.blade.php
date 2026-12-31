<div class="sidebar-wrapper" data-simplebar="true">
    <div class="sidebar-header">
        <div>
            <img src="{{URL::to('assets/images/icon.png')}}" class="logo-icon" alt="logo icon">
        </div>
        <div>
            <h4 class="logo-text"><i>DND</i><i style="color:black">SURVEY</i></h4>
        </div>
        <div class="toggle-icon ms-auto"><i class='bx bx-arrow-back'></i>
        </div>
    </div>
    <!--navigation-->
    <ul class="metismenu" id="menu">
        <li>
            <a href="{{url('employe/dashboard/')}}">
                <div class="parent-icon"><i class='bx bx-home-alt'></i>
                </div>
                <div class="menu-title">Dashboard</div>
            </a>
        </li>
        <li>

            <a href="{{route('employe.rental')}}">
                <div class="parent-icon"><i class='bx bx-history'></i>
                </div>
                <div class="menu-title">Rental
                    @if($rental > 0)
                        <span class="badge bg-danger">{{$rental}}</span>
                    @else
                    @endif
                </div>
            </a>
        <li>
        <li>
            <a href="{{route('employe.rental.history')}}">
                <div class="parent-icon">
                    <i class='bx bx-history'></i></div>
                <div class="menu-title">
                    Riwayat Rental
                </div>
            </a>
        </li>
        <a href="{{route('employe.rentaldivisi.index')}}">
            <div class="parent-icon"><i class='lni lni-apartment'></i>
            </div>
            <div class="menu-title">Rental Divisi</div>
        </a>
        </li>
        <li class="menu-label">Alat</li>
        <li>
            <a href="{{route('employe.item.index')}}">
                <div class="parent-icon">
                    <i class='bx bx-box'></i>
                </div>
                <div class="menu-title">Items</div>
            </a>
        </li>
        <li>
            <a href="{{route('employe.acces')}}">
                <div class="parent-icon">
                    <i class='bx bx-collection'></i>
                </div>
                <div class="menu-title">Aksesoris</div>
            </a>
        </li>
        <li>
            <a href="javascript:;" class="has-arrow">
                <div class="parent-icon"><i class='bx bx-history'></i>
                </div>
                <div class="menu-title">Riwayat Barang</div>
            </a>
            <ul>
                <li>
                    <a href="{{route('employe.item.itemin')}}"><i class='lni lni-timer'></i>Alat</a>
                </li>
                <li>
                    <a href="{{route('employe.accessories.accesin')}}"><i class='bx bx-list-ul'></i>Aksesoris</a>
                </li>
            </ul>
        </li>
        <li>
            <a href="{{route('employe.sale')}}">
                <div class="parent-icon"><i class='bx bx-dollar'></i>
                </div>
                <div class="menu-title">Alat Dijual</div>
            </a>
        </li>
        <li>
            <a href="{{route('employe.accesSale.index')}}">
                <div class="parent-icon"><i class='bx bx-dollar'></i>
                </div>
                <div class="menu-title">Aksesoris Dijual</div>
            </a>
        </li>
        <li>
            <a href="javascript:;" class="has-arrow">
                <div class="parent-icon"><i class='bx bx-shield-quarter'></i>
                </div>
                <div class="menu-title">Perawatan</div>
            </a>
            <ul>
                <li>
                    <a href="{{route('employe.mainten')}}"><i class="bx bx-box"></i> Alat</a>
                    <a href="{{route('employe.mainten.access')}}"><i class="bx bx-collection"></i> Aksesoris</a>
                </li>
            </ul>
        </li>
        <li class="menu-label">Integrasi Stok</li>
        <li>
            <a href="javascript:;" class="has-arrow">
                <div class="parent-icon"><i class='bx bx-transfer'></i></div>
                <div class="menu-title">Transfer Stok Antar Aplikasi</div>
            </a>
            <ul>
                <li><a href="{{ route('employe.integration.create') }}"><i class='bx bx-plus-circle'></i>Buat Permintaan Stok</a></li>
                <li><a href="{{ route('employe.integration.outgoing') }}"><i class='bx bx-send'></i>Permintaan Stok Keluar</a></li>
                <li><a href="{{ route('employe.integration.incoming') }}"><i class='bx bx-download'></i>Permintaan Stok Masuk</a></li>
                <li><a href="{{ route('employe.integration.mapping') }}"><i class='bx bx-link'></i>Pemetaan Barang</a></li>
                <li><a href="{{ route('employe.integration.history') }}"><i class='bx bx-history'></i>Riwayat Transfer Stok</a></li>
            </ul>
        </li>
    </ul>
    <!--end navigation-->
</div>
