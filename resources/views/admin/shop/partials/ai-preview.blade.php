{{-- Proposition de l'IA pour un champ : rien ne change tant que l'admin ne clique pas sur « Utiliser » --}}
@if ($aiConfigured)
    <div class="ai-proposal border border-primary-subtle rounded-3 p-3 mt-2 d-none" data-ai-preview="{{ $field }}" aria-live="polite" style="background: #f3f8ff;">
        <div class="small fw-semibold text-primary mb-2"><i class="fas fa-wand-magic-sparkles me-1" aria-hidden="true"></i>Proposition de l'IA</div>
        <div class="small text-danger d-none" data-ai-error></div>
        <div class="small" data-ai-content></div>
        <div class="d-flex flex-wrap gap-2 mt-3" data-ai-actions>
            <button type="button" class="btn btn-sm btn-primary" data-ai-use>Utiliser</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-ai-dismiss>Ignorer</button>
            <span class="small text-muted align-self-center">Relisez le texte avant d'enregistrer.</span>
        </div>
    </div>
@endif
