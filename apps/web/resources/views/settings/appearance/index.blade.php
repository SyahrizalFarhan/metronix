<x-app-layout>
    <div class="theme-page"
         x-data="{
             message: '', timer: null,
             notify(text) { this.message = text; clearTimeout(this.timer); this.timer = setTimeout(() => this.message = '', 3200); },
         }">

        <div class="theme-pghead">
            <div>
                <div class="t-xs text-body-secondary">Sistem / Pengaturan / Tampilan</div>
                <h1 class="theme-title">Tampilan</h1>
                <div class="text-body-secondary mt-1">Pilih warna tema dan mode tampilan. Perubahan langsung diterapkan dan tersimpan.</div>
            </div>
            <button type="button" class="btn btn-outline-secondary"
                    @click="$store.theme.reset(); notify('Tampilan dikembalikan ke bawaan.')">
                Atur ulang ke bawaan
            </button>
        </div>

        {{-- Warna tema. Palet baru: tambah entri di sini + satu baris di theme.css --}}
        <section class="card">
            <div class="theme-head">
                <h2 id="theme-palette">Warna tema</h2>
                <div class="text-body-secondary">Dipakai di tombol, menu aktif, grafik, dan elemen aksen.</div>
            </div>

            <div class="theme-grid" role="radiogroup" aria-labelledby="theme-palette"
                 @change="$store.theme.set({ palette: $event.target.value }); notify($event.target.dataset.notice)">
                @foreach ([
                    'biru'   => ['Biru',   'Netral dan profesional'],
                    'tosca'  => ['Tosca',  'Segar dan tenang'],
                    'ungu'   => ['Ungu',   'Modern dan kreatif'],
                    'oranye' => ['Oranye', 'Hangat dan energik'],
                ] as $key => [$label, $description])
                    <label class="theme-option theme-option--pal" data-palette="{{ $key }}">
                        <input type="radio" name="palette" value="{{ $key }}"
                               data-notice="Warna tema {{ $label }} diterapkan."
                               :checked="$store.theme.palette === $el.value">

                        <div class="theme-thumb" aria-hidden="true">
                            <div class="theme-thumb-side"><i></i><i></i><i></i></div>
                            <div class="theme-thumb-main">
                                <div class="theme-thumb-tags"><b></b><b></b></div>
                                <svg viewBox="0 0 60 20" width="100%" height="20">
                                    <polyline points="0,15 12,11 24,13 36,6 48,8 60,2" fill="none" stroke="currentColor"
                                              stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </div>
                        </div>

                        <div class="theme-optx">
                            <div>
                                <div class="t-md fw-semibold">{{ $label }}</div>
                                <div class="t-xs text-body-secondary">{{ $description }}</div>
                            </div>
                            <span class="theme-sw" aria-hidden="true"><i></i><i></i><i></i></span>
                        </div>

                        <span class="theme-check" aria-hidden="true"><i data-feather="check"></i></span>
                    </label>
                @endforeach
            </div>
        </section>

        {{-- Mode tampilan --}}
        <section class="card">
            <div class="theme-head">
                <h2 id="theme-mode">Mode tampilan</h2>
                <div class="text-body-secondary">Berlaku untuk semua warna tema.</div>
            </div>

            <div class="theme-grid theme-grid--mode" role="radiogroup" aria-labelledby="theme-mode"
                 @change="$store.theme.set({ mode: $event.target.value }); notify($event.target.dataset.notice)">
                @foreach ([
                    'light'  => ['Terang',       'Latar putih, nyaman di siang hari',       'sun'],
                    'dark'   => ['Gelap',        'Latar gelap, hemat mata di malam hari',   'moon'],
                    'system' => ['Ikuti sistem', 'Otomatis mengikuti pengaturan perangkat', 'settings'],
                ] as $key => [$label, $description, $icon])
                    <label class="theme-option theme-option--mode">
                        <input type="radio" name="mode" value="{{ $key }}"
                               data-notice="Mode {{ $label }} diterapkan."
                               :checked="$store.theme.mode === $el.value">

                        <span class="theme-mi" aria-hidden="true"><i data-feather="{{ $icon }}"></i></span>
                        <div>
                            <div class="t-md fw-semibold">{{ $label }}</div>
                            <div class="t-xs text-body-secondary">{{ $description }}</div>
                        </div>
                    </label>
                @endforeach
            </div>
        </section>

        {{-- Pratinjau langsung --}}
        <section class="card">
            <div class="theme-head">
                <h2>Pratinjau langsung</h2>
                <div class="text-body-secondary">Komponen ikut berubah saat Anda memilih tema.</div>
            </div>

            <div class="theme-pv">
                <div class="card">
                    <div class="d-flex justify-content-between align-items-center">
                        <div class="theme-tile">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12V7a2 2 0 0 0-2-2H5a2 2 0 0 0 0 4h16v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7"/></svg>
                        </div>
                        <span class="t-xs fw-semibold theme-delta--up">▲ 4,2%</span>
                    </div>
                    <div class="theme-amount">Rp 8.450.000</div>
                    <div class="fw-medium">Saldo</div>
                    <div class="t-xs text-body-secondary d-flex justify-content-between mt-3 mb-2">
                        <span>Perubahan</span><b class="fw-semibold text-body">+Rp 340.000</b>
                    </div>
                    <div class="theme-bar" role="img" aria-label="Progres 62 persen"><div style="width: 62%"></div></div>
                </div>

                <div class="card">
                    <div class="fw-semibold mb-3">Komponen dan tombol</div>
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <span class="theme-tag theme-tag--ok">Aman</span>
                        <span class="theme-tag theme-tag--warn">Segera ganti</span>
                        <span class="theme-tag theme-tag--bad">Perlu ganti</span>
                        <span class="theme-tag theme-tag--pri">Online</span>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-primary">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                            Catat transaksi
                        </button>
                        <button type="button" class="btn btn-outline-secondary">Ekspor</button>
                    </div>
                </div>
            </div>
        </section>

        {{-- Pengumuman untuk pembaca layar + toast visual --}}
        <div class="visually-hidden" role="status" aria-live="polite" x-text="message"></div>
        <div class="theme-toast" aria-hidden="true" x-show="message" x-cloak x-transition.opacity x-text="message"></div>
    </div>
</x-app-layout>