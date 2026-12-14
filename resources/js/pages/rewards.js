import { el, button, icon } from '../components/ui.js';
import { number, date, remotePanel, hashLink, table, empty } from '../components/data.js';
import { inputField, checkField, mutationForm } from '../components/forms.js';
import { showToast } from '../components/toast.js';
import { navigate } from '../routing/history.js';

const typeLabels = { voucher: 'Voucher', discount: 'Diskon', gift: 'Hadiah' };
const claimLabels = { pending_verification: 'Menunggu verifikasi', issued: 'Disetujui', fulfilled: 'Selesai', rejected: 'Ditolak', cancelled: 'Dibatalkan', expired: 'Kedaluwarsa', reversed: 'Dikembalikan' };
const claimTones = { pending_verification: 'pending', issued: 'info', fulfilled: 'approved', rejected: 'error',
    expired: 'revision', cancelled: 'muted', reversed: 'todo' };
const voucherLabels = { available: 'Tersedia', used: 'Terpakai', expired: 'Kedaluwarsa' };
const voucherTones = { available: 'approved', used: 'todo' };
const apiMessages = {
    'Insufficient points.': 'Poin belum cukup untuk menukar reward ini.',
    'Reward is unavailable.': 'Reward sedang tidak tersedia atau stok habis.',
    'The reward quota is reached.': 'Kuota penukaran reward ini sudah tercapai.',
    'Reward eligibility is not met.': 'Reward ini belum dapat ditukar pada hari program Anda.',
    'Claim has expired.': 'Klaim sudah kedaluwarsa.',
    'Voucher is unavailable.': 'Voucher sudah dipakai, kedaluwarsa, atau tidak dapat digunakan.',
};
const offsets = { 'Asia/Jakarta': '+07:00', 'Asia/Makassar': '+08:00', 'Asia/Jayapura': '+09:00', UTC: '+00:00' };

// shortcut: a fixed set of sample catalog photos (design/asset), picked by keyword and varied by id. Swap for
// per-reward uploads (an image column + admin upload) once the catalog has real product photography.
function pick(options, seed) {
    let hash = 0;
    for (const char of String(seed ?? '')) hash = (hash * 31 + char.charCodeAt(0)) >>> 0;
    return options[hash % options.length];
}
function rewardImage(name) {
    const text = (name ?? '').toLowerCase();
    if (/tumbler/.test(text)) return `/images/rewards/${pick(['tumbler-1', 'tumbler-2'], name)}.webp`;
    if (/tote|totebag|merchandise|paket/.test(text)) return `/images/rewards/${pick(['totebag-1', 'totebag-2'], name)}.webp`;
    return '/images/rewards/voucher.webp';
}
// Prefer the admin-uploaded catalog photo; fall back to a sample image for older rewards with none.
const rewardPicture = (reward) => reward?.image_url || rewardImage(reward?.name);

const pill = (label, tone = 'todo') => el('span', { class: `status status--${tone}` }, label);
const pageOf = (params, key) => Math.max(1, Number(params.get(key)) || 1);
const failure = (error) => showToast(error.committed ? 'Perubahan telah diproses. Muat ulang halaman.' : apiMessages[error.message] ?? error.message, 'error');

// A closed feature (HTTP 503) keeps showing the Coming Soon card instead of an error.
const guarded = (load) => async (...args) => {
    try { return await load(...args); } catch (error) { if (error.status === 503) return null; throw error; }
};

export function rewardCard(reward) {
    return el('article', { class: 'reward-card' },
        el('span', { class: 'entry-icon' }, icon('rewards')),
        el('div', { class: 'stack' },
            el('h3', {}, reward?.title ?? 'Katalog segera hadir'),
            el('p', {}, reward?.description ?? 'Hadiah akan ditampilkan di sini saat katalog dibuka.')),
        pill('Coming Soon'));
}

export function voucherCard() {
    return el('article', { class: 'reward-card' },
        el('span', { class: 'entry-icon' }, icon('rewards')),
        el('div', { class: 'stack' }, el('h3', {}, 'Voucher segera hadir'),
            el('p', {}, 'Voucher milik Anda akan tampil di sini saat fitur dibuka.')),
        pill('Coming Soon'));
}

