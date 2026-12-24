import { api, badge, esc, errorBox, loading } from '../lib/ui';

/* Status Laporan: daftar laporan milik user dari GET /api/laporan-saya. */
export async function initStatus(root) {
    const list = root.querySelector('[data-status-list]');
    loading(list);
    list.addEventListener('submit', (e) => {
        if (e.target.matches('[data-hapus]') && !confirm('Hapus laporan ini?')) e.preventDefault();
    });

    try {
        const { data } = await api(root.dataset.endpoint);
        list.removeAttribute('aria-busy');
        list.innerHTML = data.length
            ? `<ul class="divide-y divide-neutral-200">${data.map((r) => `
<li class="flex flex-wrap items-center justify-between gap-3 py-4">
    <div>
        <p class="font-semibold">${r.status === 'terverifikasi' || r.status === 'dikembalikan'
            ? `<a href="${esc(r.url)}" class="hover:underline">${esc(r.nama)}</a>` : esc(r.nama)}</p>
        <p class="text-xs">${esc(r.tanggal_label)} · ${esc(r.lokasi)}</p>
        ${r.alasan_penolakan ? `<p class="mt-1 text-xs text-red-700">Alasan penolakan: ${esc(r.alasan_penolakan)}</p>` : ''}
    </div>
    <div class="flex items-center gap-2">${badge(r.jenis)}${badge(r.status)}${r.bisa_ubah ? `
        <a href="${esc(r.edit_url)}" class="text-sm font-semibold text-brand hover:underline">Edit</a>
        <form method="POST" action="${esc(r.hapus_url)}" data-hapus>
            <input type="hidden" name="_token" value="${esc(document.querySelector('meta[name=csrf-token]').content)}">
            <input type="hidden" name="_method" value="DELETE">
            <button class="text-sm font-semibold text-red-600 hover:underline">Hapus</button>
        </form>` : ''}</div>
</li>`).join('')}</ul>`
            : `<p class="py-8 text-center text-sm">Belum ada laporan. <a href="${esc(root.dataset.createUrl)}" class="font-bold underline">Buat laporan</a></p>`;
    } catch (e) {
        errorBox(list, e.message);
    }
}
