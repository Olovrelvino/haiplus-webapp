import { el, button, brand, field, icon } from '../components/ui.js';
import { authLayout } from '../layouts/shells.js';

export function loginPage(auth) {
    const email = field({ name: 'email', label: 'Email', type: 'email', autocomplete: 'username' });
    const password = field({ name: 'password', label: 'Kata sandi', type: 'password', autocomplete: 'current-password' });
    const feedback = el('div', { class: 'form-feedback', role: 'alert', 'aria-live': 'polite', tabindex: '-1', hidden: true });
    const submit = el('button', { type: 'submit', class: 'button button--primary' }, 'Masuk');
    const toggle = button('Tampilkan kata sandi', () => {
        const visible = password.input.type === 'password';
        password.input.type = visible ? 'text' : 'password';
        toggle.setAttribute('aria-label', visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        toggle.setAttribute('aria-pressed', String(visible));
    }, 'text');
    toggle.setAttribute('aria-controls', 'password');
    toggle.setAttribute('aria-pressed', 'false');
    toggle.setAttribute('aria-label', 'Tampilkan kata sandi');
    toggle.replaceChildren(icon('eye'));
    toggle.classList.add('password-toggle');
    email.node.classList.add('auth-field'); password.node.classList.add('auth-field');
    email.node.append(icon('email')); password.node.append(icon('lock'), toggle);
    const form = el('form', { class: 'auth-form' }, email.node, password.node, feedback, submit,
        el('p', { class: 'auth-help' }, 'Gunakan akun yang telah diaktifkan melalui undangan tim Start Friday Asia.'));
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (submit.disabled) return;
        feedback.hidden = true;
        for (const item of [email, password]) {
            item.error.hidden = true;
            item.input.removeAttribute('aria-invalid');
        }
        submit.disabled = true;
        submit.textContent = 'Memproses login…';
        form.setAttribute('aria-busy', 'true');
        try {
            await auth.login(email.input.value, password.input.value);
            password.input.value = '';
        } catch (error) {
            feedback.textContent = error.message;
            if (error.status === 429 && error.retryAfter) feedback.append(` Coba lagi setelah ${error.retryAfter} detik.`);
            feedback.hidden = false;
            let first;
            for (const item of [email, password]) {
                const messages = error.errors?.[item.input.name];
                if (Array.isArray(messages) && typeof messages[0] === 'string') {
                    item.error.textContent = messages[0];
                    item.error.hidden = false;
                    item.input.setAttribute('aria-invalid', 'true');
                    first ??= item.input;
                }
            }
            (first ?? feedback).focus();
            const delay = error.status === 429 ? Number(error.retryAfter) : 0;
            if (Number.isFinite(delay) && delay > 0) {
                submit.textContent = `Tunggu ${delay} detik`;
                await new Promise((resolve) => setTimeout(resolve, Math.min(delay, 3600) * 1000));
            }
        } finally {
            submit.disabled = false;
            submit.textContent = 'Masuk';
            form.removeAttribute('aria-busy');
        }
    });
    return authLayout(el('main', { id: 'main-content', tabindex: '-1', class: 'login-page' },
        el('header', { class: 'auth-banner' }, brand(true), el('p', { class: 'brand-tagline' }, 'HAIPING 90 DAYS SLIMMING PROGRAM'), el('h1', {}, 'Selamat datang', el('br'), 'kembali'), el('p', { class: 'auth-intro' }, 'Catat progres harianmu, selesaikan misi, dan kumpulkan poin selama program.')),
        el('div', { class: 'auth-content' }, new URLSearchParams(location.hash.split('?')[1]).get('activated') === '1' ? el('p', { class: 'success-feedback', role: 'status' }, 'Akun telah diaktifkan. Masuk menggunakan email dan password baru Anda.') : null, auth.getState().error ? el('p', { class: 'form-feedback', role: 'status' }, auth.getState().error.message) : null, form),
        el('aside', { class: 'auth-privacy' }, icon('shield'), el('p', {}, 'Foto progres dan berat badan bersifat privat. Hanya kamu yang bisa melihatnya.')),
    ));
}
