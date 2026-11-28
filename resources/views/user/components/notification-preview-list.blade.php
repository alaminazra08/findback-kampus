                            @forelse ($navUser->notifications()->latest()->limit(4)->get() as $notice)
                                @php
                                    $noticeData = $notice->data;
                                    $noticeTitle = \App\Support\WorkflowStatus::notificationText($noticeData['title'] ?? 'Pemberitahuan');
                                @endphp
                                <li data-notice-id="{{ $notice->id }}" class="fb-notice-preview-row {{ $notice->read_at === null ? 'is-unread' : '' }}">
                                    <a class="fb-notice-preview-row-link" href="{{ route('user.notifications.open', $notice->id) }}" aria-label="Buka notifikasi: {{ $noticeTitle }}">
                                        <div class="fb-notice-preview-copy">
                                            <strong>{{ $noticeTitle }}</strong>
                                            @if (!empty($notice->data['message']))
                                                <p>{{ \App\Support\WorkflowStatus::notificationText($notice->data['message']) }}</p>
                                            @endif
                                            <div class="cu-notice-meta">
                                                <time datetime="{{ $notice->created_at->toIso8601String() }}">{{ $notice->created_at->locale('id')->diffForHumans() }}</time>
                                                @if ($notice->read_at === null)
                                                    <span class="cu-notice-unread">Belum dibaca</span>
                                                @endif
                                            </div>
                                        </div>
                                    </a>
                                </li>
                            @empty
                                <li>Belum ada notifikasi.</li>
                            @endforelse
