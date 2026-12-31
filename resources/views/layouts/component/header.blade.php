@php
    $integrationNotifications = collect();
    $integrationOutgoingNotifications = collect();
    $integrationUnreadCount = 0;
    $integrationOutgoingUnreadCount = 0;

    if (Auth::check() && Auth::user()->hasRole('employe')) {
        $integrationNotifications = \App\Models\IntegrationTransfer::incoming()
            ->with('lines')
            ->whereIn('status', ['pending', 'return_requested'])
            ->latest()
            ->take(6)
            ->get();

        $integrationUnreadCount = \App\Models\IntegrationTransfer::incoming()
            ->whereIn('status', ['pending', 'return_requested'])
            ->whereRaw("NOT EXISTS (SELECT 1 FROM integration_notification_reads r WHERE r.user_id = ? AND r.transfer_id = integration_transfers.id AND r.notification_type = CASE WHEN integration_transfers.status = 'return_requested' THEN 'return' ELSE 'request' END)", [Auth::id()])
            ->count();

        $integrationOutgoingNotifications = \App\Models\IntegrationTransfer::outgoing()
            ->with('lines')
            ->where('requested_by', Auth::id())
            ->whereIn('status', ['shipped', 'rejected'])
            ->latest()
            ->take(6)
            ->get();

        $integrationOutgoingUnreadCount = \App\Models\IntegrationTransfer::outgoing()
            ->where('requested_by', Auth::id())
            ->whereIn('status', ['shipped', 'rejected'])
            ->whereRaw("NOT EXISTS (SELECT 1 FROM integration_notification_reads r WHERE r.user_id = ? AND r.transfer_id = integration_transfers.id AND r.notification_type = 'outgoing_status')", [Auth::id()])
            ->count();
    }
