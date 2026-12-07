{{--
    Thème bleu et blanc de Golmy (couleurs de l'écusson).
    Filament fournit les couleurs des boutons via ->colors() ; ces règles habillent le menu, le logo et la page de connexion.
--}}
<style>
    :root {
        --golmy-navy: #0b1f7a;
        --golmy-blue: #1428a0;
    }

    /* Logo */
    .golmy-brand { display: flex; align-items: center; gap: .6rem; height: 100%; }
    .golmy-brand img { height: 100%; width: auto; }
    .golmy-brand span { font-size: 1.15rem; letter-spacing: .02em; color: var(--golmy-navy); white-space: nowrap; }
    .golmy-brand strong { font-weight: 800; }

    /* Menu latéral bleu marine, texte blanc */
    .fi-sidebar { background: linear-gradient(180deg, var(--golmy-navy) 0%, var(--golmy-blue) 100%); }
    .fi-sidebar .fi-sidebar-header { background: #fff; }
    .fi-sidebar .fi-sidebar-group-label,
    .fi-sidebar .fi-sidebar-group-collapse-btn { color: rgb(255 255 255 / .65); }
    .fi-sidebar .fi-sidebar-item-label,
    .fi-sidebar .fi-sidebar-item-icon { color: #fff; }
    .fi-sidebar .fi-sidebar-item-btn:hover { background: rgb(255 255 255 / .12); }
    .fi-sidebar .fi-sidebar-item.fi-active > .fi-sidebar-item-btn { background: #fff; }
    .fi-sidebar .fi-sidebar-item.fi-active > .fi-sidebar-item-btn .fi-sidebar-item-label,
    .fi-sidebar .fi-sidebar-item.fi-active > .fi-sidebar-item-btn .fi-sidebar-item-icon { color: var(--golmy-navy); }

    /* Mention de l'association */
    .golmy-ausg { display: flex; align-items: center; gap: .75rem; font-size: .75rem; line-height: 1.3; }
    .golmy-ausg img { width: 3rem; height: 3rem; flex: none; border-radius: 9999px; background: #fff; }
    .golmy-ausg--sidebar { padding: 1rem; color: rgb(255 255 255 / .85); }
    .golmy-ausg--login { margin-top: 1.5rem; padding-top: 1.25rem; border-top: 1px solid #e5e7eb; color: #475569; }
    .golmy-ausg--login img { width: 3.5rem; height: 3.5rem; }

    /* Page de connexion : fond bleu, carte blanche */
    .fi-simple-layout { background: radial-gradient(circle at top, var(--golmy-blue) 0%, var(--golmy-navy) 70%); }
    .fi-simple-layout .golmy-brand span { font-size: 1.5rem; }

    /* Classements */
    .golmy-scroll { overflow-x: auto; }
    .golmy-standings { width: 100%; border-collapse: collapse; font-size: .875rem; }
    .golmy-standings th { padding: .5rem; color: #64748b; font-weight: 600; text-align: center; border-bottom: 2px solid var(--golmy-navy); }
    .golmy-standings td { padding: .5rem; text-align: center; border-bottom: 1px solid #e2e8f0; }
    .golmy-standings .golmy-team { text-align: left; font-weight: 600; }
    .golmy-standings .golmy-points { font-weight: 800; color: var(--golmy-navy); }
    .golmy-standings tr.golmy-qualified td { background: #eef2ff; }
    .golmy-standings tr.golmy-qualified td:first-child { box-shadow: inset 4px 0 0 var(--golmy-blue); }
    .golmy-legend { margin-top: .75rem; font-size: .75rem; color: #64748b; }

    /* Vainqueur */
    .golmy-winner { display: flex; align-items: center; gap: 1rem; padding: 1rem 1.25rem; border-radius: .75rem; color: #fff;
        background: linear-gradient(90deg, var(--golmy-navy), var(--golmy-blue)); }
    .golmy-winner-icon { width: 2.5rem; height: 2.5rem; color: #fde047; }
    .golmy-winner-label { font-size: .75rem; text-transform: uppercase; letter-spacing: .08em; opacity: .8; }
    .golmy-winner-name { font-size: 1.5rem; font-weight: 800; }

    /* Tableau final */
    .golmy-bracket { display: flex; gap: 1.5rem; overflow-x: auto; padding-bottom: .5rem; }
    .golmy-bracket-round { min-width: 13rem; display: flex; flex-direction: column; gap: .75rem; justify-content: space-around; }
    .golmy-bracket-round h3 { font-weight: 700; color: var(--golmy-navy); font-size: .875rem; }
    .golmy-bracket-game { border: 1px solid #cbd5e1; border-radius: .5rem; overflow: hidden; font-size: .875rem; background: #fff; }
    .golmy-bracket-game > div { padding: .35rem .6rem; }
    .golmy-bracket-game > div + div { border-top: 1px solid #e2e8f0; }
    .golmy-bracket-game .golmy-win { font-weight: 800; color: var(--golmy-navy); background: #eef2ff; }
    .golmy-bracket-score { font-size: .75rem; color: #64748b; text-align: center; background: #f8fafc; }
</style>