function ask({ title, message, fields = [], confirmLabel = 'Lanjutkan' }) {
    return new Promise((resolve) => {
        const dialog = el('dialog', { class: 'auth-dialog kol-confirm-dialog', 'aria-label': title });
        const done = (value) => { dialog.close(); dialog.remove(); resolve(value); };
        const form = el('form', { class: 'feature-form', onSubmit: (event) => {
            event.preventDefault();
            if (form.reportValidity()) done(Object.fromEntries(fields.map(({ name, input }) => [name, input.value.trim()])));
        } }, fields.map(({ node }) => node),
        el('div', { class: 'state-actions' }, button('Batal', () => done(null), 'secondary'), el('button', { type: 'submit', class: 'button button--primary' }, confirmLabel)));
        dialog.append(el('h2', {}, title), message ? el('p', {}, message) : null, form);
        dialog.addEventListener('cancel', (event) => { event.preventDefault(); done(null); });
        document.body.append(dialog);
        dialog.showModal();
    });
}

const reasonField = (value = '') => inputField('reason', 'Alasan', { value, maxlength: 1000, placeholder: 'Tulis alasan singkat' });

function pager(result, path, params, pageKey, noun) {
    const page = pageOf(params, pageKey);
    const nav = el('nav', { class: 'kol-pagination', 'aria-label': `Halaman ${noun}` },
        el('p', {}, result.data.length ? `Halaman ${number(page)} · ${number(result.data.length)} ${noun}` : `Belum ada ${noun}`));
    for (const [key, label] of [['prev_page_url', 'Sebelumnya'], ['next_page_url', 'Berikutnya']]) {
        if (result[key]) nav.append(hashLink(label, path, { ...Object.fromEntries(params), [pageKey]: new URL(result[key], location.origin).searchParams.get('page') }));
    }
    return nav;
}

/* ---------- Member KOL ---------- */

// A plain <a href>, like routeLink/hashLink build, but with its own class instead of the button look.
const tileLink = (path, params, className, ...children) => el('a', { href: `${path}?${new URLSearchParams(params)}`, class: className }, children);

export function catalogTile(reward, membershipId) {
    const left = reward.stock - reward.stock_reserved;
    return tileLink('/member/rewards', { membership: membershipId, reward: reward.id }, 'reward-tile',
        el('span', { class: 'reward-tile-media' },
            el('img', { src: rewardPicture(reward), alt: '', loading: 'lazy', width: 320, height: 240 }),
            el('span', { class: 'reward-tile-badge', 'aria-hidden': 'true' }, icon('rewards'))),
        el('span', { class: 'reward-tile-body' },
            el('span', { class: 'reward-tile-brand' }, typeLabels[reward.reward_type]),
            el('span', { class: 'reward-tile-title' }, reward.name),
            el('span', { class: 'reward-tile-points' }, el('b', {}, number(reward.point_cost)), ' Poin'),
            el('span', { class: 'reward-tile-stock' }, left > 0 ? `Sisa ${number(left)}` : 'Stok habis')));
}

function catalogView({ api, signal, base, params, selected }) {
    return remotePanel(guarded(() => api.request(`${base}/rewards?page=${pageOf(params, 'reward_page')}`, { signal })), (result) => {
        if (!result) return rewardCard();
        return el('div', { class: 'stack reward-section' }, el('h2', { class: 'reward-section-heading' }, 'Semua Reward'),
            result.data.length ? el('div', { class: 'reward-grid' }, result.data.map((reward) => catalogTile(reward, selected.id)))
                : empty('Belum ada reward yang bisa ditukar saat ini.'),
            pager(result, '/member/rewards', params, 'reward_page', 'reward'));
    }, signal);
}

// Home page teaser (reference: "Rewards Preview"): a horizontal strip of the first few rewards, with
// its own "See All >" link to the full catalog. Reuses catalogTile; the 1:1 crop is a CSS override.
export function rewardsPreview({ api, base, signal, selected }) {
    return remotePanel(guarded(() => api.request(`${base}/rewards?page=1`, { signal })), (result) => {
        if (!result || !result.data.length) return null;
        return el('section', { class: 'panel stack' },
            el('div', { class: 'home-section-head' }, el('h2', {}, 'Rewards'), hashLink('See All ›', '/member/rewards', { membership: selected.id })),
            el('div', { class: 'reward-preview-row' }, result.data.slice(0, 8).map((reward) => catalogTile(reward, selected.id))));
    }, signal);
}

