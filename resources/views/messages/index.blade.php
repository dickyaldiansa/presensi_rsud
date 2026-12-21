@extends('layouts.app')
@section('title', 'Pesan')
@section('heading', auth()->user()->is_admin ? 'Pesan pegawai' : 'Pesan dengan administrator')
@section('content')
<div class="message-layout">
    <section class="panel compose-panel"><div><span class="eyebrow">PESAN BARU</span><h3>{{ auth()->user()->is_admin ? 'Kirim pesan ke pegawai' : 'Hubungi administrator' }}</h3><p>Gunakan pesan untuk informasi kepegawaian, tindak lanjut cuti, izin, atau foto wajah.</p></div>
        <form class="message-form" method="post" action="{{ route('messages.store') }}">@csrf
            @if(auth()->user()->is_admin)
                <div class="recipient-picker">
                    <label for="employee-search">Cari dan pilih pegawai</label>
                    <div class="employee-combobox">
                        <input id="employee-search" type="search" placeholder="Ketik nama, NIK, unit, atau jabatan..." autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="employee-options">
                        <input id="recipient-id" type="hidden" name="recipient_id" value="{{ old('recipient_id', request('recipient_id')) }}">
                        <div id="employee-options" class="employee-options" role="listbox" hidden>
                            <button type="button" role="option" data-value="all" data-search="semua pegawai pengumuman massal"><b>📣 Semua pegawai</b><small>{{ $recipients->count() }} orang akan menerima pesan</small></button>
                            @foreach($recipients as $recipient)
                                <button type="button" role="option" data-value="{{ $recipient->id }}" data-search="{{ Str::lower($recipient->name.' '.$recipient->employee_id.' '.$recipient->department.' '.$recipient->position) }}"><b>{{ $recipient->name }}</b><small>{{ $recipient->employee_id }}{{ $recipient->department ? ' · '.$recipient->department : '' }}{{ $recipient->position ? ' · '.$recipient->position : '' }}</small></button>
                            @endforeach
                            <div class="employee-no-result" hidden>Tidak ada pegawai yang cocok.</div>
                        </div>
                    </div>
                    <small id="employee-search-result" class="search-result">Ketik lalu pilih pegawai dari hasil pencarian.</small>
                </div>
            @else<div class="message-recipient"><span>A</span><div><strong>{{ $administrator?->name ?? 'Administrator' }}</strong><small>Administrator sistem</small></div></div>@endif
            <label>Subjek<input name="subject" maxlength="150" value="{{ old('subject') }}" placeholder="Subjek pesan" required></label><label>Isi pesan<textarea name="body" rows="6" maxlength="3000" placeholder="Tuliskan pesan Anda..." required>{{ old('body') }}</textarea></label><button class="btn primary full" type="submit" @disabled(!auth()->user()->is_admin && !$administrator)>Kirim Pesan →</button>
        </form>
    </section>
    <section class="panel inbox-panel"><div class="panel-head"><div><span class="eyebrow">KOTAK PESAN</span><h3>Riwayat komunikasi</h3></div></div><div class="message-list">
        @forelse($messages as $item)<article class="message-item {{ $item->recipient_id===auth()->id()?'incoming':'outgoing' }}"><div class="message-meta"><span class="message-avatar">{{ strtoupper(substr($item->sender->name,0,1)) }}</span><div><strong>{{ $item->sender_id===auth()->id() ? 'Anda → '.$item->recipient->name : $item->sender->name }}</strong><small>{{ $item->created_at->format('d M Y H:i') }}</small></div><span class="message-direction">{{ $item->recipient_id===auth()->id()?'Masuk':($item->read_at?'Dibaca':'Terkirim') }}</span></div><h4>{{ $item->subject }}</h4><p>{{ $item->body }}</p>@if(auth()->user()->is_admin && $item->sender_id!==auth()->id())<a href="{{ route('messages.index',['recipient_id'=>$item->sender_id]) }}">Balas pegawai →</a>@endif</article>
        @empty<div class="empty-state">Belum ada pesan.</div>@endforelse
    </div><div class="pagination">{{ $messages->links() }}</div></section>
</div>
@endsection
@if(auth()->user()->is_admin)
@push('scripts')
<script>
(() => {
    const search = document.getElementById('employee-search');
    const recipient = document.getElementById('recipient-id');
    const optionsBox = document.getElementById('employee-options');
    const result = document.getElementById('employee-search-result');
    const form = search?.closest('form');
    if (!search || !recipient || !optionsBox) return;

    const options = [...optionsBox.querySelectorAll('[role="option"]')];
    const noResult = optionsBox.querySelector('.employee-no-result');
    const open = () => { optionsBox.hidden = false; search.setAttribute('aria-expanded', 'true'); };
    const close = () => { optionsBox.hidden = true; search.setAttribute('aria-expanded', 'false'); };
    const filter = () => {
        const term = search.value.trim().toLocaleLowerCase('id-ID');
        let visible = 0;
        options.forEach(option => {
            const matches = !term || option.dataset.search.includes(term);
            option.hidden = !matches;
            if (matches) visible++;
        });
        noResult.hidden = visible > 0;
        result.textContent = term ? `${visible} pilihan ditemukan` : `${options.length - 1} pegawai tersedia`;
        open();
    };

    options.forEach(option => option.addEventListener('click', () => {
        recipient.value = option.dataset.value;
        search.value = option.querySelector('b').textContent.replace('📣 ', '');
        result.textContent = option.dataset.value === 'all' ? 'Pesan akan dikirim kepada semua pegawai.' : `Terpilih: ${option.querySelector('b').textContent}`;
        options.forEach(item => item.classList.toggle('selected', item === option));
        close();
    }));
    search.addEventListener('focus', filter);
    search.addEventListener('input', () => { recipient.value = ''; filter(); });
    search.addEventListener('keydown', event => { if (event.key === 'Escape') close(); });
    document.addEventListener('click', event => { if (!event.target.closest('.employee-combobox')) close(); });
    form?.addEventListener('submit', event => {
        if (!recipient.value) {
            event.preventDefault();
            result.textContent = 'Pilih salah satu pegawai atau Semua pegawai.';
            result.classList.add('error-text');
            filter();
            search.focus();
        }
    });

    const selected = options.find(option => option.dataset.value === recipient.value);
    if (selected) selected.click();
})();
</script>
@endpush
@endif
