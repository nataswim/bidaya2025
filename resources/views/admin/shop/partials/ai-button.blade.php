{{-- Bouton « Optimiser avec l'IA » d'un champ (affiché seulement si la clé Claude est configurée) --}}
@if ($aiConfigured)
    <button type="button" class="btn btn-sm btn-outline-primary mb-2 text-nowrap" data-ai-optimize="{{ $field }}">
        <i class="fas fa-wand-magic-sparkles me-1" aria-hidden="true"></i><span data-ai-label>Optimiser avec l'IA</span>
    </button>
@endif
