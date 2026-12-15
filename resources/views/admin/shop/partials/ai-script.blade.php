{{--
    Boutons « Optimiser avec l'IA » (fiche produit et fiche marque de la boutique).
    Le formulaire porte data-ai-url (route), data-ai-key / data-ai-id (fiche en cours) ;
    la proposition s'affiche sous le champ, « Utiliser » la place dans le formulaire, rien n'est enregistré avant « Enregistrer ».
--}}
@if ($aiConfigured ?? false)
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('form[data-ai-url]').forEach(form => {
        const token = document.querySelector('meta[name="csrf-token"]').content;
        const titles = { pros: 'Points forts', cons: 'Points faibles' };

        // Affichage de la proposition (texte inséré sans HTML)
        const block = (text, className) => {
            const el = document.createElement('div');
            if (className) el.className = className;
            el.textContent = text;
            return el;
        };
        const render = proposal => {
            const nodes = [];
            Object.entries(proposal).forEach(([key, value]) => {
                if (key === 'slug') return;
                if (Array.isArray(value)) {
                    if (titles[key]) nodes.push(block(titles[key], 'fw-semibold'));
                    const ul = document.createElement('ul');
                    ul.className = 'mb-2 ps-3';
                    value.forEach(item => {
                        const li = document.createElement('li');
                        if (typeof item === 'object') {
                            li.appendChild(block(item.q, 'fw-semibold'));
                            li.appendChild(block(item.a, 'mb-1'));
                        } else {
                            li.textContent = item;
                        }
                        ul.appendChild(li);
                    });
                    nodes.push(ul);
                } else {
                    const el = block(value);
                    el.style.whiteSpace = 'pre-line';
                    nodes.push(el);
                }
            });
            if (proposal.slug) nodes.push(block('Adresse : ' + proposal.slug, 'text-muted mt-1'));
            return nodes;
        };

        // « Utiliser » : chaque clé de la proposition remplit le champ du même nom
        const apply = proposal => {
            Object.entries(proposal).forEach(([key, value]) => {
                if (key === 'faq' && typeof window.shopFaqFill === 'function') {
                    window.shopFaqFill(value);
                    return;
                }
                const input = document.getElementById(key);
                if (input) input.value = Array.isArray(value) ? value.join('\n') : value;
            });
        };

        form.querySelectorAll('[data-ai-optimize]').forEach(button => {
            const field = button.dataset.aiOptimize;
            const preview = form.querySelector('[data-ai-preview="' + field + '"]');
            const label = button.querySelector('[data-ai-label]');
            const content = preview.querySelector('[data-ai-content]');
            const error = preview.querySelector('[data-ai-error]');
            const use = preview.querySelector('[data-ai-use]');
            let proposal = null;

            button.addEventListener('click', async () => {
                button.disabled = true;
                label.textContent = 'Optimisation…';
                // Tout le formulaire en cours (sans fichier ni méthode), le champ demandé et la fiche
                const body = new FormData(form);
                ['_method', '_token', 'logo', 'photo'].forEach(name => body.delete(name));
                body.append('field', field);
                if (form.dataset.aiKey) body.append(form.dataset.aiKey, form.dataset.aiId || '');
                try {
                    const response = await fetch(form.dataset.aiUrl, {
                        method: 'POST', body, headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
                    });
                    const json = await response.json().catch(() => ({}));
                    if (!response.ok) {
                        const first = json.errors ? Object.values(json.errors)[0][0] : null;
                        throw new Error(first || json.message || 'Erreur ' + response.status);
                    }
                    proposal = json.proposal;
                    content.replaceChildren(...render(proposal));
                    error.classList.add('d-none');
                    use.classList.remove('d-none');
                } catch (e) {
                    proposal = null;
                    content.replaceChildren();
                    error.textContent = e.message;
                    error.classList.remove('d-none');
                    use.classList.add('d-none');
                } finally {
                    preview.classList.remove('d-none');
                    button.disabled = false;
                    label.textContent = "Optimiser avec l'IA";
                }
            });
            use.addEventListener('click', () => {
                if (proposal) apply(proposal);
                preview.classList.add('d-none');
            });
            preview.querySelector('[data-ai-dismiss]').addEventListener('click', () => preview.classList.add('d-none'));
        });
    });
});
</script>
@endpush
@endif