@endphp
<header>
    <div class="topbar d-flex align-items-center">
        <nav class="navbar navbar-expand gap-3 bg-gradient-orange">
            <div class="mobile-toggle-menu"><i class='bx bx-menu'></i>
            </div>
                <a href="avascript:;" class="btn d-flex align-items-center"></a>
            <h4 class="text-white card-title">
                @yield('title', 'DASHBOARD')
            </h4>

            <div class="top-menu ms-auto">
                <ul class="navbar-nav align-items-center gap-1">


                    <li class="nav-item dropdown dropdown-app">
                        <div class="dropdown-menu dropdown-menu-end p-0">
                            <div class="app-container p-2 my-2">
                            </div>
                        </div>
                    </li>

                    @if(Auth::check() && Auth::user()->hasRole('employe'))
                    <li class="nav-item position-relative">
                        <a class="nav-link position-relative" href="#" role="button" aria-expanded="false"
                           title="Notifikasi integrasi stok" data-integration-notification-trigger>
                            <i class="bx bx-bell fs-4 text-white"></i>
                            <span id="integration-notification-badge"
                                  class="integration-notification-badge badge rounded-pill bg-danger {{ ($integrationUnreadCount + $integrationOutgoingUnreadCount) ? '' : 'd-none' }}">
                                {{ $integrationUnreadCount + $integrationOutgoingUnreadCount }}
                            </span>
                        </a>
                        <div class="integration-notification-panel position-absolute end-0 mt-2 bg-white border rounded shadow-lg p-2 d-none"
                             data-integration-notification-panel role="region" aria-label="Notifikasi Integrasi Stok">
                            <h6 class="px-2 py-1 mb-1 text-dark">Notifikasi Integrasi Stok</h6>
                            <button type="button" class="btn btn-sm btn-outline-primary w-100 mb-2"
                                    data-enable-desktop-notifications
                                    data-push-csrf-token="{{ csrf_token() }}"
                                    data-push-public-key="{{ config('webpush.vapid.public_key') }}"
                                    data-push-subscribe-url="{{ route('push.subscribe') }}"
                                    data-push-worker-url="{{ asset('sw.js') }}">
                                Aktifkan notifikasi desktop
                            </button>
                            <div class="integration-notification-items">
                                @forelse($integrationNotifications as $notification)
                                    <a class="dropdown-item text-wrap border-bottom py-2" href="{{ route('employe.integration.incoming') }}">
                                        <div class="fw-semibold text-dark">{{ $notification->status === 'return_requested' ? 'Permintaan retur dari '.$notification->requester_system : 'Permintaan stok baru dari '.$notification->requester_system }}</div>
                                        <small class="text-muted">{{ $notification->reference ?: 'Transfer #'.$notification->id }} · {{ $notification->lines->count() }} jenis barang · {{ $notification->status === 'return_requested' ? 'Menunggu konfirmasi retur' : 'Menunggu diproses' }}</small>
                                    </a>
                                @empty
                                    <div class="dropdown-item text-muted small">Belum ada permintaan stok atau retur baru.</div>
                                @endforelse
                                @foreach($integrationOutgoingNotifications as $notification)
                                    <a class="dropdown-item text-wrap border-bottom py-2" href="{{ route('employe.integration.outgoing') }}">
                                        <div class="fw-semibold text-dark">{{ $notification->status === 'shipped' ? 'Permintaan barang disetujui' : 'Permintaan barang ditolak' }}</div>
                                        <small class="text-muted">{{ $notification->reference ?: 'Transfer #'.$notification->id }} · {{ $notification->lines->count() }} jenis barang · {{ strtoupper($notification->status) }}</small>
                                    </a>
                                @endforeach
                            </div>
                            <a class="dropdown-item text-center small fw-semibold mt-1" href="{{ route('employe.integration.incoming') }}">Lihat permintaan masuk</a>
                        </div>
                    </li>
                    @endif

                    <li class="nav-item dropdown dropdown-large">

                        <div class="dropdown-menu dropdown-menu-end">
                            <a href="javascript:;">

                            </a>
                            <div class="header-notifications-list">
                                <a class="dropdown-item" href="javascript:;">
                                </a>
                            </div>
                            <a href="javascript:;">
                            </a>
                        </div>
                    </li>
                    <li>
                        <div>
                            <a href="javascript:;"></a>
                            <div class="header-message-list">
                            </div>
                            <a href="javascript:;"></a>
                        </div>
                    </li>
                </ul>
            </div>
            <div class="user-box dropdown px-3">
                <a class="d-flex align-items-center nav-link dropdown-toggle gap-3 dropdown-toggle-nocaret" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <img src="{{asset('images/profile/'. Auth::user()->image)}}" class="user-img" alt="user avatar">
                    <div class="user-info">
                        <p class="user-name mb-0">{{Auth::user()->name}}</p>
                    </div>
                </a>
                <ul class="dropdown-menu dropdown-menu-end">

                    <li>
                        <a class="dropdown-item d-flex align-items-center" href="{{route('profile.edit.edit', Auth::user()->id)}}">
                            <i class="bx bx-user fs-5"></i><span>Edit Profile</span></a>
                    </li>
                    <li>
                        <div class="dropdown-divider mb-0"></div>
                    </li>
                    <li><a class="dropdown-item d-flex align-items-center" href="{{ route('logout') }}"
                           onclick="event.preventDefault();
						document.getElementById('logout-form').submit();"><i class="bx bx-log-out-circle"></i><span>Logout</span></a>
                    </li>
                    <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                        @csrf
                    </form>
                </ul>
            </div>
        </nav>
    </div>
</header>

