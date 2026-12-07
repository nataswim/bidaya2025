@extends('layouts.tools')

@section('title', 'Calculateur d\'intervalles de départ natation - Allure VNC, récupération et zones')
@section('meta_description', 'Transformez votre allure VNC au 100 m en intervalles de départ : distance de la répétition, récupération voulue, départ arrondi aux 5 secondes et tableau par zone d\'entraînement.')

@section('content')
<div class="tl-theme">
@include('public.tools.partials.header', ['title' => 'Calculateur d\'intervalles de départ', 'lead' => 'Votre allure au 100 m, la distance de la répétition et la récupération voulue donnent le départ à lire sur la pendule : « 10 × 100 départ 2\'00 ».'])

<section class="py-4">
    <div class="container">

        {{-- ===================== Calculateur ===================== --}}
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-primary text-white">
                <h2 class="h5 mb-0">Calculer le départ</h2>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-sm-6 col-lg-3">
                        <label class="form-label fw-bold" for="pace">Allure VNC au 100 m</label>
                        <input type="text" id="pace" class="form-control" value="1:45" placeholder="1:45" inputmode="decimal" aria-describedby="paceHelp">
                        <div id="paceHelp" class="form-text">Minutes:secondes, ex. 1:45. Pas de VNC ? <a href="{{ route('tools.vnc') }}">Calculez-la ici</a>.</div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <label class="form-label fw-bold" for="dist">Distance de la répétition</label>
                        <select id="dist" class="form-select">
                            @foreach ([25, 50, 75, 100, 150, 200, 300, 400] as $d)
                                <option value="{{ $d }}" @selected($d === 100)>{{ $d }} m</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-lg-3">
                        <label class="form-label fw-bold" for="rest">Récupération voulue</label>
                        <select id="rest" class="form-select">
                            @foreach ([5, 10, 15, 20, 30, 45, 60] as $r)
                                <option value="{{ $r }}" @selected($r === 15)>{{ $r }} s</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <label class="form-label fw-bold" for="zone">Zone de la série</label>
                        <select id="zone" class="form-select"></select>
                    </div>
                </div>

                <div id="calcError" class="alert alert-danger mt-3 mb-0 d-none" role="alert"></div>

                {{-- Résultat principal --}}
                <div id="mainResult" class="iv-result mt-3" aria-live="polite">
                    <div class="iv-result__label">Votre départ</div>
                    <div class="iv-result__value" id="mainValue">—</div>
                    <p class="mb-0" id="mainText"></p>
                </div>

                {{-- Tableau par zone --}}
                <div class="table-responsive mt-3">
                    <table class="table table-sm align-middle mb-0 text-center">
                        <thead>
                            <tr>
                                <th class="text-start">Zone</th>
                                <th>% du temps VNC</th>
                                <th>Allure / 100 m</th>
                                <th>Temps de nage (<span id="distHead">100</span> m)</th>
                                <th>Départ</th>
                                <th>Récupération réelle</th>
                            </tr>
                        </thead>
                        <tbody id="zonesBody"></tbody>
                    </table>
                </div>
                <p class="small text-muted mt-2 mb-0">
                    Zones reprises de notre <a href="{{ route('tools.vnc') }}">calculateur VNC</a> (valeur centrale de chaque zone).
                    La zone de récupération n'est pas dans le tableau : elle se nage en continu, sans départ.
                </p>
            </div>
        </div>

        {{-- ===================== Explication + formule ===================== --}}
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-info text-white">
                <h2 class="h5 mb-0">Le départ et sa formule</h2>
            </div>
            <div class="card-body">
                <p>
                    Le départ (ou « intervalle ») est le temps total donné pour une répétition, nage et repos compris,
                    compté d'une poussée au mur à la suivante. « 8 × 100 départ 1'50 » : on repart toutes les 1'50,
                    quel que soit le temps de la répétition précédente. Plus on nage vite, plus on se repose ; si l'on ralentit,
                    la pause raccourcit d'elle-même. C'est aussi ce qui permet à toute une ligne d'eau de partir dans l'ordre.
                </p>
                <div class="iv-formula mb-3">
                    Départ = allure au 100 m × distance ÷ 100 + récupération, arrondi aux 5 secondes supérieures
                </div>
                <p class="mb-2">
                    <strong>Pourquoi arrondir aux 5 secondes ?</strong> Les pendules de bassin se lisent par tranches de 5 secondes :
                    un départ « 1'38 » est impossible à suivre à plusieurs. L'arrondi se fait toujours <strong>vers le haut</strong>,
                    pour que la série ne soit jamais plus dure que prévu ; la colonne « récupération réelle » indique le repos qui reste vraiment.
                </p>
                <p class="mb-0">
                    <strong>Répétitions sur 10 minutes</strong> : 600 secondes divisées par le départ. Utile pour savoir si la série tient
                    dans le temps disponible de la séance.
                </p>
            </div>
        </div>

        {{-- ===================== Repères de récupération ===================== --}}
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-info text-white">
                <h2 class="h5 mb-0">Repères de récupération</h2>
            </div>
            <div class="card-body">
                <p class="mb-3">
                    La récupération décide de ce que la série travaille : courte, elle garde le système aérobie sous tension ;
                    longue, elle permet à chaque répétition d'être vraiment rapide. Ces valeurs sont des usages d'entraîneurs, pas des règles absolues.
                </p>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr><th>Objectif de la série</th><th>Récupération habituelle</th><th>Pourquoi</th></tr>
                        </thead>
                        <tbody>
                            <tr><td><strong>Seuil (VNC)</strong></td><td>10 à 15 s par 100 m</td><td>Assez pour garder la technique, pas assez pour récupérer complètement.</td></tr>
                            <tr><td><strong>Endurance aérobie</strong></td><td>15 à 30 s par 200 à 400 m</td><td>Répétitions longues à allure régulière, repos modéré.</td></tr>
                            <tr><td><strong>VO2max</strong></td><td>20 à 40 s par 100 m</td><td>Effort intense répété : il faut un peu de repos pour tenir l'allure.</td></tr>
                            <tr><td><strong>Vitesse</strong></td><td>45 s ou plus par 50 m</td><td>Une répétition de vitesse n'est utile que si elle est vraiment rapide.</td></tr>
                            <tr><td><strong>Technique / éducatifs</strong></td><td>Selon le besoin</td><td>Un éducatif fait fatigué répète le défaut : la pendule passe au second plan.</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- ===================== Exemples de séries ===================== --}}
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-info text-white">
                <h2 class="h5 mb-0">Exemples de séries avec votre allure</h2>
            </div>
            <div class="card-body">
                <p class="mb-3">Calculés avec l'allure saisie plus haut (<strong id="exPace">1'45"</strong> au 100 m) :</p>
                <div class="row g-3" id="examples"></div>
            </div>
        </div>

        {{-- ===================== Questions fréquentes ===================== --}}
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-info text-white">
                <h2 class="h5 mb-0">Questions fréquentes</h2>
            </div>
            <div class="card-body">
                <details class="iv-faq">
                    <summary>Que veut dire « 6 × 200 départ 3'45 » ?</summary>
                    <p>Vous nagez six 200 m et vous repartez toutes les 3'45. Si un 200 vous prend 3'30, vous avez 15 secondes au mur ; s'il vous prend 3'40, il ne vous en reste que 5.</p>
                </details>
                <details class="iv-faq">
                    <summary>Quelle allure entrer si je ne connais pas ma VNC ?</summary>
                    <p>Le plus fiable est de faire le test VNC (un 400 m et un 200 m chronométrés) avec notre <a href="{{ route('tools.vnc') }}">calculateur VNC</a>. À défaut, prenez votre allure moyenne au 100 m sur un 400 m nagé à fond.</p>
                </details>
                <details class="iv-faq">
                    <summary>Je n'arrive pas à tenir le départ calculé, que faire ?</summary>
                    <p>Une répétition manquée arrive. Si vous ratez le départ trois fois de suite, passez aux 5 secondes suivantes et terminez la série. Si cela se répète d'une séance à l'autre, votre VNC est sans doute trop optimiste : refaites le test.</p>
                </details>
                <details class="iv-faq">
                    <summary>Le départ change-t-il entre un bassin de 25 m et de 50 m ?</summary>
                    <p>Oui, un peu : en bassin de 25 m, les virages plus nombreux font gagner du temps. Utilisez une allure mesurée dans le bassin où vous faites la série.</p>
                </details>
                <details class="iv-faq">
                    <summary>Pourquoi la récupération réelle est-elle plus longue que celle choisie ?</summary>
                    <p>Parce que le départ est arrondi aux 5 secondes supérieures. Si l'écart vous paraît trop grand, choisissez une récupération un cran plus courte.</p>
                </details>
            </div>
        </div>

        <div class="alert alert-warning mb-0">
            <strong>Avertissement :</strong> ces calculs sont des repères d'entraînement, pas un avis médical.
            Ne nagez jamais seul et demandez l'avis d'un médecin avant de commencer un programme intensif.
        </div>
    </div>
