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
</style>
