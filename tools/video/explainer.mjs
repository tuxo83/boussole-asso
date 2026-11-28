/* THE EXPLAINER OF THE HOME PAGE, in French: what is said, line by line, and on which slide.
 * Each line is one take of the voice. `cue` is what the deck shows when the line starts (deck.html, window.cue):
 * 'slide-id' opens a slide, 'slide-id/n' reveals its n-th element. `gap`: the silence before the line, in seconds.
 * Only what Boussole does today is said: every sentence was checked against the code. */
export const lines = [
    { cue: 'hero', gap: 0.6, text: "Dans une association, tout repose sur quelques bénévoles." },
    { cue: 'hero/1', gap: 0.2, text: "Le site, d'un côté." },
    { cue: 'hero/2', gap: 0.1, text: "Les inscriptions dans un tableur." },
    { cue: 'hero/3', gap: 0.1, text: "Les cotisations dans un cahier." },
    { cue: 'hero/4', gap: 0.1, text: "Et des e-mails qui se perdent." },
    { cue: 'title', gap: 0.4, text: "Avec Boussole, tout est au même endroit." },
    { cue: 'title/1', gap: 0.1, text: "Le site de votre association, et tout ce qui se passe derrière." },

    { cue: 'idea', gap: 1.0, text: "L'idée est simple." },
    { cue: 'idea/1', gap: 0.1, text: "Un seul site, chez l'hébergeur que vous avez déjà." },
    { cue: 'idea/2', gap: 0.1, text: "Une partie publique, pour vous faire connaître." },
    { cue: 'idea/3', gap: 0.1, text: "Un espace membres, pour s'inscrire et cotiser." },
    { cue: 'idea/4', gap: 0.1, text: "Et des espaces de travail, pour le bureau et les commissions." },

    { cue: 'members', gap: 1.0, text: "Pour les membres, tout est simple." },
    { cue: 'members/1', gap: 0.1, text: "Monique, soixante-quatorze ans, reçoit un lien par e-mail. Un clic, et elle est connectée." },
    { cue: 'members/2', gap: 0.1, text: "Léa se connecte avec son empreinte, depuis son téléphone." },
    { cue: 'members/3', gap: 0.1, text: "Hugo demande une place pour une activité, puis l'ajoute à son agenda." },
    { cue: 'members/4', gap: 0.1, text: "Et ce n'est pas le plus rapide qui gagne : les places sont attribuées à la clôture." },

    { cue: 'board', gap: 1.0, text: "Pour le bureau, c'est du temps gagné." },
    { cue: 'board/1', gap: 0.1, text: "Le trésorier voit qui est à jour. Un bouton relance les autres." },
    { cue: 'board/2', gap: 0.1, text: "Chaque comité, chaque projet a sa météo : à jour, en cours, en retard, ou bloqué." },
    { cue: 'board/3', gap: 0.1, text: "Le président voit d'un coup d'œil ce qui avance, et ce qui bloque." },
    { cue: 'board/4', gap: 0.1, text: "Les rappels partent tout seuls, avant chaque date clé." },

    { cue: 'yours', gap: 1.0, text: "Boussole n'est écrit pour aucune association en particulier." },
    { cue: 'yours/1', gap: 0.1, text: "Le nom, le logo, les couleurs, les pages : tout se règle dans le site." },
    { cue: 'yours/2', gap: 0.1, text: "Un club de sport, une troupe de théâtre, une amicale : chacun y trouve sa place." },

    { cue: 'data', gap: 1.0, text: "Les données de l'association restent chez vous." },
    { cue: 'data/1', gap: 0.1, text: "Aucune donnée bancaire." },
    { cue: 'data/2', gap: 0.1, text: "Deux ans après sa dernière cotisation, un ancien membre est effacé, avec votre accord." },
    { cue: 'data/3', gap: 0.1, text: "Et pour gérer l'association, il faut toujours une double vérification." },

    { cue: 'free', gap: 1.0, text: "Une précision importante." },
    { cue: 'free/1', gap: 0.1, text: "Boussole est gratuit, et son code est public." },
    { cue: 'free/2', gap: 0.1, text: "Ce n'est pas un service, ni un abonnement." },
    { cue: 'free/3', gap: 0.1, text: "Son code se lit librement, en ligne." },

    { cue: 'install', gap: 1.0, text: "Il vous faut seulement un hébergement web ordinaire, comme ceux à quelques euros par mois." },
    { cue: 'install/1', gap: 0.1, text: "Vous déposez un fichier, vous l'ouvrez, et l'assistant vous guide." },

    { cue: 'end', gap: 1.0, text: "Boussole. Le site de votre association, et tout ce qui se passe derrière." },
    { cue: 'end/1', gap: 0.2, text: "Rendez-vous sur boussole tiret asso point org." },
];

/* What the subtitles show where the voice spells something out. */
export const captions = {
    "Monique, soixante-quatorze ans, reçoit un lien par e-mail. Un clic, et elle est connectée.":
        "Monique, 74 ans, reçoit un lien par e-mail. Un clic, et elle est connectée.",
    "Rendez-vous sur boussole tiret asso point org.": "Rendez-vous sur boussole-asso.org",
};
