<dialog id="employee-more-menu" class="employee-mobile-menu" aria-labelledby="employee-more-title">
    <div class="employee-mobile-menu-head"><div><span class="eyebrow">NAVIGASI PEGAWAI</span><h2 id="employee-more-title">Semua menu</h2></div><button type="button" class="employee-mobile-menu-close" aria-label="Tutup menu" autofocus><svg aria-hidden="true" viewBox="0 0 24 24"><path d="m6 6 12 12M18 6 6 18"/></svg></button></div>
    <nav aria-label="Semua menu pegawai" class="employee-mobile-menu-links">
        @include('layouts.partials.employee-navigation')
    </nav>
    <form method="post" action="{{ route('logout') }}" class="employee-mobile-menu-logout">@csrf<button type="submit"><svg aria-hidden="true"><use href="#i-logout"/></svg>Keluar dari akun</button></form>
</dialog>