<style>
.integration-notification-badge{position:absolute;top:-2px;right:-5px;z-index:2;display:inline-flex;align-items:center;justify-content:center;min-width:17px;height:17px;padding:0 4px;border:2px solid #fff;border-radius:999px;font-size:10px;font-weight:700;line-height:1}
.integration-notification-panel{position:fixed!important;z-index:1080;top:4.25rem;right:1rem;left:auto;width:min(380px,calc(100vw - 2rem));max-height:min(70vh,620px);overflow:auto;overscroll-behavior:contain}
.integration-notification-panel .integration-notification-items{max-height:min(52vh,420px);overflow-y:auto}
.integration-notification-panel .dropdown-item{white-space:normal;overflow-wrap:anywhere;line-height:1.45;padding:.75rem .65rem}
@media(max-width:767.98px){.integration-notification-panel{top:4.25rem;left:.5rem;right:.5rem;width:auto;max-height:calc(100dvh - 5rem);border-radius:.75rem!important}.integration-notification-panel .dropdown-item{padding:.85rem .65rem}}
</style>
@auth
<script>
document.addEventListener('DOMContentLoaded', function () {
    const trigger = document.querySelector('[data-integration-notification-trigger]');
    const panel = document.querySelector('[data-integration-notification-panel]');
    const badge = document.getElementById('integration-notification-badge');
    const enableButton = document.querySelector('[data-enable-desktop-notifications]');

    if (trigger && panel) {
        trigger.addEventListener('click', async function (event) {
            event.preventDefault();
            event.stopPropagation();
            const opening = panel.classList.contains('d-none');
            panel.classList.toggle('d-none');
            trigger.setAttribute('aria-expanded', opening ? 'true' : 'false');

            if (opening && badge && !badge.classList.contains('d-none')) {
                try {
                    const response = await fetch(@json(route('employe.integration.notifications.read')), {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'X-CSRF-TOKEN': @json(csrf_token()),
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        }
                    });
                    if (response.ok) {
                        badge.textContent = '0';
                        badge.classList.add('d-none');
                    }
                } catch (error) {
                    console.error('Gagal menandai notifikasi sebagai dibaca:', error);
                }
            }
        });

        panel.addEventListener('click', function (event) { event.stopPropagation(); });
        document.addEventListener('click', function () {
            panel.classList.add('d-none');
            trigger.setAttribute('aria-expanded', 'false');
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                panel.classList.add('d-none');
                trigger.setAttribute('aria-expanded', 'false');
            }
        });
    }


    if (panel && badge) {
        const feedUrl = @json(route('employe.integration.notifications.feed'));
        const itemsContainer = panel.querySelector('.integration-notification-items');

        const refreshIntegrationNotifications = async function () {
            try {
                const response = await fetch(feedUrl, {
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (!response.ok) return;
                const data = await response.json();
                const unread = Number(data.unread_count || 0);
                badge.textContent = String(unread);
                badge.classList.toggle('d-none', unread < 1);

                if (!itemsContainer) return;
                itemsContainer.replaceChildren();
                const notifications = Array.isArray(data.notifications) ? data.notifications : [];
                if (!notifications.length) {
                    const empty = document.createElement('div');
                    empty.className = 'dropdown-item text-muted small';
                    empty.textContent = 'Belum ada notifikasi integrasi stok.';
                    itemsContainer.appendChild(empty);
                    return;
                }

                notifications.forEach(function (item) {
                    const link = document.createElement('a');
                    link.className = 'dropdown-item text-wrap border-bottom py-2';
                    link.href = item.url || '#';
                    if (!item.read) link.classList.add('fw-semibold');

                    const title = document.createElement('div');
                    title.className = 'fw-semibold text-dark';
                    title.textContent = item.title || 'Notifikasi integrasi';

                    const description = document.createElement('small');
                    description.className = 'text-muted';
                    description.textContent = item.description || '';

                    link.appendChild(title);
                    link.appendChild(description);
                    itemsContainer.appendChild(link);
                });
            } catch (error) {
                console.error('Gagal memperbarui notifikasi integrasi:', error);
            }
        };

        refreshIntegrationNotifications();
        window.setInterval(refreshIntegrationNotifications, 20000);
    }

    if (enableButton && 'Notification' in window) {
        const updateButton = function () {
            if (Notification.permission === 'denied') {
                enableButton.textContent = 'Notifikasi diblokir browser';
                enableButton.disabled = true;
            } else if (Notification.permission === 'granted') {
                enableButton.textContent = 'Notifikasi desktop aktif';
            } else {
                enableButton.textContent = 'Aktifkan notifikasi desktop';
            }
        };
        updateButton();
        enableButton.addEventListener('click', async function () {
            enableButton.disabled = true;
            try {
                let permission = Notification.permission;
                if (permission === 'default') permission = await Notification.requestPermission();
                if (permission !== 'granted') {
                    updateButton();
                    return;
                }
                if (typeof window.enableIntegrationPushNotifications !== 'function') {
                    throw new Error('Modul Web Push belum dimuat. Muat ulang halaman.');
                }
                await window.enableIntegrationPushNotifications(enableButton);
            } catch (error) {
                console.error('Gagal mengaktifkan notifikasi desktop:', error);
                enableButton.textContent = 'Gagal mengaktifkan notifikasi';
                enableButton.title = error.message || '';
                enableButton.disabled = false;
            }
        });
    } else if (enableButton) {
        enableButton.textContent = 'Browser tidak mendukung notifikasi desktop';
        enableButton.disabled = true;
    }
});
</script>
@endauth