// A routed page (not a modal), per the reference: full-bleed photo, Info/How to Use/T&C tabs, Redeem pinned below.
function rewardDetail({ api, signal, base, params, selected, refresh }) {
    const rewardId = params.get('reward');
    const back = hashLink([icon('arrow-left'), 'Kembali ke Reward'], '/member/rewards', { membership: selected.id });
    back.className = 'reward-detail-back-link';
    return remotePanel(() => api.request(`${base}/rewards/${rewardId}`, { signal }), ({ data: reward }) => {
        const left = reward.stock - reward.stock_reserved;
        const tabs = { info: ['Info', reward.info], how_to_use: ['How to Use', reward.how_to_use], terms: ['T&C', reward.terms] };
        const activeTab = Object.hasOwn(tabs, params.get('reward_tab')) ? params.get('reward_tab') : 'info';
        const tabNav = el('nav', { class: 'reward-detail-tabs', 'aria-label': 'Info, cara pakai, dan syarat reward' },
            Object.entries(tabs).map(([key, [label]]) => {
                const link = hashLink(label, '/member/rewards', { membership: selected.id, reward: rewardId, reward_tab: key === 'info' ? '' : key });
                if (activeTab === key) link.setAttribute('aria-current', 'page');
                return link;
            }));
        const redeem = el('button', { type: 'button', class: 'button button--primary reward-detail-redeem' }, left > 0 ? 'Redeem' : 'Stok habis');
        redeem.disabled = left <= 0;
        redeem.addEventListener('click', async () => {
            redeem.disabled = true;
            redeem.textContent = 'Memproses…';
            try {
                await api.request(`${base}/reward-claims`, { method: 'POST', signal, body: { reward_id: reward.id, idempotency_key: crypto.randomUUID() } });
                showToast('Permintaan penukaran dikirim. Admin akan memverifikasinya.');
                refresh();
                navigate(`/member/rewards?${new URLSearchParams({ membership: selected.id })}`);
            } catch (error) {
                if (!signal?.aborted) failure(error);
                redeem.disabled = false;
                redeem.textContent = 'Redeem';
            }
        });
        return [back,
            el('div', { class: 'reward-detail-media' }, el('img', { src: rewardPicture(reward), alt: '', loading: 'lazy' })),
            el('div', { class: 'reward-detail-body' },
                el('p', { class: 'reward-detail-brand' }, 'HAI+'), el('h1', {}, reward.name),
                el('div', { class: 'reward-detail-row' },
                    el('p', { class: 'reward-detail-points' }, el('strong', {}, number(reward.point_cost)), ' Poin'),
                    el('p', { class: 'reward-detail-stock' }, left > 0 ? `Sisa ${number(left)}` : 'Stok habis')),
                tabNav, el('div', { class: 'reward-detail-tab-body preserve-lines' }, tabs[activeTab][1] || 'Belum ada informasi.')),
            redeem];
    }, signal);
}

function voucherView({ api, signal, base, params, selected }) {
    return remotePanel(guarded(() => api.request(`${base}/vouchers?page=${pageOf(params, 'voucher_page')}`, { signal })), (result) => {
        if (!result) return voucherCard();
        const timezone = selected?.program?.timezone;
        return el('div', { class: 'stack reward-section' }, el('h2', { class: 'reward-section-heading' }, 'Voucher Saya'),
            result.data.length ? el('div', { class: 'reward-grid' }, result.data.map((voucher) => {
                const copy = button('Salin kode', async () => {
                    try { await navigator.clipboard.writeText(voucher.code); showToast('Kode voucher disalin.'); } catch { showToast('Kode tidak dapat disalin. Salin manual.', 'error'); }
                }, 'secondary');
                copy.classList.add('reward-tile-action');
                return el('article', { class: 'reward-tile reward-tile--voucher' },
                    el('div', { class: 'reward-tile-media' },
                        el('img', { src: rewardImage(voucher.reward_name), alt: '', loading: 'lazy', width: 320, height: 240 }),
                        pill(voucherLabels[voucher.status], voucherTones[voucher.status] ?? 'error')),
                    el('div', { class: 'reward-tile-body' }, el('span', { class: 'reward-tile-title' }, voucher.reward_name),
                        el('code', { class: 'voucher-code' }, voucher.code),
                        el('span', { class: 'reward-tile-stock' }, voucher.status === 'used' ? `Dipakai ${date(voucher.used_at, timezone, true)}` : `Berlaku s.d. ${date(voucher.expires_at, timezone)}`),
                        voucher.status === 'available' ? copy : null));
            })) : empty('Belum ada voucher. Tukar reward untuk mendapatkannya.'),
            pager(result, '/member/rewards', params, 'voucher_page', 'voucher'));
    }, signal);
}

