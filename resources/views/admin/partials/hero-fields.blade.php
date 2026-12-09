{{-- Bloc « Arrière-plan du titre » des formulaires de catégories, sous-catégories et pages principales (lot 64).
     $heroModel : élément modifié (null à la création) ; $rubric : clé de couleur standard (App\Support\HeroBackground::COLORS) ;
     $defaultVideo : vidéo du site d'une page principale (propose le choix « Vidéo du site par défaut »).
     Le formulaire parent doit avoir enctype="multipart/form-data". --}}
@php
    use App\Support\HeroBackground;
    $heroModel = $heroModel ?? null;
    $defaultVideo = $defaultVideo ?? null;
    $current = $heroModel?->hero_video_type === 'default' ? null : $heroModel?->hero_video_type;
    $libraryVideos = HeroBackground::libraryVideos();
    $currentLibrary = $current === 'server' ? $libraryVideos->firstWhere('file_path', $heroModel->hero_video) : null;
    $defaultType = $current ? 'keep' : ($defaultVideo && (! $heroModel || $heroModel->hero_video_type === 'default') ? 'default' : 'none');
    $heroType = old('hero_type', $defaultType);
    $heroColor = old('hero_color', $heroModel?->hero_color ?: HeroBackground::defaultColor($rubric));
@endphp
<div class="card border-0 shadow-sm mt-4" id="heroFields">
    <div class="card-header bg-white border-bottom p-4">
        <h5 class="mb-0"><i class="fas fa-film me-2 text-primary" aria-hidden="true"></i>Arrière-plan du titre</h5>
    </div>
    <div class="card-body p-4">
        <p class="small text-muted mb-3">
            Vidéo muette en boucle derrière le titre de la page publique. Sans vidéo, le titre est affiché sur la couleur choisie.
        </p>

        @if ($current)
            <div class="alert alert-light border small py-2 mb-3">
                Actuellement :
                @if ($current === 'youtube')
                    vidéo YouTube <code>{{ $heroModel->hero_video }}</code>
                @elseif ($currentLibrary)
                    vidéo du module Vidéos « {{ $currentLibrary->title }} »
                @else
                    vidéo envoyée sur le serveur ({{ basename($heroModel->hero_video) }})
                @endif
            </div>
        @endif

        <fieldset class="mb-3">
            <legend class="form-label fs-6 fw-semibold">Vidéo</legend>
            @if ($current)
                <div class="form-check">
                    <input class="form-check-input" type="radio" name="hero_type" id="hero_keep" value="keep" @checked($heroType === 'keep')>
                    <label class="form-check-label" for="hero_keep">Garder la vidéo actuelle</label>
                </div>
            @endif
            @if ($defaultVideo)
                <div class="form-check">
                    <input class="form-check-input" type="radio" name="hero_type" id="hero_default" value="default" @checked($heroType === 'default')>
                    <label class="form-check-label" for="hero_default">Vidéo du site par défaut <small class="text-muted">({{ basename($defaultVideo) }})</small></label>
                </div>
            @endif
            <div class="form-check">
                <input class="form-check-input" type="radio" name="hero_type" id="hero_none" value="none" @checked($heroType === 'none')>
                <label class="form-check-label" for="hero_none">Aucune vidéo (couleur seule)</label>
            </div>
            <div class="form-check">
                <input class="form-check-input" type="radio" name="hero_type" id="hero_upload" value="upload" @checked($heroType === 'upload')>
                <label class="form-check-label" for="hero_upload">Envoyer une vidéo depuis mon ordinateur</label>
            </div>
            <div class="form-check">
                <input class="form-check-input" type="radio" name="hero_type" id="hero_library" value="library" @checked($heroType === 'library') @disabled($libraryVideos->isEmpty())>
                <label class="form-check-label" for="hero_library">
                    Choisir une vidéo du module Vidéos
                    @if ($libraryVideos->isEmpty())<small class="text-muted">(aucune vidéo envoyée sur le serveur)</small>@endif
                </label>
            </div>
            <div class="form-check">
                <input class="form-check-input" type="radio" name="hero_type" id="hero_youtube" value="youtube" @checked($heroType === 'youtube')>
                <label class="form-check-label" for="hero_youtube">Vidéo YouTube</label>
            </div>
            @error('hero_type')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </fieldset>

        {{-- Envoi d'un fichier --}}
        <div class="mb-3" data-hero-panel="upload">
            <label for="hero_file" class="form-label">Fichier vidéo (MP4 ou WebM, 30 Mo maximum)</label>
            <input type="file" name="hero_file" id="hero_file" accept="video/mp4,video/webm" class="form-control @error('hero_file') is-invalid @enderror">
            <div class="form-text">Conseil : 10 à 20 secondes, 720p, sans son, moins de 10 Mo pour un chargement rapide.</div>
            @error('hero_file')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        {{-- Vidéo du module Vidéos --}}
        <div class="mb-3" data-hero-panel="library">
            <label for="hero_library_select" class="form-label">Vidéo du serveur</label>
            <select name="hero_library" id="hero_library_select" class="form-select @error('hero_library') is-invalid @enderror">
                <option value="">— Choisir —</option>
                @foreach ($libraryVideos as $video)
                    <option value="{{ $video->id }}" @selected((string) old('hero_library', $currentLibrary?->id) === (string) $video->id)>{{ $video->title }}</option>
                @endforeach
            </select>
            @error('hero_library')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        {{-- YouTube --}}
        <div class="mb-3" data-hero-panel="youtube">
            <label for="hero_youtube_input" class="form-label">Lien de la vidéo YouTube</label>
            <input type="text" name="hero_youtube" id="hero_youtube_input" class="form-control @error('hero_youtube') is-invalid @enderror"
                   value="{{ old('hero_youtube', $current === 'youtube' ? 'https://www.youtube.com/watch?v=' . $heroModel->hero_video : '') }}"
                   placeholder="https://www.youtube.com/watch?v=…">
            <div class="form-text">Le son est coupé et la vidéo tourne en boucle. YouTube peut afficher son logo quelques secondes au chargement.</div>
            @error('hero_youtube')<div class="invalid-feedback">{{ $message }}</div>@enderror
            <img id="hero_youtube_thumb" alt="Miniature de la vidéo YouTube" class="rounded mt-2 d-none" width="240" height="135" style="object-fit: cover;">
        </div>

        {{-- Couleur --}}
        <div class="d-flex flex-wrap align-items-center gap-3">
            <div>
                <label for="hero_color" class="form-label mb-1">Couleur du bandeau</label>
                <div class="d-flex align-items-center gap-2">
                    <input type="color" name="hero_color" id="hero_color" class="form-control form-control-color @error('hero_color') is-invalid @enderror" value="{{ $heroColor }}" title="Choisir la couleur">
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="hero_color_reset" data-default="{{ HeroBackground::defaultColor($rubric) }}">Couleur de la rubrique</button>
                </div>
                <div class="form-text">Utilisée sans vidéo, et pendant le chargement de la vidéo.</div>
                @error('hero_color')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>
            {{-- Aperçu du bandeau sans vidéo --}}
            <div id="hero_color_preview" class="rounded text-white fw-semibold px-3 py-2 small" style="background: {{ $heroColor }};">Aperçu du titre</div>
        </div>
    </div>
</div>

@push('scripts')
<script>
// Bloc « Arrière-plan du titre » : affiche le champ du choix courant, miniature YouTube, aperçu de la couleur
document.addEventListener('DOMContentLoaded', function () {
    const box = document.getElementById('heroFields');
    if (!box) return;
    const panels = box.querySelectorAll('[data-hero-panel]');
    const toggle = () => {
        const type = box.querySelector('input[name="hero_type"]:checked')?.value;
        panels.forEach(p => { p.hidden = p.dataset.heroPanel !== type; });
    };
    box.querySelectorAll('input[name="hero_type"]').forEach(r => r.addEventListener('change', toggle));
    toggle();

    const yt = document.getElementById('hero_youtube_input');
    const thumb = document.getElementById('hero_youtube_thumb');
    const showThumb = () => {
        const m = yt.value.match(/(?:v=|youtu\.be\/|embed\/|shorts\/|live\/)([A-Za-z0-9_-]{11})/) || yt.value.trim().match(/^([A-Za-z0-9_-]{11})$/);
        if (m) { thumb.src = 'https://i.ytimg.com/vi/' + m[1] + '/mqdefault.jpg'; thumb.classList.remove('d-none'); }
        else { thumb.classList.add('d-none'); }
    };
    yt.addEventListener('input', showThumb);
    showThumb();

    const color = document.getElementById('hero_color');
    const preview = document.getElementById('hero_color_preview');
    color.addEventListener('input', () => { preview.style.background = color.value; });
    document.getElementById('hero_color_reset').addEventListener('click', e => {
        color.value = e.currentTarget.dataset.default;
        preview.style.background = color.value;
    });
});
</script>
@endpush
