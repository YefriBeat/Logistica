// assets/js/toast.js — Global toast utility (vanilla JS + Tailwind)
(function(){
    function ensureContainer() {
        const id = 'toast-container';
        let c = document.getElementById(id);
        if (!c) {
            c = document.createElement('div');
            c.id = id;
            c.className = 'fixed top-4 right-4 z-[9999] flex flex-col gap-2';
            document.body.appendChild(c);
        }
        return c;
    }

    window.showToast = function(title, message, variant = 'default') {
        const container = ensureContainer();
        const colors = {
            success: 'bg-emerald-50 border border-emerald-300 text-emerald-800',
            error:   'bg-red-50 border border-red-300 text-red-800',
            info:    'bg-sky-50 border border-sky-300 text-sky-800',
            default: 'bg-white border border-slate-200 text-slate-900'
        };
        const icons = { success: 'check_circle', error: 'error', info: 'info', default: 'info' };
        const cls = colors[variant] || colors.default;
        const icon = icons[variant] || icons.default;

        const toast = document.createElement('div');
        toast.className = 'max-w-sm w-full ' + cls + ' rounded-xl px-4 py-3 shadow-sm flex items-start gap-3 animate-in fade-in slide-in-from-right-8';
        toast.innerHTML = `
            <span class="material-symbols-outlined" style="font-variation-settings:'FILL' 1;">${icon}</span>
            <div class="flex-1">
                <div class="font-semibold text-sm">${escapeHtml(title)}</div>
                <div class="text-sm">${escapeHtml(message)}</div>
            </div>
            <button type="button" aria-label="Cerrar" class="ml-2 text-slate-500 hover:text-slate-700">✕</button>
        `;

        const closeBtn = toast.querySelector('button');
        closeBtn.addEventListener('click', () => {
            toast.remove();
        });

        container.appendChild(toast);

        // Auto-remove after 4s
        setTimeout(() => {
            if (toast.parentNode) toast.remove();
        }, 4000);
    };

    // Simple escape to avoid injecting HTML from query params
    function escapeHtml(s){
        if (s == null) return '';
        return String(s).replace(/[&<>\"']/g, function(ch){
            return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":"&#39;"})[ch];
        });
    }

    // Interceptor: show toast automatically if ?ok=... or ?error=...
    document.addEventListener('DOMContentLoaded', function(){
        try {
            const params = new URLSearchParams(window.location.search);
            let shown = false;
            if (params.has('ok')) {
                const val = params.get('ok');
                // friendly mapping for known codes
                const msg = val === 'rastreo' ? 'Paquete registrado exitosamente.' : val;
                window.showToast('Éxito', msg, 'success');
                shown = true;
            }
            if (params.has('error')) {
                const val = params.get('error');
                window.showToast('Error', val, 'error');
                shown = true;
            }
            if (shown) {
                // clean the query string so reload doesn't show again
                try { window.history.replaceState({}, document.title, window.location.pathname + window.location.hash); } catch(e) {}
            }
        } catch(e) {
            console.error('toast: could not parse params', e);
        }
    });
})();