function historyView({ api, signal, base, params, selected, refresh }) {
    const cancel = async (claim) => {
        if (!await ask({ title: 'Batalkan penukaran?', message: `Penukaran ${claim.reward_name} dibatalkan dan ${number(claim.points_spent)} poin dikembalikan.`, confirmLabel: 'Ya, batalkan' })) return;
        try {
            await api.request(`${base}/reward-claims/${claim.id}/cancellation`, { method: 'POST', signal, body: { reason: 'Dibatalkan oleh member.' } });
            showToast('Penukaran dibatalkan. Poin dikembalikan.');
            refresh();
        } catch (error) { if (!signal?.aborted) failure(error); }
    };
    return remotePanel(guarded(() => api.request(`${base}/reward-claims?page=${pageOf(params, 'claim_page')}`, { signal })), (result) => {
        if (!result) return null;
        const timezone = selected?.program?.timezone;
        return el('div', { class: 'stack reward-section' }, el('h2', { class: 'reward-section-heading' }, 'Riwayat Penukaran'),
            result.data.length ? el('div', { class: 'reward-list' }, result.data.map((claim) => el('article', { class: 'reward-card reward-item' },
                el('span', { class: 'entry-icon' }, icon('wallet')),
                el('div', { class: 'stack' }, el('h3', {}, claim.reward_name),
                    el('p', { class: 'reward-meta' }, `${number(claim.points_spent)} poin · ${date(claim.claimed_at, timezone, true)}`)),
                el('div', { class: 'reward-buy' }, pill(claimLabels[claim.status], claimTones[claim.status] ?? 'error'),
                    claim.status === 'pending_verification' ? button('Batalkan', () => cancel(claim), 'secondary') : null))))
                : empty('Belum ada penukaran reward.'),
            pager(result, '/member/rewards', params, 'claim_page', 'penukaran'));
    }, signal);
}

export function memberRewardSections(context) {
    if (context.params.has('reward')) return rewardDetail(context);
    const views = { catalog: ['Katalog', catalogView], vouchers: ['Voucher', voucherView], history: ['Riwayat', historyView] };
    const active = Object.hasOwn(views, context.params.get('rtab')) ? context.params.get('rtab') : 'catalog';
    const nav = el('nav', { class: 'tabs reward-tabs', 'aria-label': 'Katalog, voucher, dan riwayat reward' }, Object.entries(views).map(([value, [label]]) => {
        const link = hashLink(label, '/member/rewards', { ...Object.fromEntries(context.params), rtab: value === 'catalog' ? '' : value });
        if (active === value) link.setAttribute('aria-current', 'page');
        return link;
    }));
    return [nav, views[active][1](context)];
}

/* ---------- Admin Operasional ---------- */

