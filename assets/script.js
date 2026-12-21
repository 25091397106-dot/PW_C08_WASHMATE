// Mengubah angka menjadi format rupiah
const rupiah = value =>
    'Rp' + Math.round(value).toLocaleString('id-ID');


// Mengatur navigasi pada tampilan mobile
const menu = document.querySelector('.menu-toggle');

menu?.addEventListener('click', () => {
    const nav = document.querySelector('.site-nav');
    const open = nav.classList.toggle('open');

    menu.setAttribute('aria-expanded', String(open));
});


// Menghitung estimasi biaya laundry
function updateEstimate(form) {
    const rate = Number(
        form.elements.layanan.selectedOptions[0]?.dataset.rate || 0
    );

    const weight = Number(form.elements.berat.value);
    const pickup = form.elements.jemput.checked;
    const address = form.querySelector('#bagian-alamat');

    // Menampilkan kolom alamat apabila memilih antar-jemput
    if (address) {
        address.hidden = !pickup;
        form.elements.alamat.required = pickup;
    }

    const total = rate && weight > 0
        ? rate * weight + (pickup ? 5000 : 0)
        : 0;

    form.querySelector('[data-estimate]').textContent = rupiah(total);
}


// Memperbarui estimasi biaya secara otomatis
for (const id of ['kalkulator', 'form-pesanan']) {
    const form = document.getElementById(id);

    if (!form) continue;

    form.addEventListener('input', () => updateEstimate(form));
    form.addEventListener('change', () => updateEstimate(form));

    updateEstimate(form);
}


// Memproses kalkulator biaya
document.getElementById('kalkulator')?.addEventListener('submit', e => {
    e.preventDefault();

    updateEstimate(e.target);
});


// Membuat elemen HTML secara dinamis
function el(tag, text, cls) {
    const node = document.createElement(tag);

    if (text !== undefined) {
        node.textContent = text;
    }

    if (cls) {
        node.className = cls;
    }

    return node;
}


// Memproses pemesanan laundry
document.getElementById('form-pesanan')?.addEventListener(
    'submit',
    async e => {

        e.preventDefault();

        const form = e.target;
        const btn = form.querySelector('button[type=submit]');
        const msg = form.querySelector('[data-message]');
        const out = document.getElementById('hasil-pesanan');

        btn.disabled = true;
        msg.textContent = 'Menyimpan pesanan…';
        out.hidden = true;

        try {

            // Mengirim data pesanan ke server
            const res = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form)
            });

            const data = await res.json();

            if (!res.ok || !data.berhasil) {
                throw Error(
                    data.pesan || 'Pesanan tidak dapat dibuat.'
                );
            }

            // Menampilkan informasi pesanan
            out.replaceChildren(
                el('h2', 'Pesanan berhasil dibuat!'),
                el('p', 'Simpan kode pesanan ini:'),
                el('strong', data.kode, 'order-code'),
                el('p', 'Estimasi biaya: ' + rupiah(data.total))
            );

            // Menampilkan QRIS simulasi
            if (data.pembayaran === 'qris') {
                const qr = el('img');

                qr.className = 'qr-image';
                qr.alt = 'QR simulasi';

                qr.src =
                    'https://api.qrserver.com/v1/create-qr-code/?size=180x180&data='
                    + encodeURIComponent(
                        'WASHMATE SIMULASI | '
                        + data.kode
                        + ' | '
                        + data.total
                    );

                qr.addEventListener('error', () => {
                    qr.replaceWith(
                        el(
                            'p',
                            'Gambar QR membutuhkan koneksi internet.',
                            'muted'
                        )
                    );
                });

                out.append(
                    qr,
                    el(
                        'p',
                        'QRIS simulasi — bukan untuk pembayaran asli. Status pembayaran belum lunas.',
                        'muted'
                    )
                );
            }

            // Tombol salin kode pesanan
            const copy = el(
                'button',
                'Salin kode',
                'btn btn-outline'
            );

            copy.type = 'button';

            copy.onclick = async () => {
                try {
                    await navigator.clipboard.writeText(data.kode);

                    copy.textContent = 'Tersalin';

                } catch {
                    copy.textContent = 'Salin kode secara manual';
                }
            };

            // Tombol untuk menuju halaman cek status
            const track = el('a', 'Cek status', 'btn');

            track.href =
                '?page=status&kode='
                + encodeURIComponent(data.kode);

            const actions = el('div', undefined, 'actions');

            actions.append(copy, track);
            out.append(actions);

            // Mengembalikan formulir ke kondisi awal
            msg.textContent = '';
            out.hidden = false;

            form.reset();
            updateEstimate(form);

            out.scrollIntoView({
                behavior: 'smooth',
                block: 'nearest'
            });

        } catch (err) {

            // Menampilkan kesalahan pemesanan
            msg.textContent = err instanceof SyntaxError
                ? 'Server belum siap. Periksa PHP dan database.'
                : err.message;

            msg.className = 'error';

        } finally {
            btn.disabled = false;
        }
    }
);


// Memproses pengecekan status laundry
document.getElementById('cek-status')?.addEventListener(
    'submit',
    async e => {

        e.preventDefault();

        const form = e.target;
        const out = document.getElementById('hasil-status');
        const btn = form.querySelector('button');

        out.hidden = false;
        out.textContent = 'Mencari pesanan…';

        btn.disabled = true;

        try {

            // Mengambil data status pesanan dari server
            const res = await fetch(
                'cek_status.php?kode='
                + encodeURIComponent(
                    form.elements.kode.value.trim()
                )
            );

            const data = await res.json();

            if (!res.ok || !data.berhasil) {
                throw Error(
                    data.pesan || 'Pesanan tidak ditemukan.'
                );
            }

            // Menampilkan detail pesanan
            out.replaceChildren(
                el('h2', data.pesanan.kode_pesanan),
                el(
                    'p',
                    data.pesanan.layanan
                    + ' · '
                    + data.pesanan.status
                )
            );

            // Menentukan posisi tahapan laundry
            const pos = data.tahapan.indexOf(
                data.pesanan.status
            );

            const list = el('ol', undefined, 'timeline');

            // Menampilkan tahapan status laundry
            data.tahapan.forEach((step, i) => {
                const item = el(
                    'li',
                    undefined,
                    i <= pos ? 'done' : ''
                );

                item.append(
                    el(
                        'span',
                        i <= pos ? '✓' : String(i + 1),
                        'step-dot'
                    ),
                    el('span', step)
                );

                list.append(item);
            });

            out.append(list);

        } catch (err) {

            // Menampilkan kesalahan pengecekan status
            out.textContent = err instanceof SyntaxError
                ? 'Server belum siap. Periksa PHP dan database.'
                : err.message;

        } finally {
            btn.disabled = false;
        }
    }
);