# Guide d'Entretien & Questionnaire de Recueil des Besoins
## Projet L3 (Laravel) — Système Web d'Évaluation des Enseignements (UTT-LOKO / ITER)

> **Objectif de l'entretien :** Recueillir les besoins réels de la Direction avant le développement de la nouvelle version sous **Laravel**, afin que la plateforme corresponde exactement au fonctionnement, aux règles de confidentialité et aux attentes pédagogiques de l'école (et serve de preuve d'enquête terrain devant le jury de soutenance L3).

---

### Informations sur l'entretien (à remplir sur place)
- **Date et heure :** ____ / ____ / 2026 à ____ h ____
- **Interlocuteur (Nom & Fonction exacte) :** _________________________________________
- **Établissement / Département :** UTT-LOKO — _______________________________________
- **Membres de l'équipe présents :** _________________________________________________
- **Durée estimée :** 25 à 35 minutes

---

## Partie 1 — Contexte actuel & Périmètre de l'école

*But : Comprendre comment l'école fonctionne aujourd'hui et qui sera réellement concerné par la plateforme.*

1. **Comment l'évaluation des enseignants et des cours se fait-elle actuellement à l'école ?**
   - [ ] Fiches papier distribuées en classe
   - [ ] Formulaire en ligne (Google Forms, Typeform, Microsoft Forms…)
   - [ ] Entretiens / réunions avec les délégués de classe
   - [ ] Pas encore de processus formalisé
   - *Précisions (difficultés rencontrées actuellement) :* _________________________________

2. **Quel doit être le périmètre exact de la plateforme ?**
   - [ ] Uniquement le **Département ITER** (Filières I, IMT, EEA)
   - [ ] **Toute l'université UTT-LOKO** (plusieurs départements / facultés / filières)
   - *Si plusieurs départements ou filières, lesquels ?* __________________________________

3. **Quels niveaux d'études doivent être pris en compte ?** *(Dans notre prototype actuel, seuls L1, L2, L3 existent alors que le cahier des charges mentionne L1 à M2)*
   - [ ] L1, L2, L3 uniquement
   - [ ] L1, L2, L3, M1, M2
   - [ ] Autres (BTS, Prépa, Licences professionnelles, Cours du soir…) : _________________
   - *La L1 est-elle bien en tronc commun sans filière, et la spécialisation (I / IMT / EEA) commence-t-elle en L2 ?* [ ] Oui  [ ] Non — *Précisions :* _______________

4. **À quelle fréquence souhaitez-vous lancer les campagnes d'évaluation ?**
   - [ ] À la fin de chaque **semestre** (S1 et S2)
   - [ ] À la fin de chaque **module / matière** (dès qu'un cours se termine)
   - [ ] Une fois par **année académique**
   - [ ] À la demande (campagnes ponctuelles)
   - *Faut-il pouvoir ouvrir plusieurs campagnes en même temps (ex. L1 et L3 simultanément) avec des dates automatiques de début et de fin ?* [ ] Oui  [ ] Non

---

## Partie 2 — Structure pédagogique (Cours, UE & Enseignants)

*But : Bien modéliser la base de données Laravel (relations Classes ↔ Filières ↔ UE/Matières ↔ Enseignants).*

5. **Comment sont organisés les cours que les étudiants doivent évaluer ?**
   - [ ] Par **Matière / ECUE** simple
   - [ ] Par **UE (Unité d'Enseignement)** regroupant plusieurs ECUE/matières
   - [ ] Distinction entre **CM (Cours Magistral)**, **TD** et **TP** (avec potentiellement des enseignants différents)

6. **Un même enseignant peut-il dispenser plusieurs matières et/ou intervenir dans plusieurs classes/filières ?**
   - [ ] Oui *(ex : un prof enseigne en L2 I et en L3 IMT)*
   - [ ] Non (un prof = une matière)
   - *Un même cours peut-il être assuré par plusieurs enseignants en binôme ?* [ ] Oui  [ ] Non

7. **Souhaitez-vous évaluer uniquement les enseignants vacataires, uniquement les permanents, ou tous les enseignants sans distinction ?**
   - [ ] Tous les enseignants
   - [ ] Distinction permanent / vacataire dans les statistiques
   - *Précisions :* ___________________________________________________________________

8. **L'école dispose-t-elle déjà de fichiers (Excel, CSV, logiciel de scolarité) contenant la liste des classes, matières, enseignants et étudiants ?**
   - [ ] Oui → *Pourrait-on prévoir un **import Excel/CSV** dans le site pour éviter la saisie manuelle ?*
   - [ ] Non, la saisie se fera directement dans l'interface d'administration.

---

## Partie 3 — Accès étudiant, Anonymat & Anti-fraude

*But : Choisir la méthode la plus pratique pour les étudiants tout en garantissant un anonymat réel et en empêchant les doubles votes ou les votes d'extérieurs.*

9. **Quelle méthode préférez-vous pour que l'étudiant accède au questionnaire sans pouvoir voter deux fois pour le même cours ?**
   - [ ] **Option A — Codes / Tokens anonymes à usage unique** *(générés par l'admin et distribués en salle sur papier, par délégué ou par QR Code)*
   - [ ] **Option B — Connexion par matricule ou email étudiant** *(l'étudiant se connecte pour voir automatiquement ses cours à évaluer, mais la base de données sépare techniquement son identité de ses réponses pour garantir l'anonymat)*
   - [ ] **Option C — Lien unique par email / WhatsApp** envoyé aux étudiants inscrits
   - *Pourquoi ce choix ?* ___________________________________________________________

10. **Faut-il un seuil minimum de répondants avant d'afficher les résultats d'un cours ?** *(Ex : si seulement 2 étudiants d'une petite classe répondent, l'enseignant pourrait deviner qui a écrit quoi)*
    - [ ] Oui, masquer les résultats en dessous de ____ réponses minimum (ex : 3 ou 5)
    - [ ] Non, afficher même s'il y a peu de réponses

11. **Où et comment les étudiants rempliront-ils le questionnaire selon vous ?**
    - [ ] Sur leur **smartphone** pendant 10 minutes dédiées en fin de cours (QR Code au tableau)
    - [ ] Depuis chez eux sur smartphone ou ordinateur pendant une fenêtre de quelques jours
    - [ ] En **salle informatique** de l'école sous supervision

---

## Partie 4 — Contenu du Questionnaire & Barème de Notation

*But : Valider les vraies questions que veut l'école (et résoudre les écarts entre le prototype actuel et le cahier des charges).*

12. **Quelles dimensions souhaitez-vous faire évaluer par les étudiants ?** *(Cochez celles à garder ou ajoutez les vôtres)*
    - [ ] **L'enseignement / le cours** (clarté du contenu, supports, niveau, volume horaire, pratique)
    - [ ] **L'enseignant** (maîtrise, pédagogie, ponctualité, disponibilité, interaction)
    - [ ] **L'organisation des cours** (emploi du temps, communication, planification des examens)
    - [ ] **Les infrastructures** (salles, vidéoprojecteurs, Wi-Fi/Internet, laboratoires, propreté)
    - [ ] **Autre(s) dimension(s) souhaitée(s) :** (ex. scolarité, encadrement, bibliothèque…) __________

13. **Quelle échelle de notation préférez-vous pour les questions fermées ?** *(Important : le cahier des charges indique 1 à 5, le prototype actuel utilise 0 à 10)*
    - [ ] **Échelle de 1 à 5** *(1 = Très insuffisant … 5 = Très satisfaisant — standard universitaire)*
    - [ ] **Note sur 10** *(0 à 10)*
    - [ ] **Note sur 20** *(comme les notes scolaires)*
    - [ ] **Oui / Non / Partiellement** pour certains critères précis

14. **L'école possède-t-elle déjà une fiche d'évaluation officielle (papier ou Word/PDF) dont nous devons reprendre exactement les questions ?**
    - [ ] Oui *(Demander une copie ou une photo du modèle existant !)*
    - [ ] Non, vous pouvez proposer un modèle validé ensuite par la Direction.

15. **Combien de questions maximum jugez-vous raisonnable pour qu'un étudiant réponde sérieusement jusqu'au bout ?**
    - *(Note : le prototype actuel comporte 40 questions par cours, ce qui peut être long si un étudiant a 8 matières à évaluer)*
    - [ ] Rapide : 10 à 15 questions (2–3 min/cours)
    - [ ] Standard : 15 à 25 questions (5 min/cours)
    - [ ] Détaillé : 25 à 40 questions
    - *Les questions sur l'organisation et les infrastructures doivent-elles être posées **une seule fois par semestre** (au niveau global) plutôt que répétées pour chaque matière ?* [ ] Oui  [ ] Non

16. **Concernant les commentaires libres des étudiants :**
    - Doivent-ils être [ ] Facultatifs  ou  [ ] Obligatoires ?
    - Faut-il une **modération par l'administration** avant que l'enseignant ne puisse les lire (pour filtrer les propos injurieux ou hors-sujet) ? [ ] Oui  [ ] Non

---

## Partie 5 — Rôles, Confidentialité & Accès aux Résultats

*But : Définir la matrice exacte des permissions (RBAC) dans Laravel.*

17. **Quels profils d'utilisateurs doivent exister sur la plateforme et que doit pouvoir faire chacun ?**
    - **Super Admin / Service Informatique :** gestion technique, comptes, sauvegardes
    - **Direction (Directeur Général / Directeur des Études) :** ___________________________
    - **Chef de Département (ex. ITER) :** _____________________________________________
    - **Responsable de Filière (I / IMT / EEA) :** ______________________________________
    - **Scolarité / Assistant(e) pédagogique :** ________________________________________
    - **Enseignant :** _________________________________________________________________
    - **Étudiant :** ___________________________________________________________________

18. **À quel moment un enseignant doit-il pouvoir consulter ses résultats ?**
    - [ ] **En temps réel** dès que les étudiants répondent
    - [ ] **Uniquement après la clôture de la campagne** et/ou validation par la Direction
    - [ ] **Jamais directement en ligne** (la Direction lui remet un rapport PDF en entretien)

19. **Que doit voir un enseignant dans son espace personnel ?**
    - [ ] Ses moyennes par critère et par cours
    - [ ] Les commentaires textuels des étudiants *(modérés ou bruts ?)*
    - [ ] Un comparatif anonyme avec la moyenne de la filière/département
    - [ ] Son historique d'évolution d'un semestre à l'autre
    - [ ] Possibilité de télécharger son propre bilan en PDF

20. **Un enseignant peut-il voir les notes des autres enseignants ?**
    - [ ] Non, strictement confidentiel (chacun ne voit que ses propres cours)
    - [ ] Autre règle : _________________________________________________________________

---

## Partie 6 — Tableau de Bord, Rapports & Aide à la Décision

*But : Concevoir des dashboards et exports PDF/Excel qui servent réellement au Directeur.*

21. **Quels indicateurs clés (KPI) souhaitez-vous voir en premier lorsque vous ouvrez votre tableau de bord ?** *(Numérotez vos 3 à 5 priorités)*
    - [ ] Taux de participation par classe / filière (nombre de répondants vs effectif réel)
    - [ ] Note moyenne globale par département, filière, classe, matière et enseignant
    - [ ] Classement / Top des meilleurs cours et **alertes automatiques** (ex : cours sous la moyenne)
    - [ ] Comparaison entre filières (I vs IMT vs EEA) ou entre semestres (S1 vs S2 / N vs N-1)
    - [ ] Synthèse des problèmes d'infrastructures et d'organisation les plus cités
    - [ ] Autre indicateur important pour vous : _________________________________________

22. **Quels formats de rapports officiels souhaitez-vous pouvoir exporter ?**
    - [ ] **PDF officiel** avec logo UTT-LOKO, en-tête académique, graphiques et signature/date (prêt pour les réunions pédagogiques ou dossiers d'accréditation)
    - [ ] **Excel (.xlsx) / CSV** pour retraitements internes
    - [ ] **Rapport individuel par enseignant** + **Rapport global par filière/département**

23. **Souhaitez-vous un module de suivi des actions après évaluation ?** *(Ex : enregistrer une décision ou un plan d'amélioration suite à une mauvaise note sur une salle ou un cours)*
    - [ ] Oui, ce serait très utile
    - [ ] Optionnel / Bonus (si le temps le permet)
    - [ ] Non nécessaire pour cette version

---

## Partie 7 — Contraintes Techniques, Déploiement & Adoption

*But : Anticiper les réalités techniques de l'école pour réussir la mise en production et la démo devant le jury.*

24. **Si le projet est retenu par l'école après la soutenance, comment envisagez-vous son hébergement ?**
    - [ ] Sur un serveur interne / réseau local de l'école (Intranet)
    - [ ] En ligne sur un hébergement web (accessible depuis Internet avec un nom de domaine UTT-LOKO)
    - [ ] À définir plus tard

25. **Souhaitez-vous des notifications automatiques (email ou autre) ?**
    - [ ] Rappel aux étudiants avant la fermeture d'une campagne
    - [ ] Notification aux enseignants quand leur bilan est disponible
    - [ ] Alerte à la Direction si le taux de participation est trop faible
    - [ ] Pas besoin de notifications pour le moment

26. **Avez-vous des exigences particulières en matière d'identité visuelle ou de charte graphique ?**
    - Logo officiel, couleurs institutionnelles UTT-LOKO / Groupe LOKO, mentions légales en pied de PDF…
    - *Remarques :* ____________________________________________________________________

27. **Question ouverte de clôture :**
    *« Selon vous, quelle serait LA fonctionnalité ou qualité indispensable qui ferait que vous adopteriez réellement cette plateforme à l'UTT-LOKO dès le prochain semestre ? »*
    > ________________________________________________________________________________
    > ________________________________________________________________________________
    > ________________________________________________________________________________

---

## Checklist avant de quitter le bureau du Directeur
- [ ] Récupérer (si elle existe) une **copie de la fiche d'évaluation papier actuelle** de l'école.
- [ ] Récupérer la **liste officielle des filières, niveaux et exemples de maquettes/UE** (pour utiliser de vraies données réalistes lors de la démo devant le jury).
- [ ] Récupérer le **logo officiel haute qualité** de l'UTT-LOKO / Groupe LOKO.
- [ ] Demander si un **test pilote** (sur une classe, par exemple votre propre promotion L3) est envisageable avant la soutenance — *argument en or devant le jury !*
- [ ] Remercier le Directeur et convenir d'une date pour lui **présenter les maquettes / le prototype Laravel** afin de valider que cela répond bien à ses attentes.
