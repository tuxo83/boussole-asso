/* THE EXPLAINER OF THE HOME PAGE, in French: what is said, line by line, and on which slide.
 * Each line is one take of the voice. `cue` is what the deck shows when the line starts (deck.html, window.cue):
 * 'slide-id' opens a slide, 'slide-id/n' reveals its n-th element. `gap`: the silence before the line, in seconds.
 * The voice tells the story; it does not read the slides. Only what Boussole does today is said. */
export const lines = [
    { cue: 'open', gap: 1, text: "Voici Boussole : le site de votre association, et sa gestion." },
    { cue: 'open/1', gap: 0.2, text: "Les sorties." },
    { cue: 'open/2', gap: 0.9, text: "Les cotisations." },
    { cue: 'open/3', gap: 0.9, text: "Les membres." },
    { cue: 'open/4', gap: 0.9, text: "Les projets." },
    { cue: 'open/5', gap: 0.9, text: "Les comptes rendus." },
    { cue: 'open/6', gap: 0.9, text: "Et le site." },
    { cue: 'hero', gap: 1, text: "Aujourd'hui, tout est éparpillé." },
    { cue: 'hero/1', gap: 0.35, text: "Qui vient à la sortie ? On ne sait plus." },
    { cue: 'hero/2', gap: 0.35, text: "Les cotisations, on les relance à la main." },
    { cue: 'hero/3', gap: 0.35, text: "Les mots de passe, on les oublie." },
    { cue: 'hero/4', gap: 0.35, text: "Le bureau ne voit pas ce qui bloque." },
    { cue: 'hero/5', gap: 0.35, text: "Les comptes rendus se perdent." },
    { cue: 'hero/6', gap: 0.35, text: "Et le site, c'est encore un autre outil." },
    { cue: 'title', gap: 1, text: "Avec Boussole, tout est au même endroit." },
    { cue: 'title/1', gap: 0.35, text: "Un seul logiciel, pour le site et pour la gestion." },
    { cue: 'idea', gap: 1, text: "Il tient en quatre parties." },
    { cue: 'idea/2', gap: 0.35, text: "Une vitrine, pour vous faire connaître." },
    { cue: 'idea/3', gap: 0.35, text: "Un espace membres, pour les sorties." },
    { cue: 'idea/4', gap: 0.35, text: "Des espaces de travail : chaque comité y range ses projets et ses comptes rendus." },
    { cue: 'idea/5', gap: 0.35, text: "Et la gestion, pour savoir à tout moment qui vient et qui a payé." },
    { cue: 'pages', gap: 1, text: "Le site, vous l'écrivez vous-même." },
    { cue: 'pages/1', gap: 0.35, text: "Des titres, du texte, des images." },
    { cue: 'pages/2', gap: 0.35, text: "Créez une sortie : elle apparaît aussitôt sur l'accueil." },
    { cue: 'members', gap: 1, text: "Côté membres, rien à apprendre." },
    { cue: 'members/1', gap: 0.35, text: "Monique, soixante-quatorze ans, reçoit un lien par e-mail. Pas de mot de passe." },
    { cue: 'members/2', gap: 0.35, text: "Léa, sur son téléphone, donne son e-mail, puis son empreinte." },
    { cue: 'members/3', gap: 0.35, text: "Hugo s'inscrit à une sortie, et l'ajoute à son agenda." },
    { cue: 'members/4', gap: 0.35, text: "Et quand les places manquent, pas de course : à la clôture, priorité à ceux qui sont venus le moins souvent." },
    { cue: 'board', gap: 1, text: "Côté bureau, tout se voit d'un coup d'œil." },
    { cue: 'board/1', gap: 0.35, text: "Le trésorier n'écrit plus de relances : elles partent toutes seules." },
    { cue: 'board/2', gap: 0.35, text: "Chaque projet montre où il en est, et un rappel part avant chaque date clé." },
    { cue: 'data', gap: 1, text: "Les informations des membres restent chez vous, sur votre hébergement." },
    { cue: 'data/1', gap: 0.35, text: "Chaque bénévole n'en voit que sa part." },
    { cue: 'data/2', gap: 0.35, text: "Aucun numéro de carte ne passe par Boussole." },
    { cue: 'data/3', gap: 0.35, text: "Après deux ans sans cotisation, un ancien membre est effacé, avec votre accord." },
    { cue: 'data/4', gap: 0.35, text: "Une IA, avec la clé d'un membre, n'a jamais plus de droits que lui." },
    { cue: 'install', gap: 1, text: "Pour installer, un seul fichier." },
    { cue: 'install/1', gap: 0.35, text: "Vous le déposez chez votre hébergeur, vous l'ouvrez, et il installe tout." },
    { cue: 'install/2', gap: 0.35, text: "Un hébergement courant suffit, à quelques euros par mois. Les mises à jour se font par un script, ou par GitHub." },
    { cue: 'end', gap: 1, text: "Boussole. Le site de votre association, et sa gestion." },
    { cue: 'end/1', gap: 0.2, text: "Gratuit, fait par un bénévole. Rendez-vous sur boussole tiret asso point org." },
];

/* What the subtitles show where the voice spells something out. */
export const captions = {
    "Monique, soixante-quatorze ans, reçoit un lien par e-mail. Pas de mot de passe.":
        "Monique, 74 ans, reçoit un lien par e-mail. Pas de mot de passe.",
    "Gratuit, fait par un bénévole. Rendez-vous sur boussole tiret asso point org.": "Gratuit, fait par un bénévole. Rendez-vous sur boussole-asso.org",
};
