<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Layar Antrean</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: Arial, sans-serif; background: #0f2a4a; color: #fff; }
        header { display: flex; justify-content: space-between; align-items: center; padding: 16px 32px; background: #0a1f38; }
        header h1 { margin: 0; font-size: 28px; }
        #jam { font-size: 28px; font-weight: bold; }
        #grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(380px, 1fr)); gap: 20px; padding: 24px 32px; }
        .poli { background: #163b64; border-radius: 14px; padding: 20px; }
        .poli h2 { margin: 0 0 10px; font-size: 24px; color: #9fd0ff; }
        .label { font-size: 16px; color: #b8cde6; }
        .nomor { font-size: 96px; font-weight: bold; line-height: 1.1; color: #ffe066; }
        .nama { font-size: 26px; margin-bottom: 10px; }
        .baru { animation: kedip 1s ease-in-out 5; }
        @keyframes kedip { 50% { opacity: .2; } }
        .berikut span { display: inline-block; background: #0a1f38; border-radius: 6px; padding: 6px 12px; margin: 4px 4px 0 0; font-size: 22px; }
        .kosong { color: #7f9cbf; font-size: 22px; }
        footer { position: fixed; bottom: 0; width: 100%; text-align: center; padding: 8px; font-size: 14px; color: #7f9cbf; }
        #mulai { position: fixed; inset: 0; background: rgba(0,0,0,.8); display: flex; align-items: center; justify-content: center; font-size: 28px; cursor: pointer; }
    </style>
</head>
<body>
    <header>
        <h1>{{ $header->satu ?? 'KLINIK' }}</h1>
        <div id="jam"></div>
    </header>
    <div id="grid"></div>
    <footer>Nomor antrean dipanggil sesuai urutan. Terima kasih atas kesabaran Anda.</footer>
    <div id="mulai">Klik di mana saja untuk mengaktifkan suara panggilan</div>

    <script>
        (function () {
            const url = @json(route('inventory.antrean.display-data', ['poli' => $idPoli]));
            const terakhir = {};
            let suara = false;
            const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

            document.getElementById('mulai').addEventListener('click', e => { suara = true; e.currentTarget.remove(); });

            function ucap(kode, poli) {
                if (!suara || !('speechSynthesis' in window)) return;
                const [huruf, angka] = kode.split('-');
                const u = new SpeechSynthesisUtterance(`Nomor antrean ${huruf} ${parseInt(angka, 10)}, silakan menuju ${poli}`);
                u.lang = 'id-ID';
                u.rate = 0.9;
                speechSynthesis.speak(u);
            }

            async function muat() {
                try {
                    const data = await fetch(url, { headers: { 'Accept': 'application/json' } }).then(r => r.json());
                    document.getElementById('grid').innerHTML = data.map(p => {
                        const d = p.dipanggil;
                        const baru = d && terakhir[p.poli] !== d.kode + d.waktu;
                        if (baru) { terakhir[p.poli] = d.kode + d.waktu; ucap(d.kode, p.poli); }
                        return `<div class="poli">
                            <h2>${esc(p.poli)}</h2>
                            <div class="label">DIPANGGIL</div>
                            ${d ? `<div class="nomor ${baru ? 'baru' : ''}">${esc(d.kode)}</div><div class="nama">${esc(d.nama)}</div>`
                                : '<div class="nomor kosong">—</div><div class="nama">&nbsp;</div>'}
                            <div class="label">Sedang diperiksa: <b>${esc(p.diperiksa || '-')}</b> &middot; Menunggu: <b>${p.menunggu}</b></div>
                            <div class="berikut">${p.berikut.length ? p.berikut.map(k => `<span>${esc(k)}</span>`).join('') : '<span class="kosong">tidak ada antrean</span>'}</div>
                        </div>`;
                    }).join('');
                } catch (e) { /* koneksi putus sesaat, coba lagi berikutnya */ }
            }

            setInterval(() => {
                document.getElementById('jam').textContent = new Date().toLocaleString('id-ID', { weekday: 'long', day: '2-digit', month: 'long', hour: '2-digit', minute: '2-digit', second: '2-digit' });
            }, 1000);
            muat();
            setInterval(muat, 4000);
        })();
    </script>
</body>
</html>