function rewardDialog({ api, signal, program, reward, onSaved }) {
    const zone = program.timezone ?? 'Asia/Jakarta';
    const day = (iso) => iso ? new Intl.DateTimeFormat('en-CA', { timeZone: zone }).format(new Date(iso)) : '';
    const text = (name, label, options) => inputField(name, label, options);
    const imageField = text('image', 'Gambar (PNG/JPG, maks 5 MB)', { type: 'file', required: false, accept: '.jpg,.jpeg,.png,image/jpeg,image/png' });
    const removeField = reward?.image_url ? checkField('remove_image', 'Hapus gambar saat ini', { checked: false }) : null;
    const preview = el('img', { class: 'reward-image-preview', src: reward?.image_url ?? '', alt: '', hidden: !reward?.image_url });
    imageField.node.append(preview);
    let previewUrl;
    imageField.input.addEventListener('change', () => {
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        const file = imageField.input.files[0];
        if (!file) return;
        previewUrl = URL.createObjectURL(file);
        preview.src = previewUrl;
        preview.hidden = false;
        if (removeField) removeField.input.checked = false;
    });
    removeField?.input.addEventListener('change', () => {
        if (removeField.input.checked) {
            imageField.input.value = '';
            preview.hidden = true;
        } else if (reward?.image_url) {
            preview.src = reward.image_url;
            preview.hidden = false;
        }
    });
    const fields = [
        text('name', 'Nama reward', { value: reward?.name, maxlength: 255 }),
        text('reward_type', 'Jenis', { value: reward?.reward_type ?? 'voucher', leadingIcon: 'rewards', options: Object.entries(typeLabels) }),
        imageField, ...(removeField ? [removeField] : []),
        text('point_cost', 'Harga poin', { type: 'number', min: 1, value: reward?.point_cost }),
        text('stock', 'Stok', { type: 'number', min: 0, value: reward?.stock ?? 10 }),
        text('per_member_quota', 'Kuota per KOL', { type: 'number', min: 1, value: reward?.per_member_quota ?? 1 }),
        text('minimum_program_day', 'Mulai hari program ke-', { type: 'number', min: 1, value: reward?.minimum_program_day ?? 1 }),
        text('voucher_valid_days', 'Masa berlaku voucher (hari)', { type: 'number', min: 1, max: 365, value: reward?.voucher_valid_days ?? 30 }),
        text('starts_on', 'Mulai tayang', { type: 'date', value: day(reward?.starts_at) || day(new Date().toISOString()) }),
        text('expires_on', 'Berakhir', { type: 'date', value: day(reward?.expires_at) }),
        text('info', 'Info', { type: 'textarea', required: false, value: reward?.info, maxlength: 5000 }),
        text('how_to_use', 'How to Use', { type: 'textarea', required: false, value: reward?.how_to_use, maxlength: 5000 }),
        text('terms', 'Syarat & Ketentuan (T&C)', { type: 'textarea', value: reward?.terms, maxlength: 5000 }),
        checkField('is_active', 'Tampilkan ke KOL', { checked: reward?.is_active ?? true }),
    ];
    const dialog = el('dialog', { class: 'auth-dialog reward-dialog', 'aria-label': reward ? 'Edit reward' : 'Tambah reward' });
    const close = () => dialog.close();
    const form = mutationForm({ api, signal, path: reward ? `/admin/rewards/${reward.id}` : '/admin/rewards', method: reward ? 'PUT' : 'POST',
        multipart: true, fields, label: reward ? 'Simpan perubahan' : 'Tambah reward', successMessage: reward ? 'Reward diperbarui.' : 'Reward ditambahkan.',
        body: (v) => ({ program_id: program.id, name: v.name, reward_type: v.reward_type, point_cost: Number(v.point_cost), stock: Number(v.stock),
            per_member_quota: Number(v.per_member_quota), minimum_program_day: Number(v.minimum_program_day), voucher_valid_days: Number(v.voucher_valid_days),
            starts_at: `${v.starts_on}T00:00:00${offsets[zone] ?? '+07:00'}`, expires_at: `${v.expires_on}T23:59:59${offsets[zone] ?? '+07:00'}`,
            info: v.info, how_to_use: v.how_to_use, terms: v.terms, is_active: v.is_active, fulfillment: 'manual',
            image: v.image, remove_image: v.remove_image ?? false,
            reason: reward ? 'Reward diperbarui oleh admin.' : 'Reward baru.' }),
        onSuccess: async () => { close(); await onSaved(); } });
    form.classList.add('reward-form');
    dialog.append(el('h2', {}, reward ? 'Edit reward' : 'Tambah reward'), form, button('Batal', close, 'secondary'));
    dialog.addEventListener('close', () => { if (previewUrl) URL.revokeObjectURL(previewUrl); dialog.remove(); });
    document.body.append(dialog);
    dialog.showModal();
}