</section>

</div>
@endsection

@push('styles')
<style>
    /* Résultat principal : bandeau noir et jaune */
    .iv-result { background: #000; color: #fff; border-radius: .75rem; padding: 1rem 1.25rem; border-bottom: 5px solid #FDE100; }
    .iv-result__label { text-transform: uppercase; font-size: .8rem; letter-spacing: .05em; opacity: .8; }
    .iv-result__value { color: #FDE100; font-size: clamp(1.6rem, 5vw, 2.4rem); font-weight: 800; line-height: 1.2; }
    .iv-formula { background: #000; color: #FDE100; font-weight: 700; padding: .75rem 1rem; border-radius: .5rem; }
    .iv-row-active { background: #fffbe0; font-weight: 700; }
    .iv-faq { border-bottom: 1px solid #e5e7eb; padding: .6rem 0; }
    .iv-faq summary { font-weight: 600; cursor: pointer; }
    .iv-faq p { margin: .5rem 0 0; }
    .iv-example { border-left: 4px solid #FDE100; background: #f8f9fa; border-radius: .5rem; padding: .75rem 1rem; height: 100%; }
</style>
@endpush

@push('scripts')
<script>
(() => {
    const $ = id => document.getElementById(id);

    // Zones : valeur centrale des zones du calculateur VNC (% du temps VNC au 100 m)
    const ZONES = [
        { key: 'endurance', name: 'Endurance aérobie', factor: 1.10 },
        { key: 'seuil', name: 'Seuil (VNC)', factor: 1.00 },
        { key: 'vo2', name: 'VO2max', factor: 0.94 },
        { key: 'vitesse', name: 'Vitesse', factor: 0.85 },
    ];

    // Séries types : zone, nombre, distance, récupération
    const EXAMPLES = [
        { zone: 'seuil', reps: 8, dist: 100, rest: 15, note: 'La série qui fait progresser la VNC.' },
        { zone: 'endurance', reps: 4, dist: 300, rest: 20, note: 'Apprendre à tenir une allure régulière sur la durée.' },
        { zone: 'vo2', reps: 6, dist: 100, rest: 30, note: 'Effort intense : le départ laisse de quoi récupérer.' },
        { zone: 'vitesse', reps: 8, dist: 50, rest: 45, note: 'Chaque 50 m doit rester vraiment rapide.' },
    ];

    // « 1:45 », « 1'45 », « 1.45 » ou « 105 » -> secondes
    function parsePace(txt) {
        const s = String(txt).trim().replace(/[’']/g, ':').replace(/"/g, '').replace(',', '.');
        if (/^\d+(\.\d+)?$/.test(s)) return parseFloat(s) >= 40 ? parseFloat(s) : NaN;
        const m = s.match(/^(\d{1,2})[:.](\d{1,2}(?:\.\d+)?)$/);
        if (!m || parseFloat(m[2]) >= 60) return NaN;
        return parseInt(m[1], 10) * 60 + parseFloat(m[2]);
    }

    // 105.3 -> 1'45"3 ; départs sans dixième -> 2'00
    function fmtTime(sec, tenths = true) {
        const r = tenths ? Math.round(sec * 10) / 10 : Math.round(sec);
        const m = Math.floor(r / 60), s = r - m * 60;
        const whole = Math.floor(s), t = Math.round((s - whole) * 10);
        return m + "'" + String(whole).padStart(2, '0') + '"' + (tenths && t ? t : '');
    }
    const fmtDepart = sec => Math.floor(sec / 60) + "'" + String(sec % 60).padStart(2, '0');

    // Départ = temps de nage + récupération, arrondi aux 5 s supérieures
    function compute(pace, factor, dist, rest) {
        const zonePace = Math.round(pace * factor * 10) / 10;          // au dixième, comme affiché
        const swim = Math.round(zonePace * dist / 100 * 10) / 10;
        const depart = Math.ceil((swim + rest) / 5) * 5;
        return { zonePace, swim, depart, realRest: depart - swim, per10: Math.floor(600 / depart) };
    }

    function render() {
        const pace = parsePace($('pace').value);
        const dist = parseInt($('dist').value, 10);
        const rest = parseInt($('rest').value, 10);
        const zoneKey = $('zone').value;
        $('distHead').textContent = dist;

        if (!pace || pace < 40 || pace > 300) {
            $('calcError').textContent = 'Allure non valide : entrez un temps au 100 m entre 0:40 et 5:00 (ex. 1:45).';
            $('calcError').classList.remove('d-none');
            $('mainValue').textContent = '—'; $('mainText').textContent = '';
            $('zonesBody').innerHTML = ''; $('examples').innerHTML = '';
            return;
        }
        $('calcError').classList.add('d-none');

        // Résultat principal (zone choisie)
        const zone = ZONES.find(z => z.key === zoneKey) || ZONES[1];
        const r = compute(pace, zone.factor, dist, rest);
        $('mainValue').textContent = dist + ' m départ ' + fmtDepart(r.depart);
        $('mainText').textContent = 'Nagez en ' + fmtTime(r.swim) + ' et repartez toutes les ' + fmtDepart(r.depart)
            + ' : ' + Math.round(r.realRest) + ' s de récupération réelle. Sur 10 minutes : '
            + r.per10 + (r.per10 > 1 ? ' répétitions.' : ' répétition.');

        // Tableau par zone
        const body = $('zonesBody'); body.innerHTML = '';
        ZONES.forEach(z => {
            const c = compute(pace, z.factor, dist, rest);
            const tr = body.insertRow();
            if (z.key === zone.key) tr.className = 'iv-row-active';
            [z.name, Math.round(z.factor * 100) + ' %', fmtTime(c.zonePace), fmtTime(c.swim), fmtDepart(c.depart), Math.round(c.realRest) + ' s']
                .forEach((v, i) => { const td = tr.insertCell(); td.textContent = v; if (i === 0) td.className = 'text-start'; });
        });

        // Exemples de séries
        $('exPace').textContent = fmtTime(pace);
        const ex = $('examples'); ex.innerHTML = '';
        EXAMPLES.forEach(e => {
            const z = ZONES.find(x => x.key === e.zone);
            const c = compute(pace, z.factor, e.dist, e.rest);
            const total = c.depart * e.reps;
            const col = document.createElement('div');
            col.className = 'col-md-6';
            col.innerHTML = '<div class="iv-example"><div class="fw-bold"></div><div class="small"></div><div class="small text-muted"></div></div>';
            col.querySelector('.fw-bold').textContent = z.name + ' : ' + e.reps + ' × ' + e.dist + ' m départ ' + fmtDepart(c.depart);
            col.querySelector('.small').textContent = 'Nage en ' + fmtTime(c.swim) + ', environ ' + Math.round(c.realRest)
                + ' s au mur, ' + Math.round(total / 60) + ' min au total.';
            col.querySelector('.text-muted').textContent = e.note;
            ex.appendChild(col);
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        // Liste des zones (Seuil par défaut)
        ZONES.forEach(z => {
            const o = document.createElement('option');
            o.value = z.key; o.textContent = z.name + ' (' + Math.round(z.factor * 100) + ' %)';
            if (z.key === 'seuil') o.selected = true;
            $('zone').appendChild(o);
        });
        ['pace', 'dist', 'rest', 'zone'].forEach(id => {
            $(id).addEventListener('input', render);
            $(id).addEventListener('change', render);
        });
        render();
    });
})();
</script>
@endpush
