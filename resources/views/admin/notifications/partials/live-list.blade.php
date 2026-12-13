@php
    $categoryLabels = [
        'reports' => 'Laporan',
        'claims' => 'Klaim',
        'registrations' => 'Registrasi',
        'system' => 'Sistem',
    ];
    $categoryIcons = [
        'reports' => 'M12 3 3 8l9 5 9-5-9-5Zm-9 9 9 5 9-5M3 16l9 5 9-5',
        'claims' => 'M8 3h8M8 2h8v4H8zM6 4H5a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2h-1M8 12h8M8 16h5',
        'registrations' => 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM19 8v6M16 11h6',
        'system' => 'M12 3v3m0 12v3M3 12h3m12 0h3M5.64 5.64l2.12 2.12m8.48 8.48 2.12 2.12m0-12.72-2.12 2.12m-8.48 8.48-2.12 2.12M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8Z',
    ];
@endphp

<div data-fb-live-list-content>
@if ($notifications->isEmpty())
                <div class="fb-notif-center-empty">
                    <span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg></span>
                    <strong>Belum ada notifikasi</strong>
                    <p>Notifikasi yang sesuai dengan filter ini akan muncul di sini.</p>
                    @if ($category !== 'all' || $search !== '')
                        <a href="{{ route('admin.notifications.index') }}" data-fb-reset>Reset filter</a>
                    @endif
                </div>
            @else
                <div class="fb-notif-center-list">
                    @foreach ($notifications as $notification)
                        @php
                            $kind = $notification->display_category;
                            $isUnread = $notification->read_at === null;
                            $title = \App\Support\WorkflowStatus::notificationText($notification->data['title'] ?? 'Pemberitahuan FindBack');
                            $message = \App\Support\WorkflowStatus::notificationText($notification->data['message'] ?? 'Ada pembaruan baru.');
                            $statusLabel = trim((string) ($notification->data['status_label'] ?? ''));
                            if ($statusLabel !== '') {
                                $message = str_ireplace($statusLabel, '', $message);
                                $message = preg_replace('/\bstatus(?:\s+terbaru)?\s*:?/iu', '', $message);
                                $message = preg_replace('/\s+/', ' ', $message);
                                $message = trim($message, " \t\n\r\0\x0B.,;:-");
                            }
                        @endphp
                        <article class="fb-notif-center-row {{ $isUnread ? 'is-unread' : '' }}"
                            data-fb-notification-id="{{ $notification->id }}"
                            data-fb-notification-category="{{ $notification->data['category'] ?? '' }}"
                            data-fb-record-id="{{ $notification->data['record_id'] ?? '' }}"
                            data-fb-notification-destination="{{ $readLinks[$notification->id] ?? route('admin.dashboard') }}"
                            @if (!empty($notification->grouped_source_titles)) data-fb-source-titles="{{ implode(' | ', $notification->grouped_source_titles) }}" @endif>
                            <span class="fb-notif-center-dot" aria-hidden="true"></span>
                            <span class="fb-notif-center-icon is-{{ $kind }}">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $categoryIcons[$kind] }}"/></svg>
                            </span>
                            <div class="fb-notif-center-copy">
                                <div class="fb-notif-center-name-row">
                                    <h2>{{ $title }}</h2>
                                    @if ($isUnread)<span class="fb-notif-new-label">Baru</span>@endif
                                </div>
                                <p data-fb-notification-message>{{ $message }}</p>
                                <time datetime="{{ $notification->created_at->toIso8601String() }}" data-fb-relative-time>{{ $notification->created_at->diffForHumans() }}</time>
                            </div>
                            <div class="fb-notif-center-meta">
                                <div class="fb-notif-center-badges">
                                    @if (!empty($notification->data['status_label']))
                                        <span class="fb-notif-status-badge is-{{ in_array($notification->data['status_key'] ?? '', ['verified', 'approved', 'returned'], true) ? 'success' : (in_array($notification->data['status_key'] ?? '', ['rejected'], true) ? 'danger' : 'pending') }}">
                                            {{ $notification->data['status_label'] }}
                                        </span>
                                    @elseif (in_array($kind, ['registrations', 'system'], true))
                                        <span class="fb-notif-category-badge is-{{ $kind }}">{{ $categoryLabels[$kind] }}</span>
                                    @endif
                                </div>
                                <div class="fb-notif-center-action">
                                    <form method="POST"
                                        action="{{ route('admin.notifications.read', $notification->id) }}"
                                        data-fb-notification-destination="{{ $readLinks[$notification->id] ?? route('admin.dashboard') }}"
                            @if (!empty($notification->grouped_source_titles)) data-fb-source-titles="{{ implode(' | ', $notification->grouped_source_titles) }}" @endif>
                                        @csrf @method('PATCH')
                                        @include('admin.partials.detail-action', ['detailUrl' => null])
                                    </form>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
                @include('shared.pagination', [
                    'paginator' => $notifications,
                    'wrapperClass' => 'fb-notif-center-footer',
                    'navClass' => 'fb-notif-center-pagination',
                    'itemLabel' => 'notifikasi',
                ])
            @endif
</div>
