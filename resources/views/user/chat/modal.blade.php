<div class="fb-chat-overlay" id="fb-chat-overlay" data-claim-id="{{ $selectedClaim?->id }}">

    <section class="fb-chat-modal"
             role="dialog"
             aria-modal="true"
             aria-labelledby="fb-modal-title">

        <header class="fb-chat-modal-head fb-chat-compact-header">
            <span class="fb-chat-avatar" aria-hidden="true">A</span>
            <div class="fb-chat-contact-copy">
                <h2 id="fb-modal-title">Admin FindBack</h2>
                <p>{{ $selectedClaim ? 'Klaim K'.$selectedClaim->id.' · '.($selectedClaim->item?->title ?? 'Barang') : 'Arsip Chat Lama' }}</p>
            </div>
            <div class="fb-chat-head-actions">
                @unless ($canChat)
                    <span class="fb-chat-status">Arsip</span>
                @endunless
                <a href="{{ $closeUrl }}" class="fb-chat-close" aria-label="Tutup percakapan">&times;</a>
            </div>
        </header>

        {{-- Pesan sukses ditampilkan satu kali melalui toast global pada layout Pengguna. --}}

        @if ($errors->any())
            <p class="fb-chat-flash is-error" role="alert">
                {{ $errors->first() }}
            </p>
        @endif

        {{-- Daftar pesan --}}
        <div
            class="fb-chat-messages"
            id="fb-modal-stream"
            

            data-receipts-url="{{ $selectedClaim ? route('user.chat.messages', ['claim_id' => $selectedClaim->id]) : '' }}"
            data-poll="{{ $messages->currentPage() === 1
                && $selectedClaim && $canChat
                ? route('user.chat.messages', [
                    'claim_id' => $selectedClaim->id
                  ])
                : '' }}"

            data-chat-token="{{ csrf_token() }}"
data-recall-url="{{ route(
                'user.chat.messages.recall',
                ['message' => '__MESSAGE_ID__']
            ) }}"

            data-hide-url="{{ route(
                'user.chat.messages.hide',
                ['message' => '__MESSAGE_ID__']
            ) }}"
        >

            @forelse (
                $messages->getCollection()->reverse()
                as $message
            )

                @if (!$message->hidden_for_user)

                    @php
                        $isMine =
                            (int) $message->sender_id ===
                            (int) auth()->id();
                    @endphp

                    <article
                        class="fb-chat-bubble-row {{ $isMine ? 'mine' : '' }} {{ $message->recalled_at ? 'is-recalled' : '' }}"
                        @if ($isMine && $message->recallDeadline())
                            data-recall-until="{{ $message->recallDeadline()->toIso8601String() }}"
                        @endif
                        data-id="{{ $message->id }}" data-sent-at="{{ $message->created_at->toIso8601String() }}" @if ($message->read_at) data-read-at="{{ $message->read_at->toIso8601String() }}" @endif
                    >

                        <div class="fb-chat-bubble" @if ($ratio = $message->attachmentPhotoRatio()) style="--chat-photo-ratio: {{ $ratio }}" @endif>

                            <strong>
                                {{ $isMine
                                    ? 'Kamu'
                                    : 'Admin FindBack' }}
                            </strong>

                            @if ($message->recalled_at)
                                <p class="fb-chat-recalled">Pesan telah ditarik</p>
                            @else

                                @if ($message->message)
                                    <p class="fb-chat-text">{{ $message->message }}</p>
                                @endif

                                @if ($message->attachment_path)
                                    @include('shared.chat-attachment', ['path' => $message->attachment_path, 'label' => 'Lampiran gambar'])
                                @endif

                            @endif

                            @if ($canChat)<button type="button" class="fb-chat-options" aria-label="Opsi pesan" data-user-chat-options>⌄</button>@endif
                            <footer>
                                <time datetime="{{ $message->created_at->toIso8601String() }}"
                                      title="{{ $message->created_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j M Y, H:i') }} WIB"
                                      data-compact-time="true">{{ $message->created_at->timezone('Asia/Jakarta')->format('H.i') }}</time>
                            </footer>
                        </div>


                            <div
                                class="fb-chat-message-menu"
                                data-message-menu
                                hidden
                            >

                                <div
                                    class="fb-chat-menu-content"
                                    role="group"
                                    aria-label="Tindakan pesan"
                                >
                                    <button type="button" data-chat-select>Pilih pesan</button>

                                </div>
                            </div>

                    </article>
                @endif

            @empty
                <p class="fb-chat-empty">
                    Belum ada pesan dalam percakapan ini.
                </p>
            @endforelse
        </div>

        {{-- Bagian pengiriman pesan --}}
        <div class="fb-chat-bottom">

            @if ($messages->hasPages())
                @include('user.components.pages', [
                    'paginator' => $messages,
                    'itemLabel' => 'pesan',
                ])
            @endif

            @if ($canChat)

                <div class="fb-chat-action-slot">
                <form
                    class="fb-chat-composer" data-chat-compose
                    method="POST"
                    action="{{ route('user.chat.store') }}"
                    enctype="multipart/form-data"
                    id="fb-chat-form"
                >
                    @csrf
                    @if ($fromClaim)<input type="hidden" name="from" value="claim">@endif

                    <input
                        type="hidden"
                        name="claim_id"
                        value="{{ $selectedClaim->id }}"
                    >

                   

                    <button type="button" class="fb-chat-attach fb-chat-attach-plus" aria-label="Buka menu lampiran" aria-haspopup="dialog"
                            data-chat-pick>+</button>

                    <input
                        type="file"
                        name="attachment"
                        id="fb-chat-file"
                        accept="image/jpeg,image/png,image/webp,video/mp4,video/webm"
                        hidden
                    >

                    <label
                        class="fb-chat-visually-hidden"
                        for="fb-chat-textarea"
                    >
                        Tulis pesan
                    </label>

                    <textarea
                        id="fb-chat-textarea"
                        name="message"
                        rows="1"
                        maxlength="3000"
                        placeholder="Tulis pesan untuk Admin..."
                    >{{ old('message') }}</textarea>

                   
                    @include('shared.chat-send-button', ['chatSendId' => 'fb-chat-send', 'chatSendClass' => 'fb-chat-primary'])


                </form>
                </div>

<p
    class="fb-chat-ajax-error"
    id="fb-chat-ajax-error"
    role="alert"
    hidden
></p>

            @else
                <p class="fb-chat-archive-warning">
                    Percakapan arsip hanya dapat dibaca.
                </p>
            @endif

        </div>
    </section>
</div>

<script src="{{ asset('js/shared/chat-tools.js') }}?v=17" defer></script>
<script src="{{ asset('js/user/chat-modal.js') }}?v=20261213-lifecycle-v3" defer></script>
