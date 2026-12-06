import { el, icon } from '../components/ui.js';
import { section, status } from '../components/data.js';
import { inputField } from '../components/forms.js';

export function rewardCard(reward) {
    return el('article', { class: 'reward-card' },
        el('span', { class: 'entry-icon' }, icon('rewards')),
        el('div', { class: 'stack' },
            el('h3', {}, reward?.title ?? 'Katalog segera hadir'),
            el('p', {}, reward?.description ?? 'Hadiah akan ditampilkan di sini saat katalog dibuka.'),
            reward?.detail ? el('p', {}, reward.detail) : null),
        status(reward?.status ?? 'Coming Soon'));
}

export function rewardDetail(reward) {
    return section('Detail Reward',
        el('h3', {}, reward?.title ?? 'Detail segera hadir'),
        el('p', {}, reward?.description ?? 'Informasi reward akan tersedia saat katalog dibuka.'),
        reward?.detail ? el('p', {}, reward.detail) : null,
        status(reward?.status ?? 'Coming Soon'));
}

export function voucherCard(voucher) {
    return el('article', { class: 'reward-card' },
        el('span', { class: 'entry-icon' }, icon('rewards')),
        el('div', { class: 'stack' },
            el('h3', {}, voucher?.title ?? 'Voucher segera hadir'),
            el('p', {}, voucher?.description ?? 'Voucher milik Anda akan tampil di sini saat fitur dibuka.'),
            voucher?.detail ? el('p', {}, voucher.detail) : null),
        status(voucher?.status ?? 'Coming Soon'));
}

export function memberRewardSections() {
    return [section('Reward Catalog', rewardCard()), section('Voucher Saya', voucherCard())];
}

function rewardTable(headers) {
    return el('div', { class: 'table-scroll', tabindex: '0', role: 'region', 'aria-label': headers.join(', ') },
        el('table', {},
            el('thead', {}, el('tr', {}, headers.map(header => el('th', { scope: 'col' }, header)))),
            el('tbody', {}, el('tr', {}, el('td', { colspan: headers.length }, 'Data akan tampil saat fitur dibuka.')))));
}

function rewardForm(title, fields) {
    return el('form', { class: 'feature-form reward-admin-form' },
        el('fieldset', { disabled: true },
            el('legend', {}, title),
            fields.map(([name, label, type]) => inputField(name, label, { type, required: false }).node),
            el('button', { type: 'button', class: 'button button--primary', disabled: true }, 'Simpan')));
}

function adminRewardSection(title, headers, fields) {
    const key = title.toLowerCase().replaceAll(' ', '_');
    const search = inputField(`search_${key}`, `Cari ${title}`, { type: 'search', required: false, placeholder: `Cari ${title}`, disabled: true });
    const filter = inputField(`status_${key}`, 'Filter status', { required: false, options: [['', 'Semua status']], disabled: true });
    return section(title,
        el('div', { class: 'reward-admin-heading' },
            el('p', {}, 'Pengelolaan akan tersedia saat fitur dibuka.'), status('Coming Soon')),
        el('div', { class: 'table-tools reward-admin-tools' }, search.node, filter.node),
        rewardTable(headers),
        el('nav', { class: 'kol-pagination', 'aria-label': `Halaman ${title}` },
            el('p', {}, 'Pagination tersedia saat data aktif.'),
            el('button', { type: 'button', class: 'button button--secondary', disabled: true }, 'Sebelumnya'),
            el('button', { type: 'button', class: 'button button--secondary', disabled: true }, 'Berikutnya')),
        fields ? rewardForm(`Form ${title}`, fields) : null);
}

export function adminRewards() {
    return [
        el('p', { class: 'admin-subtitle' }, 'Katalog, klaim, dan voucher Phase 2 · Coming Soon'),
        adminRewardSection('Reward Catalog', ['Reward', 'Poin', 'Stok', 'Status'], [['reward_name', 'Nama reward'], ['reward_description', 'Deskripsi', 'textarea'], ['reward_points', 'Poin', 'number'], ['reward_stock', 'Stok', 'number']]),
        adminRewardSection('Reward Claims', ['KOL', 'Reward', 'Tanggal klaim', 'Status']),
        adminRewardSection('Voucher Management', ['Voucher', 'Pemilik', 'Masa berlaku', 'Status'], [['voucher_name', 'Nama voucher'], ['voucher_description', 'Deskripsi', 'textarea']]),
    ];
}
