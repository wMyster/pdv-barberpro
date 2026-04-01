/**
 * main.js — Interações e máscara de CPF/Telefone
 */

// Máscara de CPF: 000.000.000-00
function maskCPF(value) {
    return value
        .replace(/\D/g, '')
        .replace(/(\d{3})(\d)/, '$1.$2')
        .replace(/(\d{3})(\d)/, '$1.$2')
        .replace(/(\d{3})(\d{1,2})$/, '$1-$2')
        .slice(0, 14);
}

// Máscara de telefone: (00) 00000-0000
function maskPhone(value) {
    return value
        .replace(/\D/g, '')
        .replace(/(\d{2})(\d)/, '($1) $2')
        .replace(/(\d{5})(\d{1,4})$/, '$1-$2')
        .slice(0, 15);
}

document.addEventListener('DOMContentLoaded', () => {

    // Aplicar máscaras
    document.querySelectorAll('[data-mask="cpf"]').forEach(el => {
        el.addEventListener('input', () => { el.value = maskCPF(el.value); });
        el.addEventListener('blur',  () => { el.value = maskCPF(el.value); });
    });

    document.querySelectorAll('[data-mask="phone"]').forEach(el => {
        el.addEventListener('input', () => { el.value = maskPhone(el.value); });
    });

    // Auto-dismiss de alertas após 4 segundos
    document.querySelectorAll('.alert[data-auto-dismiss]').forEach(el => {
        setTimeout(() => {
            el.style.transition = 'opacity .4s ease';
            el.style.opacity = '0';
            setTimeout(() => el.remove(), 400);
        }, 4000);
    });

    // Confirm antes de deletar
    document.querySelectorAll('[data-confirm]').forEach(btn => {
        btn.addEventListener('click', (e) => {
            if (!confirm(btn.dataset.confirm)) e.preventDefault();
        });
    });

    // Marcar nav-link ativo baseado na URL
    const path = window.location.pathname;
    document.querySelectorAll('.nav-link').forEach(link => {
        const href = link.getAttribute('href');
        if (href && path.includes(href) && href !== '/') {
            link.classList.add('active');
        }
    });
});
