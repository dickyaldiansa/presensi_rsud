            <div class="nav-group"><span class="nav-group-title">Presensi</span>
                <a class="{{ request()->routeIs('dashboard') ? 'active' : '' }}" data-label="Ringkasan" href="{{ route('dashboard') }}"><svg><use href="#i-home"/></svg><span>Ringkasan</span></a>
                <a class="nav-primary-action {{ request()->routeIs('attendance.create') ? 'active' : '' }}" data-label="Ambil Presensi" href="{{ route('attendance.create') }}"><svg><use href="#i-camera"/></svg><span>Ambil Presensi</span></a>
                <a class="{{ request()->routeIs('attendance.history*') ? 'active' : '' }}" data-label="Riwayat Presensi" href="{{ route('attendance.history') }}"><svg><use href="#i-history"/></svg><span>Riwayat Presensi</span></a>
                <a class="{{ request()->routeIs('lkh.*') ? 'active' : '' }}" data-label="LKH" href="{{ route('lkh.index') }}"><svg><use href="#i-document"/></svg><span>LKH</span></a>
                <a class="{{ request()->routeIs('payroll.*') ? 'active' : '' }}" data-label="Slip Gaji" href="{{ route('payroll.index') }}"><svg><use href="#i-wallet"/></svg><span>Slip Gaji</span></a>
                <a class="{{ request()->routeIs('leave-requests.*') ? 'active' : '' }}" data-label="Cuti & Izin" href="{{ route('leave-requests.index') }}"><svg><use href="#i-calendar"/></svg><span>Cuti & Izin</span></a>
                <a class="{{ request()->routeIs('attendance-corrections.*') ? 'active' : '' }}" data-label="Koreksi Presensi" href="{{ route('attendance-corrections.index') }}"><svg><use href="#i-history"/></svg><span>Koreksi Presensi</span></a>
                <a class="{{ request()->routeIs('messages.*') ? 'active' : '' }}" data-label="Pesan" href="{{ route('messages.index') }}"><svg><use href="#i-mail"/></svg><span>Pesan</span>@if($unreadMessageCount)<b class="nav-count">{{ $unreadMessageCount }}</b>@endif</a>
            </div>
            <div class="nav-group"><span class="nav-group-title">Akun</span>
                <a class="{{ request()->routeIs('biodata.*') ? 'active' : '' }}" data-label="Biodata & Berkas" href="{{ route('biodata.edit') }}"><svg><use href="#i-document"/></svg><span>Biodata &amp; Berkas</span></a>
                <a class="{{ request()->routeIs('profile.*') ? 'active' : '' }}" data-label="{{ $institution->verify_face ? 'Profil & Foto Wajah' : 'Profil Saya' }}" href="{{ route('profile.edit') }}"><svg><use href="#i-user"/></svg><span>{{ $institution->verify_face ? 'Profil & Foto Wajah' : 'Profil Saya' }}</span></a>
                <a class="{{ request()->routeIs('security.*') ? 'active' : '' }}" data-label="Keamanan Akun" href="{{ route('security.index') }}"><svg><use href="#i-shield"/></svg><span>Keamanan Akun</span></a>
            </div>
