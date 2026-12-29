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
            <a href="{{url('/superadmin/dashboard/')}}">
                <div class="parent-icon"><i class='bx bx-home-alt'></i>
                </div>
                <div class="menu-title">Dashboard</div>
            </a>
        </li>
        <li>
            <a href="javascript:;" class="has-arrow">
                <div class="parent-icon"><i class='bx bx-grid-alt'></i>
                </div>
                <div class="menu-title">Rental</div>
            </a>
            <ul>
                <li>
                    <a href="{{route('superadmin.rental.create')}}"><i class='lni lni-timer'></i>Rental</a>
                </li>
                <li>
                    <a href="{{route('superadmin.rental.index')}}"><i class='bx bx-list-ul'></i>List Rental</a>
                </li>
                <li>
                    <a href="{{route('rental.history')}}"><i class='bx bx-history'></i>History Rental</a>
                </li>
                <li>
                    <a href="{{route('rental.problems')}}"><i class='lni lni-warning'></i>Problem</a>
                </li>
            </ul>
        </li>
        <li>
            <a href="javascript:;" class="has-arrow">
                <div class="parent-icon"><i class="lni lni-users"></i>
                </div>
                <div class="menu-title">Customer</div>
            </a>
            <ul>
                <li><a href="{{route('superadmin.customer.create')}}"><i class='bx bx-user-plus'></i>Register
                        Customer</a>
                </li>
                <li><a href="{{route('superadmin.customer.index')}}"><i class='lni lni-users'></i>List Customers</a>
                </li>
            </ul>
        </li>
        <li class="menu-label">Items</li>
        <li>
            <a href="javascript:;" class="has-arrow">
                <div class="parent-icon"><i class='bx bx-box'></i>
                </div>
                <div class="menu-title">Items</div>
            </a>
            <ul>
                <li>
                    <a href="{{route('superadmin.item.index')}}">
                        <i class='bx bx-box'></i>
                        Items
                    </a>
                </li>
                <li>
                    <a href="{{route('superadmin.cat.index')}}">
                        <i class='bx bx-category'></i>
                        Category
                    </a>
                </li>
            </ul>
        </li>
        <li>
            <a href="{{route('superadmin.acces.index')}}">
                <div class="parent-icon">
                <i class='bx bx-collection'></i>
                </div>
                <div class="menu-title">Accessories</div>
            </a>
        </li>
        <li>
            <a href="{{route('sale')}}">
                <div class="parent-icon"><i class='bx bx-dollar'></i>
                </div>
                <div class="menu-title">Item Sale</div>
            </a>
        </li>
        <li>
            <a href="{{route('mainten.index')}}">
                <div class="parent-icon"><i class='bx bx-shield-quarter'></i>
                </div>
                <div class="menu-title">Maintenance</div>
            </a>
        </li>
        <li>
            <a href="javascript:;" class="has-arrow">
                <div class="parent-icon"><i class='bx bx-cog'></i>
                </div>
                <div class="menu-title">Service</div>
            </a>
            <ul>
                <li>
                    <a href="{{route('superadmin.service.index')}}">
                        <i class='bx bx-list-ul '></i>
                        Service
                    </a>
                </li>
                <li>
                    <a href="{{route('superadmin.service.history')}}">
                        <i class='bx bx-history'></i>
                        History Service
                    </a>
                </li>
            </ul>
        </li>
        <li class="menu-label">Integrasi</li>
        <li>
            <a href="{{ route('superadmin.integrations.index') }}">
                <div class="parent-icon"><i class='bx bx-transfer-alt'></i></div>
                <div class="menu-title">Integrasi Antar Aplikasi</div>
            </a>
        </li>
        <li class="menu-label">Managemen</li>
        <li>
            <a href="javascript:;" class="has-arrow">
                <div class="parent-icon"><i class='bx bx-file'></i>
                </div>
                <div class="menu-title">Report</div>
            </a>
            <ul>
                <li>
                    <a href="{{route('rental.report')}}">
                        <i class='bx bx-circle '></i>
                        Report Rental
                    </a>
                </li>
                <li>
                    <a href="{{route('problem.report')}}">
                        <i class='bx bx-circle '></i>
                        Report Problem
                    </a>
                </li>
                <li>
                    <a href="{{route('mainten.report')}}">
                        <i class='bx bx-circle '></i>
                        Report Maintenance
                    </a>
                </li>
                <li>
                    <a href="{{route('report.service.index')}}">
                        <i class='bx bx-circle '></i>
                        Report Service
                    </a>
                </li>
            </ul>
        </li>
        <li>
            <a href="javascript:;" class="has-arrow">
                <div class="parent-icon"><i class='bx bx-user-plus'></i>
                </div>
                <div class="menu-title">Add User</div>
            </a>
            <ul>
                <li>
                    <a href="{{route('superadmin.account.create')}}">
                        <i class='bx bx-circle '></i>
                        Ceate Account
                    </a>
                     <a href="{{route('superadmin.account.index')}}">
                        <i class='bx bx-circle '></i>
                        List Account
                    </a>
                </li>
            </ul>
        </li>

    </ul>
    <!--end navigation-->
</div>
