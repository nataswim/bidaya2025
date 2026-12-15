{{-- Éditeur de FAQ (catégories et marques de la boutique) : $faqItems = liste [{q, a}] ou null --}}
            @php
                $faqRows = collect(old('faq', $faqItems ?? []))->values();
                if ($faqRows->isEmpty()) { $faqRows = collect([['q' => '', 'a' => '']]); }
            @endphp
            <fieldset class="mb-4">
                <legend class="form-label fw-semibold fs-6 mb-1">Questions fréquentes (10 au plus)</legend>
                <div class="form-text mb-2">Une question précise et une réponse courte. Les lignes vides sont ignorées.</div>
                <div id="faqRows">
                    @foreach ($faqRows as $i => $row)
                        <div class="border rounded-3 p-3 mb-2 faq-row">
                            <label class="form-label small mb-1" for="faq_{{ $i }}_q">Question</label>
                            <input type="text" id="faq_{{ $i }}_q" name="faq[{{ $i }}][q]" class="form-control form-control-sm mb-2" value="{{ $row['q'] ?? '' }}" maxlength="255">
                            <label class="form-label small mb-1" for="faq_{{ $i }}_a">Réponse</label>
                            <textarea id="faq_{{ $i }}_a" name="faq[{{ $i }}][a]" rows="2" class="form-control form-control-sm" maxlength="2000">{{ $row['a'] ?? '' }}</textarea>
                            <button type="button" class="btn btn-link btn-sm text-danger px-0 mt-1" data-faq-remove>Retirer cette question</button>
                        </div>
                    @endforeach
                </div>
                <button type="button" class="btn btn-outline-secondary btn-sm" id="faqAdd"><i class="fas fa-plus me-1" aria-hidden="true"></i>Ajouter une question</button>
                @error('faq')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </fieldset>


@push('scripts')
<script>
// FAQ (catégorie ou marque) : ajouter / retirer des questions (10 au plus) ; remplie aussi par le bouton IA
document.addEventListener('DOMContentLoaded', function () {
    const box = document.getElementById('faqRows');
    const add = document.getElementById('faqAdd');
    if (!box || !add) return;
    let next = box.querySelectorAll('.faq-row').length;

    // Nouvelle ligne (valeurs insérées comme texte, jamais comme HTML)
    const addRow = (q = '', a = '') => {
        const i = next++;
        const row = document.createElement('div');
        row.className = 'border rounded-3 p-3 mb-2 faq-row';
        row.innerHTML = `<label class="form-label small mb-1" for="faq_${i}_q">Question</label>
            <input type="text" id="faq_${i}_q" name="faq[${i}][q]" class="form-control form-control-sm mb-2" maxlength="255">
            <label class="form-label small mb-1" for="faq_${i}_a">Réponse</label>
            <textarea id="faq_${i}_a" name="faq[${i}][a]" rows="2" class="form-control form-control-sm" maxlength="2000"></textarea>
            <button type="button" class="btn btn-link btn-sm text-danger px-0 mt-1" data-faq-remove>Retirer cette question</button>`;
        row.querySelector('input').value = q;
        row.querySelector('textarea').value = a;
        box.appendChild(row);
        return row;
    };

    add.addEventListener('click', () => {
        if (box.querySelectorAll('.faq-row').length >= 10) return;
        addRow().querySelector('input').focus();
    });
    box.addEventListener('click', e => {
        if (e.target.matches('[data-faq-remove]')) e.target.closest('.faq-row').remove();
    });

    // « Utiliser » la FAQ proposée par l'IA : remplace les questions actuelles
    window.shopFaqFill = items => {
        box.replaceChildren();
        (items || []).slice(0, 10).forEach(item => addRow(item.q || '', item.a || ''));
        if (!box.children.length) addRow();
    };
});
</script>
@endpush