function adminCatalog({ api, signal, program, onSaved }) {
    const archive = async (reward) => {
        const answer = await ask({ title: 'Arsipkan reward?', message: `${reward.name} tidak tampil lagi untuk KOL. Riwayat klaim dan voucher tetap tersimpan.`,
            fields: [reasonField('Reward diarsipkan.')], confirmLabel: 'Arsipkan' });
        if (!answer) return;
        try {
            await api.request(`/admin/rewards/${reward.id}`, { method: 'DELETE', signal, body: { reason: answer.reason } });
            showToast('Reward diarsipkan.');
            await onSaved();
        } catch (error) { if (!signal?.aborted) failure(error); }
    };
    return {
        noun: 'reward', statuses: [['', 'Semua status'], ['active', 'Aktif'], ['inactive', 'Nonaktif']],
        toolbar: button('Tambah Reward', () => rewardDialog({ api, signal, program, onSaved }), 'primary'),
        headers: ['No', 'Reward', 'Jenis', 'Poin', 'Stok', 'Periode', 'Status', 'Aksi'],
        row: (reward, no) => [number(no), el('strong', {}, reward.name), typeLabels[reward.reward_type], number(reward.point_cost),
            el('div', { class: 'kol-period' }, el('span', {}, number(reward.stock)), reward.stock_reserved ? el('small', {}, `${number(reward.stock_reserved)} dipesan`) : null),
            `${date(reward.starts_at, program.timezone)} – ${date(reward.expires_at, program.timezone)}`, pill(reward.is_active ? 'Aktif' : 'Nonaktif', reward.is_active ? 'approved' : 'todo'),
            el('div', { class: 'mission-row-actions' }, button('Edit', () => rewardDialog({ api, signal, program, reward, onSaved }), 'secondary'), button('Arsipkan', () => archive(reward), 'secondary'))],
    };
}

function adminClaims({ api, signal, program, onSaved }) {
    const act = async (claim, action, title, message, extra = [], reason = '') => {
        const answer = await ask({ title, message, fields: [...extra, reasonField(reason)], confirmLabel: title });
        if (!answer) return;
        try {
            await api.request(`/admin/reward-claims/${claim.id}/transitions`, { method: 'POST', signal,
                body: { action, reason: answer.reason, ...(answer.fulfillment_reference ? { fulfillment_reference: answer.fulfillment_reference } : {}) } });
            showToast('Status klaim diperbarui.');
            await onSaved();
        } catch (error) { if (!signal?.aborted) failure(error); }
    };
    return {
        noun: 'klaim', statuses: [['', 'Semua status'], ...Object.entries(claimLabels)],
        headers: ['No', 'KOL', 'Reward', 'Poin', 'Tanggal klaim', 'Status', 'Aksi'],
        row: (claim, no) => [number(no), el('strong', {}, claim.member_name), claim.reward_name, number(claim.points_spent), date(claim.claimed_at, program.timezone, true),
            pill(claimLabels[claim.status], claimTones[claim.status] ?? 'error'),
            claim.status === 'pending_verification' ? el('div', { class: 'mission-row-actions' },
                button('Setujui', () => act(claim, 'approve', 'Setujui', `Setujui penukaran ${claim.reward_name} untuk ${claim.member_name}?`, [], 'Disetujui admin.'), 'primary'),
                button('Tolak', () => act(claim, 'reject', 'Tolak', `Tolak penukaran ini? ${number(claim.points_spent)} poin dikembalikan ke KOL.`), 'secondary'))
                : claim.status === 'issued' && claim.reward_type === 'gift' ? button('Tandai dikirim', () => act(claim, 'fulfill', 'Tandai dikirim', 'Catat nomor resi atau bukti pengiriman hadiah.',
                    [inputField('fulfillment_reference', 'Nomor resi / referensi', { maxlength: 255 })], 'Hadiah dikirim.'), 'secondary') : '—'],
    };
}

function adminVouchers({ api, signal, program, onSaved }) {
    const use = async (voucher) => {
        const answer = await ask({ title: 'Gunakan voucher', message: `Minta ${voucher.member_name} menunjukkan kode voucher, lalu masukkan kodenya untuk verifikasi.`, confirmLabel: 'Verifikasi & gunakan',
            fields: [inputField('code', 'Kode voucher (32 karakter)', { pattern: '[0-9A-Fa-f]{32}', maxlength: 32, autocapitalize: 'characters', placeholder: 'Contoh: 9F3A…' }), reasonField('Voucher digunakan.')] });
        if (!answer) return;
        try {
            await api.request(`/admin/vouchers/${voucher.id}/verification`, { method: 'POST', signal,
                body: { code: answer.code.toUpperCase(), reason: answer.reason, idempotency_key: crypto.randomUUID() } });
            showToast('Voucher berhasil digunakan.');
            await onSaved();
        } catch (error) { if (!signal?.aborted) failure(error.status === 404 ? { message: 'Kode voucher tidak cocok.' } : error); }
    };
    return {
        noun: 'voucher', statuses: [['', 'Semua status'], ...Object.entries(voucherLabels)],
        headers: ['No', 'Voucher', 'Kode', 'Pemilik', 'Berlaku s.d.', 'Status', 'Aksi'],
        row: (voucher, no) => [number(no), el('strong', {}, voucher.reward_name), el('code', { class: 'voucher-code' }, `${voucher.code.slice(0, 4)}…${voucher.code.slice(-4)}`),
            voucher.member_name, date(voucher.expires_at, program.timezone), pill(voucherLabels[voucher.status], voucherTones[voucher.status] ?? 'error'),
            voucher.status === 'available' ? button('Gunakan', () => use(voucher), 'primary') : voucher.used_at ? `Dipakai ${date(voucher.used_at, program.timezone)}` : '—'],
    };
}

const tabs = { catalog: ['Reward Catalog', adminCatalog, '/admin/rewards'], claims: ['Reward Claims', adminClaims, '/admin/reward-claims'], vouchers: ['Voucher Management', adminVouchers, '/admin/vouchers'] };

export function adminRewards(context) {
    const { api, signal, params, selected } = context;
    if (!selected) return empty('Belum ada program. Buat program terlebih dahulu untuk mengelola reward.');
    const tab = Object.hasOwn(tabs, params.get('tab')) ? params.get('tab') : 'catalog';
    const q = (params.get('reward_query') ?? '').trim();
    const stateFilter = params.get('reward_status') ?? '';
    const page = pageOf(params, 'page');
    const go = (changes) => {
        const next = new URLSearchParams(location.search);
        next.delete('page');
        for (const [key, value] of Object.entries(changes)) value ? next.set(key, value) : next.delete(key);
        navigate(`/admin/points?${next}`);
    };
    const nav = el('nav', { class: 'points-tabs rewards-tabs', 'aria-label': 'Rewards & Vouchers' }, Object.entries(tabs).map(([key, [label]]) => {
        const link = hashLink(label, '/admin/points', { view: 'rewards', program: params.get('program'), tab: key === 'catalog' ? '' : key });
        if (tab === key) link.setAttribute('aria-current', 'page');
        return link;
    }));
    return [el('p', { class: 'admin-subtitle' }, 'Kelola katalog, verifikasi klaim, dan pemakaian voucher KOL'), nav,
        remotePanel(guarded(() => {
            const query = new URLSearchParams({ program: selected.id, page, ...(q ? { q } : {}), ...(stateFilter ? { status: stateFilter } : {}) });
            return api.request(`${tabs[tab][2]}?${query}`, { signal });
        }), (result, refresh) => {
            if (!result) return [rewardCard()];
            const view = tabs[tab][1]({ api, signal, program: selected, onSaved: refresh });
            const search = inputField('reward_query', `Cari ${view.noun}`, { type: 'search', required: false, value: q, placeholder: tab === 'catalog' ? 'Cari nama reward' : 'Cari KOL atau reward' });
            search.input.before(icon('search'));
            let timer;
            search.input.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(() => go({ reward_query: search.input.value.trim() }), 400); });
            const select = inputField('reward_status', 'Status', { required: false, leadingIcon: 'filter', value: stateFilter, options: view.statuses });
            select.input.addEventListener('change', () => go({ reward_status: select.input.value }));
            const tools = el('form', { class: 'table-tools kol-filters', onSubmit: (event) => { event.preventDefault(); clearTimeout(timer); go({ reward_query: search.input.value.trim() }); } },
                search.node, select.node, view.toolbar ?? null);
            const rows = result.data.map((item, index) => view.row(item, (result.from ?? ((page - 1) * (result.per_page ?? 15) + 1)) + index));
            return [tools, el('div', { class: 'kol-list stack' }, el('p', { class: 'kol-scroll-hint' }, 'Geser tabel untuk melihat semua kolom.'),
                table(view.headers, rows), pager(result, '/admin/points', new URLSearchParams({ ...Object.fromEntries(params), view: 'rewards' }), 'page', view.noun))];
        }, signal)];
}
