# Référentiel Maître de Cadrage, Normes CAMES/MESRS/ARTCI & Spécifications Laravel (L3)
## Système Web d'Évaluation des Enseignements — UTT-LOKO / Département ITER

> **Rôle de ce document :** Ce fichier constitue la **source unique de vérité** (*Single Source of Truth*) pour la conception et le développement sous **Laravel** du projet de **Licence 3**. Il fusionne :
> 1. Les décisions recueillies lors de l'entretien terrain du **10/12/2026** auprès de **M. GNENESSIO ROBERT**, **Directeur du Département ITER** ;
> 2. Les prescriptions officielles du **CAMES (CCI 2024–2028 & Note `139.2025`)**, du **MESRS / DGQE de Côte d'Ivoire (Référentiels 2018 & 2023, Guide CIAQ)**, des standards africains **ASG-QA**, des audits **CAMES/JointQA 2026** et de la **Loi ivoirienne n° 2013-450 (ARTCI)** ;
> 3. L'audit critique de l'ancien prototype Python/Flask (`app.py`) et l'architecture complète **MERISE / Eloquent MVC** du nouveau système sous **Laravel**.

---

## Sommaire
1. [Profil Institutionnel Officiel (Groupe LOKO, UTT-LOKO & Département ITER)](#1-profil-institutionnel-officiel-groupe-loko-utt-loko--département-iter)
2. [Synthèse Décisionnelle de l'Enquête Terrain (`M. GNENESSIO ROBERT`, 10/12/2026)](#2-synthèse-décisionnelle-de-lenquête-terrain-m-gnenessio-robert-10122026)
3. [Cadre Normatif CAMES, MESRS/DGQE Côte d'Ivoire, ASG-QA & Loi n° 2013-450 (ARTCI)](#3-cadre-normatif-cames-mesrsdgqe-côte-divoire-asg-qa--loi-n-2013-450-artci)
4. [Référentiel Complet du Questionnaire (> 45 Critères) & Table de Mapping CAMES](#4-référentiel-complet-du-questionnaire--45-critères--table-de-mapping-cames)
5. [Gouvernance RBAC (Zéro Login Enseignant), Parcours Étudiant, Anonymat & Statistiques](#5-gouvernance-rbac-zéro-login-enseignant-parcours-étudiant-anonymat--statistiques)
6. [Spécifications des Imports Excel Scolarité (`Q8`) & des 3 Exports Officiels (PDF CAMES, PDF CIAQ, Excel)](#6-spécifications-des-imports-excel-scolarité-q8--des-3-exports-officiels-pdf-cames-pdf-ciaq-excel)
7. [Audit Flask (`app.py`) → Architecture Cible Laravel (MCD/MLD 23 Tables & MVC)](#7-audit-flask-apppy--architecture-cible-laravel-mcdmld-23-tables--mvc)
8. [Organisation de l'Équipe L3 & État des Données Réelles du Projet](#8-organisation-de-léquipe-l3--état-des-données-réelles-du-projet)

---

## 1. Profil Institutionnel Officiel (Groupe LOKO, UTT-LOKO & Département ITER)

### 1.1. Fiche signalétique vérifiée de l'établissement
- **Groupe fondateur** : **Groupe LOKO** (fondé en **1948** par feu **José Dominique Loko**), réseau majeur de l'enseignement privé en Côte d'Ivoire regroupant 18 établissements secondaires et supérieurs, un centre de formation continue (**CAFORPLA**) et une plateforme de Formation Ouverte et à Distance (**FOAD** : `utt.groupeloko.online`, portail `groupe-loko.com`).
- **Université** : **Université Tertiaire et Technologique LOKO (UTT-LOKO)**, fondée en **2007**.
- **Localisation & contacts officiels** : Abidjan, **Marcory Zone 4C** (secteur Rue G 195 Benjamin Franklin / Rue des Bahias) — Tél. : `(+225) 27 21 35 36 07` / `(+225) 27 21 21 19 20` — Courriel : `utt@groupeloko.com`.
- **Accréditations & Assurance Qualité** :
  - Application intégrale du système **LMD** (*Licence – Master – Doctorat*, Arrêtés MESRS n° 248 et n° 249) ;
  - **29 offres de formation accréditées par le CAMES** ;
  - Classée **24e établissement national** à l'évaluation officielle **MESRS / DGQE 2023** avec la moyenne de **`14,88 / 20`** (*Mention « Bien »*) ;
  - Dotée d'un **Système de Management de la Qualité (SMQ)**, d'un **Manuel Qualité** et d'une **Cellule Interne d'Assurance Qualité (CIAQ)** coordonnée par un **RIAQ** (*Responsable Interne d'Assurance Qualité*).

### 1.2. Place du Département ITER dans l'architecture de l'UTT-LOKO
L'UTT-LOKO structure ses enseignements autour de **6 départements officiels** :
1. **ITER** — ***Informatique, Télécommunications, Électronique et Réseaux*** (**périmètre pilote de notre application**) ;
2. **GMPE** — *Géologie, Mines, Pétrole et Environnement* ;
3. **GCV** — *Génie Civil (Bâtiment et Travaux Publics)* ;
4. **IC-RH** — *Information, Communication et Ressources Humaines* ;
5. **SEG** — *Sciences Économiques et de Gestion* ;
6. **IAA** — *Industries Agroalimentaires*.

> **Conséquence architecturale pour Laravel :** Le périmètre actif validé par la Direction est centré sur le **Département ITER** (`Q2`), mais l'ajout d'une table racine `departements` dans la base de données permet à l'UTT-LOKO d'étendre ultérieurement la plateforme aux 5 autres départements **sans modifier une seule ligne de code**.

### 1.3. Structuration académique du cycle Licence à ITER (`Q2` & `Q3`)
L'exploitation croisée des **3 emplois du temps officiels 2026–2027** (`19/10/2026 au 20/02/2027`) et de la plateforme FOAD officielle (`https://utt.groupeloko.online`) confirme la structure exacte suivante (**9 classes / groupes réels**, sans filière `GE` conformément à `Q2`) :
- **Licence 1 (`L1` — Tronc commun sans filière `TC_L1`)** : divisée en **3 groupes** (**`L1-G1`**, **`L1-G2`**, **`L1-G3`**), avec des affectations parfois différenciées par groupe (ex. `STIT132` assuré par `M. AKOSSO` en G1/G3 et par `M. GONO` en G2).
- **Licence 2 (`L2`) et Licence 3 (`L3`)** : Répartition des étudiants dans les **6 classes des 3 filières technologiques** d'ITER (**`L2-INFO`**, **`L2-IMT`**, **`L2-EEA`**, **`L3-INFO`**, **`L3-IMT`**, **`L3-EEA`**, avec maintien d'ECUE transversaux en `Tronc commun` L2/L3) :
  - **`I`** : **Informatique** (génie logiciel, bases de données, développement web/mobile, systèmes, réseaux) ;
  - **`IMT`** : **Informatique, Microélectronique et Télécommunications** *(parfois abrégée `IM` sur la plateforme FOAD)* ;
  - **`EEA`** : **Électronique, Électrotechnique et Automatisme**.
- **Codification officielle LMD UTT-LOKO (UE → ECUE)** : **UE parente à 6 caractères (`STxxSU`)** regroupant des **ECUE à 7 caractères (`STxxSUE`)** — ex. **`STIT51`** (*Mathématiques de l'information*) → **`STIT511`** (*Théorie des graphes*) et **`STIT512`** (*Probabilités et statistiques*) ; **`STII53`** (*Bases, Frameworks et Pratique Logicielle*) → **`STII531`** (*Base et Frameworks* — `M. CAMARA`) et **`STII532`** (*Projet et pratique* — `M. CAMARA`). Le catalogue intégral (**38 UE, 63 ECUE, 22 enseignants, 108 affectations, 19 salles**) est consolidé dans [REFERENTIEL_UE_ECUE_ENSEIGNANTS_SALLES_ITER.md](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/REFERENTIEL_UE_ECUE_ENSEIGNANTS_SALLES_ITER.md) et dans `donnees_seeders_laravel/`.
- **Spécificité du public étudiant ITER** : En `L2`/`L3`, cohabitent des étudiants issus de la `L1` scientifique interne et des étudiants admis par **passerelles après un BTS** (*IDA, RIT, SEI, ELT*). Cette mixité rend indispensable le calcul de l'**écart-type ($\sigma$)** sur les questions de prérequis et de difficulté des cours.

### 1.4. Gouvernance du projet de Licence 3
- **Autorité métier & Interlocuteur de l'enquête terrain** : **M. GNENESSIO ROBERT**, **Directeur du Département ITER** (et signataire administratif institutionnel des fiches synthèses du département).
- **Professeur encadrant académique & Porteur du thème** : **M. CAMARA**.
- **Équipe de réalisation (Licence 3 Informatique — 5 membres)** :
  - **SIBY MODY** : Chef de projet & coordination générale ;
  - **SORE RAMATOU** : Analyste fonctionnelle, conformité CAMES/ARTCI & documentation ;
  - **TANAPO DJENEBA** : Développeuse Front-end (interfaces Blade Mobile-First & UX) ;
  - **TALL MADANI** : Développeur Back-end Laravel (sécurité, RBAC, anonymat, PDF/Excel) ;
  - **YAO DAH KOUAKOU** : Responsable Base de données (modélisation MERISE/Eloquent, migrations, seeders & tests automatisés).

---

## 2. Synthèse Décisionnelle de l'Enquête Terrain (`M. GNENESSIO ROBERT`, 10/12/2026)

Source primaire vérifiée : [Questionnaire_Entretien_Directeur_UTT_LOKO_ITER.docx](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/Questionnaire_Entretien_Directeur_UTT_LOKO_ITER.docx) — entretien réalisé le **`10/12/2026 à 12h04`** avec **M. GNENESSIO ROBERT**, Directeur du Département ITER (**15 réponses fermes** renseignées avant l'interruption des audiences, complétées par nos recherches normatives sur les 12 points restants).

### 2.1. Tableau intégral des 15 réponses du Directeur du Département ITER

| Réf. | Question posée | Réponse exacte de M. GNENESSIO ROBERT | Traduction directe dans le projet Laravel |
| :-: | :--- | :--- | :--- |
| **Q1** | Processus actuel d'évaluation à l'école | `✅ Pas encore de processus formalisé` | Mise en place d'un premier dispositif numérique structuré pour ITER et la CIAQ. |
| **Q2** | Périmètre exact de la plateforme | `✅ Uniquement le Département ITER (Filières I, IMT, EEA)` | Interface préconfigurée sur ITER (`I`, `IMT`, `EEA`), adossée à une table `departements` extensible. |
| **Q3** | Niveaux d'études concernés | `✅ Licence uniquement (L1, L2, L3)` + *L1 tronc commun sans filière et spécialisation dès L2 ?* `✅ Oui` | **Corrige l'ancien CDC provisoire** (qui citait M1/M2) : périmètre strict **L1 (tronc commun), L2 et L3 (`I`, `IMT`, `EEA` + ECUE transversaux)**. |
| **Q4** | Fréquence de lancement des campagnes | `✅ À la demande (campagnes ponctuelles)` | Ouverture et clôture manuelles **à la demande** par la Direction/Admin sur tout ou partie des cours d'un semestre. |
| **Q5** | Granularité des cours évalués | `✅ Par Matière / ECUE simple` | L'étudiant évalue chaque **ECUE (Matière)** via un formulaire unique (rattaché en BDD à son **UE** et à ses crédits **CECT**). |
| **Q6** | Multi-affectation des enseignants | `✅ Oui (un enseignant intervient dans plusieurs classes et/ou sur plusieurs matières)` | Relation **Many-to-Many** obligatoire via une table pivot `affectations` (`annee`, `semestre`, `classe_id`, `filiere_id`, `ecue_id`, `enseignant_id`). |
| **Q7** | Catégories d'enseignants évalués | `✅ Tous les enseignants sans distinction` | Tous les **enseignements** (assurés par des permanents ou vacataires) sont enregistrables et évaluables *(voir articulation avec Q27 en § 2.2)*. |
| **Q8** | Existence de fichiers à la scolarité | `✅ Oui — prévoir un import Excel / CSV dans Laravel pour éviter la double saisie` | Module obligatoire d'**import Excel (`.xlsx`) et `.csv`** aligné sur les **4 CSV réels** (enseignants, maquettes UE/ECUE, affectations, classes et salles) avec gabarits téléchargeables. |
| **Q12** | Dimensions d'évaluation retenues | `✅` **1.** L'enseignement / le cours<br>`✅` **2.** L'enseignant<br>`✅` **3.** L'organisation des cours<br>`✅` **4.** Les infrastructures | Couverture intégrale des **4 axes** du sujet — en respectant la consigne stricte de **M. CAMARA** : l'évaluation porte sur **la dispensation pédagogique de l'enseignement** (ponctualité, clarté, adéquation contenu/objectifs) et **jamais sur la personne de l'enseignant**. |
| **Q14** | Existence d'une fiche papier officielle | `✅ Oui (...) MAIS OBSELETE` *(ajouté en gras rouge)* | Légitime le remplacement de l'ancien support papier obsolète par la **grille officielle CAMES 2024–2028 enrichie des critères ITER**. |
| **Q15** | Nombre maximal de questions souhaité | Ajout personnalisé : `✅ PLUS` *(> 40 questions)* | Couverture exhaustive de **45 à 48 critères** découpés intelligemment en 2 volets pour éviter l'abandon étudiant (§ 2.2 & Section 4). |
| **Q16** | Gestion des commentaires libres | `✅ Affichage direct sans modération préalable` | Lecture directe des verbatims par la Direction/Évaluateur désigné en back-office *(jamais par l'enseignant en ligne, cf. Q18/Q19)*. |
| **Q18** | Moment où l'enseignant voit ses résultats | `✅ Jamais directement en ligne (la Direction lui remet son bilan PDF en entretien)` | **Règle d'or métier** : remise humaine du PDF officiel par le Directeur du Département ITER lors d'un entretien pédagogique. |
| **Q19** | Contenu de l'espace personnel enseignant | Ajout personnalisé : `✅ JAMAIS` | **Suppression totale de tout compte, login ou tableau de bord enseignant en ligne** (correction majeure par rapport à `app.py`). |
| **Q20** | Visibilité croisée entre enseignants | Réponse saisie : `NON` | Cloisonnement strict des bilans individuels ; aucune comparaison nominative publique. |
| **Q25** | Notifications automatiques (e-mail / SMS) | `✅ Pas besoin de notifications pour le moment` | Pas d'envoi d'e-mails/SMS automatiques requis ; pilotage visuel des taux de participation sur le dashboard. |
| **Q26** | Contraintes particulières de charte PDF | Réponse saisie : `NON` | Utilisation sobre du logo officiel UTT-LOKO (`utt_loko_logo.png`) et respect strict de la mise en page officielle CAMES. |
| **Q27** | **Condition n°1 d'adoption dès le prochain semestre** | **`PRATIGUER CE GENRE DE CHOSE SUR DES ENSEIGNANTS PERMANETS`** | **Priorité stratégique absolue** : permettre l'évaluation probante des **enseignements assurés par les enseignants permanents** pour leurs dossiers de promotion **CAMES (CCI)**. |

---

### 2.2. Résolution argumentée des 5 tensions apparentes

1. **`Q7` (*Tous les enseignants sans distinction*) vs `Q27` (*Pratiquer ce genre de chose sur des enseignants permanents*)** :
   - **Preuve normative CAMES** : Le *Guide d'Évaluation des Enseignants-Chercheurs du CAMES 2024–2028* (PDF p. 24 / Guide p. 21) stipule : *« Un vacataire, quelle que soit son ancienneté, n'est éligible à aucune candidature sur une quelconque liste d'aptitude du CAMES. »* Seuls les **enseignants permanents** candidats aux grades CAMES (`LAFMA`, `LAFMC`, `LAFPT`) doivent obligatoirement joindre une *Fiche synthèse d'évaluation des enseignements* à leur dossier depuis 2025. En parallèle, la référence **`R.1.4.6`** du MESRS/DGQE (Juillet 2023, p. 38) impose à la CIAQ d'évaluer l'ensemble des cours (vacataires inclus) pour l'accréditation des filières.
   - **Solution Laravel** : Enregistrer le champ `statut` (`permanent`, `vacataire`, `associe`) sur chaque enseignant. Le Directeur peut lancer en 1 clic soit une **campagne ciblée « Enseignants Permanents (Dossier CAMES) »** (`Q27`), soit une **campagne globale semestrielle** (`Q7`), avec activation du bouton **`Exporter Fiche Synthèse CAMES CCI (PDF)`** pour les permanents.

2. **`Q16` (*Affichage direct sans modération préalable*) vs Éthique universitaire & synthèse CAMES** :
   - **Cohérence totale grâce à `Q18` & `Q19` (`JAMAIS` d'accès enseignant en ligne)** : Puisqu'aucun enseignant ne se connecte au site, les commentaires bruts ne sont jamais exposés brutalement à l'enseignant. Ils s'affichent directement pour le **Directeur d'ITER** et l'**Évaluateur désigné**, qui disposent d'une simple case *« Masquer à l'impression (propos hors charte) »* (moins de **0,4 %** des verbatims selon l'enquête nationale *Cahier RésoSup n°7*, p. 53) avant de rédiger la synthèse qualitative des **3 encadrés** de la Fiche synthèse PDF remise en entretien (`Q18`).

3. **`Q15` (`PLUS` de 40 questions) vs Risque d'abandon sur smartphone** :
   - La grille officielle CAMES contient déjà **26 questions fermées + 3 questions ouvertes = 29 items** centrés sur le Cours et l'Enseignant (Axes 1 et 2). En ajoutant les items indispensables de l'**Axe 3 (Organisation)**, de l'**Axe 4 (Infrastructures & Labos TP `I / IMT / EEA`)** et **2 items technologiques clés** (usage des NTIC/simulateurs et délais de remise des notes), on atteint **45 à 48 critères** — exactement le **`PLUS` (> 40)** voulu par M. GNENESSIO ROBERT.
   - **Architecture ergonomique en 2 volets** (modèle validé par l'Université Bourgogne Europe et recommandé par les experts CAMES/JointQA 2026 EEE + EPE) :
     - **Volet A (par ECUE)** : 28 à 31 questions fermées rapides + 3 ouvertes facultatives (~3 à 4 min par matière) ;
     - **Volet B (Semestriel transversal)** : 14 questions fermées + 2 ouvertes sur l'**Organisation générale et les Infrastructures du campus Marcory**, rempli **une seule fois par semestre/campagne** par l'étudiant (évite de lui redemander 10 fois la qualité du Wi-Fi et de la bibliothèque s'il évalue 10 matières !).

4. **`Q4` (*Campagnes ponctuelles à la demande*) vs Rejet des évaluations *ad hoc* non représentatives en audit CAMES/JointQA** :
   - Lors de l'audit CAMES/JointQA d'avril 2026 à l'Université Alassane Ouattara (Rapport UAO, p. 20), les experts ont rejeté les mini-sondages *ad hoc* réalisés auprès de seulement 3 étudiants juste avant une candidature CAMES.
   - **Solution Laravel** : Conserver la souplesse d'ouverture **à la demande** (`Q4`), tout en intégrant automatiquement les **garde-fous probants** : affichage du ratio `Répondants / Effectif inscrit`, blocage sous le seuil d'anonymat **`N < 5`**, badge d'alerte statistique si taux **`< 35 %`**, respect du plafond officiel CAMES **`N ≤ 50`**, et règle métier de **clôture avant publication des notes d'examen**.

5. **`Q1` (*Pas de processus formalisé*) vs `Q14` (*Fiche existante MAIS OBSOLÈTE*)** :
   - Une ancienne fiche papier existait par le passé mais n'était plus exploitée (`MAIS OBSELETE`), laissant le département ITER sans processus actif ni outillage statistique.

6. **Cadrage pédagogique M. CAMARA — Double regard sur l'enseignement (et non sur la personne de l'enseignant)** :
   - L'application n'évalue **jamais la personne de l'enseignant** : elle évalue **l'enseignement dispensé et reçu (ECUE)**.
   - Elle croise **deux regards complémentaires** : **(a)** le retour anonyme des **étudiants** (via jetons jetables sur `/evaluer`) sur ce qui se vit en salle (ponctualité/assiduité constatée, clarté, adéquation contenu/objectifs, supports, TP) et **(b)** le contrôle administratif des **fiches de séquence (`fiches_sequences`)** déposées en fin de cours à la **Direction ITER / RF** (statut et date de dépôt, complétude des champs, volume horaire prévu vs réalisé, couverture des notions prévues au programme).

---

### 2.3. Décisions optimales retenues pour les 12 questions non renseignées lors de l'entretien

| Réf. | Point laissé vierge dans le `.docx` | Décision retenue pour Laravel | Justification normative / terrain |
| :-: | :--- | :--- | :--- |
| **Q9** | Mode d'accès étudiant & anti-double-vote | **100 % anonyme par Jeton jetable de campagne (`pass` 8 car. + QR local, sans matricule ni table `etudiants` en base)** | Garantit un anonymat irréversible (*Privacy by Design* ARTCI) : zéro donnée personnelle étudiante stockée ; un coupon par étudiant couvre tous les volets ouverts de sa classe puis s'auto-détruit (`is_epuise = true`). |
| **Q10** | Seuil minimal de répondants (*k-anonymat*) | **`N ≥ 5` répondants minimum** (paramétrable par l'admin) | Standard universitaire (*UBE/CIPE* p. 7–8, *UQAT* p. 13) protégeant les petits effectifs de spécialité en L3. |
| **Q11** | Conditions matérielles de passation | **10–15 min encadrées en fin de cours / salle info campus Marcory (coupons PDF/QR, hors présence de l'enseignant) ou smartphone ultra-léger `< 100 Ko`** | Contourne l'obstacle du forfait mobile étudiant identifié par l'audit CAMES/JointQA UAO 2026 (p. 20) et vise 58–71 % de participation (*RésoSup* p. 50). |
| **Q13** | Échelle de notation fermée | **Échelle officielle CAMES à 4 niveaux** (*Pas du tout satisfaisant, Peu satisfaisant, Satisfaisant, Très satisfaisant*) + *Non concerné / Sans objet* | Compatibilité 100 % native (sans distorsion mathématique) avec les 4 colonnes de la *Fiche synthèse* CAMES CCI 2024–2028 (Guide VF p. 66–70). |
| **Q15-bis** | Séparation du bloc Organisation & Infrastructures | **`Oui` — Volet B transversal rempli 1 seule fois par campagne semestrielle** | Supprime la lassitude de répétition tout en couvrant > 45 critères (`Q15 : PLUS`). |
| **Q16-bis** | Caractère facultatif ou obligatoire des champs texte | **Questions ouvertes facultatives** (questions fermées obligatoires avec choix *Non concerné* possible) | Rendre 3 à 5 champs texte obligatoires provoque l'abandon ou des saisies parasites (« RAS », « ... ») — défaut constaté dans `app.py`. |
| **Q17** | Matrice des profils utilisateurs (RBAC) | **4 rôles back-office** : `admin_scolarite`, `direction_iter`, `evaluateur_responsable`, `ciaq` (**0 rôle enseignant connecté**) | Respecte la séparation des fonctions de la Note CAMES `139.2025`, la gouvernance CIAQ/MESRS et l'Art. 41 de la Loi 2013-450. |
| **Q21** | KPIs prioritaires du tableau de bord | **1.** Taux de participation (`%` vs seuil `35 %`) ; **2.** Scores `/4` & satisfaction `%` par axe/filière ; **3.** Suivi des enseignants permanents CAMES ; **4.** Alertes cours `< 2,5/4` ou forte dispersion $\sigma$ ; **5.** Priorités Infrastructures/TP | Couvre simultanément le pilotage du Directeur d'ITER et les indicateurs exigés par la CIAQ/MESRS. |
| **Q22** | Formats d'exports officiels | **1.** PDF *Fiche Synthèse CAMES CCI* ; **2.** PDF *Rapport Consolidé Filière/Direction/CIAQ* ; **3.** Excel (`.xlsx`) / `.csv` anonymisé | Répond à la fois aux dossiers CAMES des permanents (`Q27`) et aux preuves `C.1.4.6.4` de la DGQE. |
| **Q23** | Suivi post-évaluation (Plan d'action) | **Inclus : module léger de suivi PDCA + variables contextuelles du cours** | Couvre directement l'élément de preuve officiel **`C.1.4.6.5`** exigé par la DGQE (*Rapport de suivi de la mise en œuvre des recommandations*). |
| **Q24** | Mode d'hébergement cible | **Déploiement hybride Serveur Local / Intranet Campus Marcory + Web HTTPS hébergé dans l'espace CEDEAO** | Zéro consommation data mobile en salle info + dispense d'autorisation préalable ARTCI de transfert hors CEDEAO (`Art. 26` Loi 2013-450). |
| **Checklist** | Pièces internes restantes | Logos officiels déjà disponibles dans `static/assets/utt_loko_logo.png` ; maquettes ECUE alimentables par Seeder + Import Excel `Q8` | Autonomie complète de l'équipe L3 pour l'alimentation et les tests de la base de données. |

### 2.4. Tri critique des documents du dossier `recherches/`
- **26 documents officiels retenus et exploités** : Textes CAMES CCI 2024–2028 (`Guide VF` 80 p., extrait `Fiche synthèse`, `Note d'information 139.2025`), Référentiels CAMES 2014, Référentiels MESRS/DGQE 2018 (`ROF-01`) & Juillet 2023, Guide CIAQ 2019, ASG-QA, Rapports d'audit CAMES/JointQA 2026 (`UAO` et `INP-HB`), `Cahier RésoSup n°7`, dispositifs `UBE`, `UQAT`, `UGB`, `ULPGL`, `UCA`, présentation CAMES `ACQF 2021`, `Loi n° 2013-450` et formulaire `ARTCI`. *(Attention : `criteres_2024_2028.pdf` [66 p.] est une pré-version de 2023 sans annexes ; toujours citer `Guide_evaluation-Enseignants-Chercheurs-CAMES-2024-2028-VF.pdf` [80 p.]).*
- **2 documents internes nuancés et recadrés** : Dans `recherches/recherche des autres membres du groupe/`, les fichiers `Specifications_evaluation_enseignements_reformule.pdf` et `Systeme_web_evaluation_ITER.pdf` affirment à tort qu'il ne s'agit *« pas d'une plateforme de vote ou de notation par les étudiants »* et ajoutent un espace connecté pour l'enseignant. La suppression de l'acteur étudiant et le login enseignant restent écartés (contraires au cadrage de M. CAMARA, aux réponses `Q9–Q19` de M. GNENESSIO ROBERT, à l'annexe CAMES p. 66 et à `R.1.4.6` du MESRS). En revanche, conformément au **cadrage de M. CAMARA**, **le contrôle administratif de l'exécution du cours est bien intégré** via la table **`fiches_sequences`** pilotée par la Direction ITER / RF (dépôt, complétude, heures réalisées vs prévues et notions couvertes).

---

## 3. Cadre Normatif CAMES, MESRS/DGQE Côte d'Ivoire, ASG-QA & Loi n° 2013-450 (ARTCI)

### 3.1. Les 7 règles impératives du CAMES (CCI 2024–2028 & Note `139.2025`) codées dans Laravel

Sources : [Guide_evaluation-Enseignants-Chercheurs-CAMES-2024-2028-VF.pdf](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/recherches/A.%20Textes%20CAMES%2C%20MESRS%20C%C3%B4te%20d%27Ivoire%20et%20Assurance%20Qualit%C3%A9%20Africaine/Guide_evaluation-Enseignants-Chercheurs-CAMES-2024-2028-VF.pdf) (p. 13, 23–24, 32–34, 53–55, 66–71) et [Note-Information-du-CAMES.pdf](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/recherches/A.%20Textes%20CAMES%2C%20MESRS%20C%C3%B4te%20d%27Ivoire%20et%20Assurance%20Qualit%C3%A9%20Africaine/Note-Information-du-CAMES.pdf) (`Réf. 139.2025/CAMES/SG/KP` du 30 septembre 2025, signée par le Secrétaire Général du CAMES, Prof. Souleymane KONATÉ).

1. **Obligation effective dès la session 2025** pour tous les candidats aux listes d'aptitude **`LAFMA`** (Maître-Assistant), **`LAFMC`** (Maître de Conférences) et **`LAFPT`** (Professeur Titulaire), en particulier devant les **CTS Sciences et Techniques de l'Ingénieur (`STI`)** et **Mathématiques-Physique-Chimie (`MPC`)** couvrant le département ITER (soumission numérique sur `https://cames.online` du 15 décembre au 15 février).
2. **Éligibilité réservée aux enseignants permanents** (Guide VF p. 24) : les vacataires ne peuvent pas postuler aux listes d'aptitude du CAMES.
3. **Échantillon maximal de 50 étudiants (`N ≤ 50`)** (Guide VF p. 13) : l'évaluation porte sur un échantillon *« adapté à l'effectif de la classe, mais n'excédant pas 50 »*. Si plus de 50 étudiants répondent (ex. amphi `L1`), Laravel conserve la totalité des réponses pour le tableau de bord interne CIAQ, mais propose un tirage aléatoire reproductible (avec graine horodatée dans le journal d'audit) de **50 fiches** pour l'export strict de la `Fiche synthèse` CAMES.
4. **Séparation stricte des deux évaluateurs** (Note `139.2025`, Points 2 & 3) : l'**Évaluateur des enseignements** (responsable désigné pour dépouiller et synthétiser les fiches des étudiants) **doit obligatoirement être une personne différente** de l'**Évaluateur pédagogique** (enseignant de rang supérieur signant le rapport d'activité pédagogique du candidat) et bien sûr différente de l'enseignant titulaire du cours évalué.
5. **Antériorité obligatoire de la lettre de désignation** (Note `139.2025`, Point 3) : la lettre officielle désignant l'Évaluateur des enseignements est téléversée au dossier CAMES et **sa date de signature doit être strictement antérieure à la date de signature de la Fiche synthèse** (`date_signature_lettre < date_fiche_synthese`). *Laravel vérifie et bloque automatiquement toute génération PDF violant cette règle.*
6. **Primauté de la fonction sur le grade pour la signature administrative** (Guide VF p. 23 & 71) : *« Dans le cadre d'une signature administrative requise, la fonction prime sur le grade. »* La `Fiche synthèse` comporte l'engagement `☐ Je déclare respecter le Code d'Éthique et de Déontologie du CAMES` et le double bloc de signature : **Évaluateur désigné** (gauche) et **Directeur du Département ITER / Directeur d'UFR — M. GNENESSIO ROBERT** (droite).
7. **Finalité exclusivement formative et non classante** (Guide VF p. 68 `N.B.` & Note `139.2025`, Point 4) : *« Cette évaluation est qualitative et vise à aider le candidat à améliorer ses enseignements. Elle ne doit en aucun cas servir pour le classement des candidats. »*

---

### 3.2. Alignement avec les référentiels MESRS / DGQE Côte d'Ivoire (Juillet 2023) & CAMES Qualité 2014

Dans le référentiel national révisé [730113000-Referentiels-d-evaluation-revises-DGQE-juillet-2023.pdf](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/recherches/730113000-Referentiels-d-evaluation-revises-DGQE-juillet-2023.pdf) (p. 37–38, succédant au `ROF-01` de 2018) et les [Référentiels Qualité du CAMES 2014](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/recherches/500930040-Referentiels-Qualite-Du-CAMES-2014.pdf) (`Réf. A.3.5` & `A.3.6`, p. 24, 58–59), l'accréditation des offres de formation d'ITER repose sur **`R.1.4.5`** (*évaluation régulière des enseignements*) et **`R.1.4.6`** (*évaluation des enseignements par les étudiants*). Notre application Laravel produit nativement les **5 éléments de preuve exigés par les experts DGQE/CAMES** :

| Code DGQE (2023) | Élément de preuve officiel exigé en audit d'accréditation | Fonctionnalité correspondante dans notre site Laravel |
| :---: | :--- | :--- |
| **`C.1.4.6.1`** | Document décrivant les objectifs de l'évaluation, rapports et retours aux acteurs | Page publique *Charte & Objectifs de l'EEE* + Rapports PDF datés pour les entretiens Direction (`Q18`). |
| **`C.1.4.6.2`** | Fiche d'évaluation mentionnant explicitement les critères pris en compte | Export PDF vierge du référentiel de questions Volet A (CAMES + ITER) et Volet B (Organisation & Infrastructures). |
| **`C.1.4.6.3`** | Document précisant objectifs, critères et modalités de participation des étudiants | Bandeau d'accueil de chaque campagne + notice légale Art. 28 + protocole d'anonymat affiché avant soumission. |
| **`C.1.4.6.4`** | **Fiches d'évaluation renseignées et rapports d'évaluation consolidés** | Base `soumissions_anonymes` + Exports **PDF Rapport de Filière (`I`, `IMT`, `EEA`)** et **Fiche Synthèse CAMES**. |
| **`C.1.4.6.5`** | **Rapport de suivi de la mise en œuvre des recommandations issues des évaluations** | Module **Plan d'Action & Suivi PDCA** (constat → mesure décidée par la Direction → responsable → statut) exportable en PDF pour la CIAQ. |

*Rappel norme LMD CAMES (Référentiel 2014 p. 27) utilisée dans la question #14 :* **`1 crédit CECT = 10h d'enseignement présentiel (CM/TD/TP) + 10 à 20h de travail personnel étudiant (TPE), soit 20 à 30 heures de charge totale`** (1 semestre = 30 CECT sur 14 à 16 semaines).

---

### 3.3. Conformité Juridique Ivoirienne — Loi n° 2013-450, Loi n° 2013-546 & ARTCI

Sources : [2013-06-19_Loi_2013-450_Protection_données_personnelles.pdf](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/recherches/B.%20Guides%20de%20conception%20web%20d%27EEE%2C%20questionnaires%20mod%C3%A8les%20et%20textes%20l%C3%A9gaux%20ivoiriens/2013-06-19_Loi_2013-450_Protection_donn%C3%A9es_personnelles.pdf) et [DEMANDE-DAUTORISATION-PREALABLE-1307201.pdf](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/recherches/B.%20Guides%20de%20conception%20web%20d%27EEE%2C%20questionnaires%20mod%C3%A8les%20et%20textes%20l%C3%A9gaux%20ivoiriens/DEMANDE-DAUTORISATION-PREALABLE-1307201.pdf).

1. **Double protection des personnes concernées (`Art. 1`)** : Les étudiants sont protégés par une **anonymisation irréversible à la source**, tandis que les enseignants (dont les bilans sont nominatifs) sont protégés par le cloisonnement strict des habilitations (`Q18/Q19/Q20`).
2. **Souveraineté des données dans l'espace CEDEAO (`Art. 1`, `Art. 7` & `Art. 26`)** : Tout État hors CEDEAO est juridiquement un *« pays tiers »* nécessitant une autorisation préalable lourde de l'ARTCI. L'application Laravel est donc conçue pour un déploiement **sur serveur local du campus UTT-LOKO Marcory (LAN/Intranet)** ou sur un hébergeur situé en Côte d'Ivoire / espace CEDEAO.
3. **Interdiction des décisions purement automatisées (`Art. 25`)** : Aucune décision produisant des effets juridiques ou évaluant le comportement professionnel d'un enseignant ne peut reposer sur un score algorithmique automatique. Le système **ne classe pas les enseignants** et sert exclusivement de support à l'**entretien humain avec le Directeur du Département ITER (`Q18`)**.
4. **Transparence & Droits des personnes (`Art. 16–19` & `Art. 28–36`)** : La page `/evaluer` affiche directement (sans connexion) les mentions obligatoires de l'`Art. 28` (responsable du traitement UTT-LOKO, finalité pédagogique et CAMES, **absence totale de collecte nominative étudiante**, destinataires habilités, durée de conservation de 5 ans alignée sur les cycles d'accréditation CAMES).
5. **Traçabilité, Sécurité & Valeur probante (`Art. 40–41` & Loi n° 2013-546)** : Mots de passe hashés (`bcrypt`/`argon2id`), CSRF/XSS/SQLi natifs Eloquent, table `audit_logs` journalisant toutes les actions administratives (sans jamais tracer le contenu d'un vote étudiant), et calcul d'une **empreinte cryptographique `SHA-256`** inscrite au pied de chaque PDF officiel généré.

---

## 4. Référentiel Complet du Questionnaire (> 45 Critères) & Table de Mapping CAMES

### 4.1. Échelle officielle unique de notation (4 niveaux CAMES + Sans objet)

Toutes les questions fermées utilisent l'**échelle paire officielle du CAMES** (Guide VF p. 66–70), éliminant la valeur refuge centrale :

| Code interne | Libellé affiché à l'étudiant (et colonne CAMES) | Poids analytique (interne CIAQ /4) | Traitement dans la `Fiche synthèse` CAMES |
| :-: | :--- | :-: | :--- |
| **`1`** | **Pas du tout satisfaisant** | `1 / 4` | Comptabilisé en colonne 1 (`n₁` et `%`) |
| **`2`** | **Peu satisfaisant** | `2 / 4` | Comptabilisé en colonne 2 (`n₂` et `%`) |
| **`3`** | **Satisfaisant** | `3 / 4` | Comptabilisé en colonne 3 (`n₃` et `%`) |
| **`4`** | **Très satisfaisant** | `4 / 4` | Comptabilisé en colonne 4 (`n₄` et `%`) |
| **`NULL`** | **Non concerné / Sans objet** | *Exclu du dénominateur* | Exclu du dénominateur de la ligne concernée |

---

### 4.2. Volet A — Évaluation par Matière / ECUE (`31 à 34 items`, rempli 1 fois par ECUE)

#### A.1. Socle Officiel CAMES CCI 2024–2028 (26 questions fermées + 3 questions ouvertes — Verbatim)

> **Règle critique d'ingénierie découverte dans les textes officiels CAMES (`Guide VF` p. 66–67 vs p. 68–70) :**
> La *Fiche d'évaluation anonyme* remplie par l'étudiant comporte **26 critères fermés** (dont **5** dans la rubrique *1. CONTENU*), tandis que la *Fiche synthèse* officielle jointe au dossier CAMES du candidat n'en comporte que **25** (seulement **4** dans *1. CONTENU* : l'item **`CAMES-04`** *« Je sais ce que je dois apprendre et sur quoi je serais jugé à l'examen »* n'est pas repris dans le tableau de synthèse officiel CAMES).
> **Comportement exact dans Laravel :** Les **26 items** sont posés à l'étudiant et exploités dans le *Rapport interne ITER/CIAQ*, mais le moteur d'export PDF de la *Fiche synthèse CAMES* filtre automatiquement sur `inclure_fiche_synthese_cames = true` afin de produire **exactement les 25 lignes réglementaires du CAMES**.

| Code | Rubrique CAMES | Libellé exact côté Étudiant (`Fiche anonyme`, 26 items) | Libellé exact dans le PDF (`Fiche synthèse` CAMES, 25 items) | Inclus PDF CAMES ? |
| :-: | :--- | :--- | :--- | :-: |
| `CAMES-01` | **1. CONTENU** | J'ai compris le programme de ce cours. | Compréhension du programme du cours. | **Oui (L1)** |
| `CAMES-02` | **1. CONTENU** | J'ai compris les objectifs et l'importance de ce cours. | Compréhension des objectifs et de l'importance du cours. | **Oui (L2)** |
| `CAMES-03` | **1. CONTENU** | Le contenu du cours est satisfaisant pour mon orientation pédagogique et professionnelle. | Contenu du cours satisfaisant pour un projet pédagogique et professionnel. | **Oui (L3)** |
| `CAMES-04` | **1. CONTENU** | Je sais ce que je dois apprendre et sur quoi je serais jugé à l'examen. | *(Non repris dans la Fiche synthèse officielle CAMES ; exploité dans le rapport interne ITER/CIAQ)* | **Non (CIAQ seul)** |
| `CAMES-05` | **1. CONTENU** | Les ressources nécessaires me semblent appropriées et disponibles. | Ressources nécessaires appropriées et disponibles. | **Oui (L4)** |
| `CAMES-06` | **2. DÉROULEMENT** | Les objectifs du cours sont bien définis. | Les objectifs du cours sont bien définis. | **Oui (L5)** |
| `CAMES-07` | **2. DÉROULEMENT** | Le cours est bien adapté à mes connaissances préalables. | Le cours est bien adapté aux connaissances préalables des étudiants. | **Oui (L6)** |
| `CAMES-08` | **2. DÉROULEMENT** | L'enseignant est ponctuel et respecte la planification prévue dans le programme. | L'enseignant est ponctuel et respecte la planification prévue dans le programme. | **Oui (L7)** |
| `CAMES-09` | **2. DÉROULEMENT** | Le cours est bien équilibré entre éléments de théorie, exemples et applications. | Le cours est bien équilibré entre éléments de théorie, exemples et applications. | **Oui (L8)** |
| `CAMES-10` | **2. DÉROULEMENT** | Le déroulement des cours, TD, TP reflète la difficulté et l'importance des sujets traités. | Le déroulement des cours, TD, TP reflète la difficulté et l'importance des sujets traités. | **Oui (L9)** |
| `CAMES-11` | **2. DÉROULEMENT** | Le travail en cours, TD, TP prépare correctement aux différentes évaluations. | Le travail en cours, TD, TP prépare correctement aux différentes évaluations. | **Oui (L10)** |
| `CAMES-12` | **2. DÉROULEMENT** | La documentation (lectures, polycopié, manuel, etc.) facilite la compréhension des notions enseignées. | La documentation (lectures, polycopié, manuel, etc.) facilite la compréhension des notions enseignées. | **Oui (L11)** |
| `CAMES-13` | **2. DÉROULEMENT** | Les modalités et critères d'évaluation ont été clairement expliqués (type d'évaluation, durée, documentation autorisée, barème, etc.). | Les modalités et critères d'évaluation ont été clairement expliqués (type d'évaluation, durée, documentation autorisée, barème, etc.). | **Oui (L12)** |
| `CAMES-14` | **2. DÉROULEMENT** | La charge de travail est adéquate par rapport au nombre de crédits accordés à ce cours (1 crédit CECT = 20-30 heures de travail, y compris la présence en classe et la préparation des examens). | La charge de travail est adéquate par rapport au nombre de crédits accordés à ce cours. | **Oui (L13)** |
| `CAMES-15` | **3. ACTIVITÉS (TD, TP, TPE, PROJET)** | Je sais quelles sont les activités que l'on attend de moi. | Connaissance par l'étudiant des activités attendues de lui. | **Oui (L14)** |
| `CAMES-16` | **3. ACTIVITÉS (TD, TP, TPE, PROJET)** | J'ai compris quels sont les critères et directives de ces activités. | Connaissance des critères et directives de ces activités. | **Oui (L15)** |
| `CAMES-17` | **3. ACTIVITÉS (TD, TP, TPE, PROJET)** | Je sais quels sont les objectifs évalués par ces activités. | Connaissance des objectifs évalués par ces activités. | **Oui (L16)** |
| `CAMES-18` | **3. ACTIVITÉS (TD, TP, TPE, PROJET)** | Ces activités sont ordonnées en fonction de leur difficulté croissante. | Ces activités sont ordonnées en fonction de leur difficulté croissante. | **Oui (L17)** |
| `CAMES-19` | **3. ACTIVITÉS (TD, TP, TPE, PROJET)** | Ces activités me permettent de vérifier ma progression. | Ces activités permettent à l'étudiant de vérifier sa progression. | **Oui (L18)** |
| `CAMES-20` | **4. PRÉSENTATION ET INTERACTION** | Le cours est présenté de façon dynamique. | Le cours est présenté de façon dynamique. | **Oui (L19)** |
| `CAMES-21` | **4. PRÉSENTATION ET INTERACTION** | L'utilisation de supports didactiques (slides, tableau, films, etc.) aide à mieux comprendre les notions enseignées. | L'utilisation de supports didactiques (slides, tableau, films, etc.) aide à mieux comprendre les notions enseignées. | **Oui (L20)** |
| `CAMES-22` | **4. PRÉSENTATION ET INTERACTION** | L'expression orale de l'enseignant(e) est bonne (élocution, clarté, volume de voix, ton, débit). | L'expression orale de l'enseignant(e) est bonne (élocution, clarté, volume de voix, ton, débit). | **Oui (L21)** |
| `CAMES-23` | **4. PRÉSENTATION ET INTERACTION** | L'enseignant(e) manifeste de l'intérêt pour son enseignement. | L'enseignant(e) manifeste de l'intérêt pour son enseignement. | **Oui (L22)** |
| `CAMES-24` | **4. PRÉSENTATION ET INTERACTION** | L'enseignant(e) est suffisamment disponible pour répondre aux questions. | L'enseignant(e) est suffisamment disponible pour répondre aux questions. | **Oui (L23)** |
| `CAMES-25` | **5. APPRÉCIATION GLOBALE** | Vous avez réalisé des apprentissages significatifs dans ce cours. | Réalisation des apprentissages significatifs dans ce cours. | **Oui (L24)** |
| `CAMES-26` | **5. APPRÉCIATION GLOBALE** | Globalement, vous appréciez cet enseignement. | Appréciation globale de cet enseignement. | **Oui (L25)** |
| `CAMES-QO1` | **Questions ouvertes (facultatives)** | Quels sont, selon vous, les points forts de ce cours ? | **Encadré 1** : *Récapitulatif des points forts du cours cités par les étudiants* (synthétisé par l'Évaluateur désigné) | **Oui (Synthèse 1)** |
| `CAMES-QO2` | **Questions ouvertes (facultatives)** | Quels sont, selon vous, les aspects de ce cours à améliorer ? | **Encadré 2** : *Synthèse des aspects du cours à améliorer* (synthétisé par l'Évaluateur désigné) | **Oui (Synthèse 2)** |
| `CAMES-QO3` | **Questions ouvertes (facultatives)** | Remarques, précisions et suggestions complémentaires | **Encadré 3** : *Remarques, précisions et suggestions complémentaires* (synthétisé par l'Évaluateur désigné) | **Oui (Synthèse 3)** |

#### A.2. Compléments technologiques ITER par ECUE (2 items systématiques + 3 items conditionnels TP)

Ces questions complètent le diagnostic pédagogique interne du Département ITER et de la CIAQ (sans altérer les 25 lignes réglementaires de la `Fiche synthèse` CAMES) :

| Code | Condition d'affichage | Libellé affiché à l'étudiant (échelle 4 niveaux + Non concerné) | Source d'inspiration |
| :-: | :--- | :--- | :--- |
| `ITER-ECUE-27` | Toujours affiché | L'enseignant utilise de façon pertinente les outils numériques, environnements logiciels ou simulateurs adaptés à cette matière. | Grille Sciences & Tech (`ULPGL`) |
| `ITER-ECUE-28` | Toujours affiché | Les corrigés et les notes des TD, TP ou contrôles continus sont rendus dans des délais raisonnables permettant de progresser avant l'examen final. | Grille Sciences & Tech (`ULPGL`) |
| `ITER-TP-01` | Affiché si `ecue.has_tp = true` | Les équipements et postes de manipulation utilisés lors des séances de TP (ordinateurs `I`, maquettes réseaux/télécoms `IMT`, bancs électroniques/automatismes `EEA`) sont fonctionnels et adaptés. | Audit CAMES/JointQA 2026 |
| `ITER-TP-02` | Affiché si `ecue.has_tp = true` | Le nombre d'étudiants par poste ou banc d'essai en TP permet à chacun de manipuler effectivement. | Audit CAMES/JointQA UAO 2026 (p. 14, 18) |
| `ITER-TP-03` | Affiché si `ecue.has_tp = true` | Les fascicules de TP, consignes de sécurité et l'accompagnement pratique en laboratoire facilitent la maîtrise des compétences techniques. | Référentiel ITER / `UBE` |

---

### 4.3. Volet B — Évaluation Semestrielle Transversale : Organisation & Infrastructures Marcory (`14 fermées + 2 ouvertes`, rempli 1 seule fois par campagne/semestre)

Ce volet couvre exhaustivement les **dimensions 3 et 4 validées par M. GNENESSIO ROBERT (`Q12`)** tout en épargnant à l'étudiant toute répétition d'une matière à l'autre :

| Code | Axe (`Q12`) | Libellé affiché à l'étudiant (échelle 4 niveaux + Non concerné, ou texte ouvert) |
| :-: | :--- | :--- |
| `ITER-ORG-01` | **Axe 3 — Organisation des cours** | L'emploi du temps hebdomadaire de ma classe est cohérent et évite les chevauchements ou temps morts excessifs. |
| `ITER-ORG-02` | **Axe 3 — Organisation des cours** | La programmation des séances respecte une répartition équilibrée de la charge de travail tout au long du semestre. |
| `ITER-ORG-03` | **Axe 3 — Organisation des cours** | Les modifications d'emploi du temps (reports, rattrapages, changements de salle) sont communiquées suffisamment à l'avance. |
| `ITER-ORG-04` | **Axe 3 — Organisation des cours** | La coordination entre les cours magistraux (CM), les travaux dirigés (TD) et les travaux pratiques (TP) est bien assurée au sein de ma filière. |
| `ITER-ORG-05` | **Axe 3 — Organisation des cours** | Le calendrier des devoirs surveillés et des examens de fin de semestre est planifié et communiqué de manière claire. |
| `ITER-ORG-06` | **Axe 3 — Organisation des cours** | L'administration du département ITER et le responsable de filière sont accessibles et à l'écoute des préoccupations pédagogiques des étudiants. |
| `ITER-ORG-QO1` | **Axe 3 — Question ouverte (facultative)** | Quels problèmes d'organisation avez-vous rencontrés ce semestre et quelle amélioration concrète proposez-vous ? |
| `ITER-INF-01` | **Axe 4 — Infrastructures pédagogiques** | La capacité d'accueil, le mobilier, l'éclairage et l'aération/climatisation des salles de cours sont adaptés à l'effectif de ma classe. |
| `ITER-INF-02` | **Axe 4 — Infrastructures pédagogiques** | Les équipements de projection et supports audiovisuels (vidéoprojecteurs, tableaux, prises électriques) sont disponibles et fonctionnels en salle. |
| `ITER-INF-03` | **Axe 4 — Infrastructures pédagogiques** | La couverture et la stabilité de la connexion Internet / Wi-Fi sur le campus répondent aux besoins des activités pédagogiques. |
| `ITER-INF-04` | **Axe 4 — Infrastructures pédagogiques** | Les salles informatiques (nombre de postes fonctionnels, logiciels à jour, maintenance) permettent de travailler dans de bonnes conditions. |
| `ITER-INF-05` | **Axe 4 — Infrastructures pédagogiques** | Les laboratoires techniques spécialisés du département ITER (`I`, `IMT`, `EEA`) disposent du matériel nécessaire aux apprentissages pratiques. |
| `ITER-INF-06` | **Axe 4 — Infrastructures pédagogiques** | Les ressources documentaires (bibliothèque physique, ouvrages spécialisés et ressources numériques / plateforme FOAD) sont accessibles et utiles. |
| `ITER-INF-07` | **Axe 4 — Infrastructures pédagogiques** | La propreté générale des salles, couloirs et installations sanitaires du campus est satisfaisante. |
| `ITER-INF-08` | **Axe 4 — Infrastructures pédagogiques** | Des espaces de travail personnel ou de travail en groupe sont disponibles sur le campus en dehors des heures de cours. |
| `ITER-INF-QO1` | **Axe 4 — Question ouverte (facultative)** | Quel équipement ou aménagement d'infrastructure devrait être amélioré en priorité au département ITER ? |

> **Bilan quantitatif :** `29 items CAMES` + `5 items technologiques/TP ITER` + `16 items Organisation & Infrastructures` = **50 critères couverts au total** (satisfaisant pleinement `Q15 : PLUS` > 40 questions), tout en ne demandant que **~3,5 minutes par matière** à l'étudiant.

---

## 5. Gouvernance RBAC (Zéro Login Enseignant), Parcours Étudiant, Anonymat & Statistiques

### 5.1. Matrice des rôles et habilitations (RBAC Laravel Policies)

Conformément aux réponses **`Q18`, `Q19 (JAMAIS)` et `Q20 (NON)`** du Directeur d'ITER et à la **Note CAMES `139.2025`**, la plateforme distingue **4 profils back-office authentifiés**, un **accès répondant 100 % anonyme par jeton jetable (`/evaluer`)**, et **aucun compte enseignant** :

| Rôle système | Acteur UTT-LOKO | Permissions autorisées | Restrictions strictes (Sécurité / Déontologie) |
| :--- | :--- | :--- | :--- |
| **`admin_scolarite`** | Administrateur technique / Service Scolarité ITER | Gestion des années académiques, filières, classes, salles, maquettes UE/ECUE, fiches enseignants (`permanent`/`vacataire`), **imports Excel/CSV des 4 gabarits réels (`Q8`)**, enregistrement du dépôt/scan des **fiches de séquence (`fiches_sequences`)**, génération/impression des coupons PDF/QR de jetons jetables, consultation technique des `audit_logs`. | **Aucun accès** aux résultats individuels des enseignements, ni aux verbatims étudiants, ni aux Fiches synthèses CAMES. |
| **`direction_iter`** | **Directeur du Département ITER (`M. GNENESSIO ROBERT`)** / Direction des études | Création, ouverture et clôture des campagnes **à la demande (`Q4`)** avec saisie manuelle des `effectif_attendu` par classe, filtre 1-clic **« Enseignants Permanents CAMES » (`Q27`)**, **contrôle et validation des fiches de séquence déposées (`fiches_sequences`)**, enregistrement des lettres de désignation d'évaluateur (réf. + date antérieure), saisie des variables contextuelles d'un cours, lecture complète des tableaux de bord croisés et verbatims (si `N ≥ 5`), **génération des PDF individuels pour remise en entretien (`Q18`)**, pilotage des plans d'action PDCA. | Ne peut jamais relier un bulletin à un coupon ni à une personne (barrière physique ZÉRO FK et absence totale de table `etudiants`). |
| **`evaluateur_responsable`** | **Évaluateur désigné CAMES** / Responsable de Filière (`I`, `IMT`, `EEA`) | Suivi en direct du taux de participation par classe/filière, **contrôle des fiches de séquence (`fiches_sequences`) de sa filière**, consultation des statistiques et verbatims des cours de son périmètre de désignation (si `N ≥ 5`), rédaction et signature des **3 encadrés qualitatifs** de la `Fiche synthèse` CAMES. | **Blocage système anti-conflit d'intérêts** : ne peut jamais être évaluateur de son propre cours, ni cumuler avec le rôle d'Évaluateur pédagogique du même candidat CAMES. |
| **`ciaq`** | **Cellule Interne d'Assurance Qualité (`RIAQ`)** | Consultation en lecture seule des indicateurs consolidés par filière/niveau, résultats complets du **Volet B (Organisation & Infrastructures)**, suivi de l'exécution des plans d'action **PDCA (`C.1.4.6.5`)** et exports globaux d'accréditation MESRS/CAMES. | Pas de modification des campagnes ni des maquettes pédagogiques. |
| *(Entité métier)* | **Enseignant (`permanent` / `vacataire`)** | **Zéro connexion en ligne (`Q19 : JAMAIS`)**. Reçoit son bilan PDF officiel des mains du Directeur du Département ITER lors d'un entretien pédagogique (`Q18`). | Aucune route `/teacher/login` n'existe dans l'application Laravel. |
| *(Accès jeton jetable)* | **Étudiant répondant (`L1`, `L2`, `L3` ITER)** | Accès sans compte ni matricule sur la page minimale **`/evaluer`** via **coupon jetable (code 8 caractères ou QR local)** ; soumission unique par ECUE (Volet A) et par campagne (Volet B) avec notice ARTCI Art. 28 intégrée. | Impossible de voter deux fois le même volet avec le même jeton ; jeton définitivement brûlé dès complétion (`is_epuise = true`) ; aucun accès aux résultats ni aux bilans. |

---

### 5.2. Parcours répondant par Jeton Jetable (`/evaluer`) & Ergonomie Mobile-First `< 100 Ko`

Pour garantir un anonymat absolu et un taux de participation élevé sur le campus de Marcory sans pénaliser les étudiants dépourvus de forfait mobile (enseignement clé de l'audit CAMES/JointQA UAO 2026) :
1. **Distribution de coupons « Pass de campagne » (sans compte ni matricule)** : À l'ouverture d'une campagne, l'administrateur/responsable saisit manuellement l'**`effectif_attendu`** de chaque classe (`campagne_classes`) et imprime une planche PDF de **coupons détachables** comportant un **code aléatoire de 8 caractères non ambigu** et son **QR code local** (seul le hash `SHA-256` est stocké en base).
2. **Saisie unique sur la page minimale `/evaluer`** : L'étudiant saisit son code (ou scanne le QR en salle informatique ou pendant 10–15 min dédiées hors présence de l'enseignant évalué). Il visualise immédiatement les cours (ECUE) ouverts pour sa classe (`À évaluer` / `Évalué ✅`) ainsi que le **Volet B semestriel** (*Organisation & Infrastructures*). Dès que tous les volets ouverts sont soumis, le jeton passe automatiquement à **`is_epuise = true`** et est définitivement brûlé.
3. **Résilience réseau & rapidité** :
   - Poids total de la page `/evaluer` **inférieur à `100 Ko`** (CSS Tailwind compilé en local, aucun CDN externe requis sur le LAN du campus) ;
   - Sauvegarde automatique des réponses en cours dans le `localStorage` du navigateur (aucune perte en cas de micro-coupure réseau, purge automatique dès confirmation du vote) ;
   - Contrôle de qualité doux côté client/serveur : avertissement non bloquant si un formulaire de 30 items est soumis en moins de **20 secondes** avec 100 % de réponses identiques (`suspect_uniforme = true` pour information statistique CIAQ).

---

### 5.3. Protocole d'anonymisation irréversible en base de données

Contrairement à l'ancien prototype `app.py` (où `EvaluationToken.used_at` et `AuditLog` enregistraient la seconde exacte face à l'auto-incrément `SurveyResponse.id`), Laravel applique une **anonymisation par conception sans aucune table `etudiants`** :

```mermaid
flowchart LR
    subgraph ZoneJetons["1. Zone des Jetons Jetables (Sans identité)"]
        JET["Coupon Jeton 8 car. / QR (hash SHA-256)"] --> EM["jetons_evaluation + emargements_jeton (jeton_id, campagne_id, type_volet, affectation_id?, emarge_date = DATE)"]
    end
    subgraph Transaction["2. Barrière d'Anonymat (DB::transaction)"]
        BAR["Dissociation totale : Zéro table etudiants, Zéro jeton_id dans l'urne, Zéro IP, UUID v4 aléatoire, Date tronquée au jour"]
    end
    subgraph ZoneAnonyme["3. Urne Anonyme (Qu'a-t-il répondu ?)"]
        SOUM["soumissions_anonymes (uuid, campagne_id, affectation_id, classe_id, filiere_id, submitted_date = DATE)"] --> DET["reponses_details (question_id, valeur 1..4 ou NULL, texte)"]
    end
    EM -.-> BAR --> SOUM
```

- **Aucune clé étrangère** ne relie `jetons_evaluation` ou `emargements_jeton` à `soumissions_anonymes`.
- **Aucune table `etudiants` ni aucun matricule** n'existe dans toute la base de données.
- La clé primaire exposée des soumissions est un **`UUID v4` aléatoire** et tous les horodatages liés aux votes sont **tronqués au type SQL `DATE` (`YYYY-MM-DD`)**, rendant toute corrélation temporelle impossible, même par un administrateur ayant accès direct au SGBD.
- Le journal `audit_logs` ne journalise **jamais** les requêtes sur `/evaluer/*`.

---

### 5.4. Règles et formules statistiques officielles

Pour chaque cours (`affectation_id` dans une `campagne_id`) d'effectif attendu $E$ (saisi manuellement dans **`campagne_classes.effectif_attendu`** à la création de la campagne) et comptant $N$ soumissions validées :

1. **Taux de participation** :
   $$T_{\text{part}} = \frac{N}{E} \times 100$$
   - Si $T_{\text{part}} < 35\,\%$, affichage d'un badge d'avertissement : *« Taux de participation inférieur au seuil de représentativité recommandé (35 %) »*.
2. **Règle de *k-anonymat* ($k = 5$ par défaut)** :
   - Si $N < 5$, l'application affiche uniquement le compteur de participation ($N / E$) et **masque les moyennes détaillées ainsi que tous les commentaires libres** afin d'empêcher toute déduction d'identité dans les petites classes.
3. **Gestion du plafond officiel CAMES ($N_{\text{CAMES}} \le 50$)** :
   - Si $N \le 50$, les 4 colonnes de la *Fiche synthèse CAMES* portent sur les $N$ répondants.
   - Si $N > 50$ (ex. grand groupe de tronc commun `L1`), l'export *Fiche synthèse CAMES* tire un échantillon aléatoire stratifié reproductible de **50 soumissions** (graine enregistrée dans `syntheses_cames.graine_echantillonnage`), tandis que le *Rapport interne CIAQ/Direction* exploite l'intégralité des $N$ réponses.
4. **Indicateurs par question fermée $q$** (en excluant les réponses `NULL` = *Non concerné*, soit $N_q = n_1 + n_2 + n_3 + n_4$ réponses exprimées) :
   - Pourcentage de chaque modalité $m \in \{1, 2, 3, 4\}$ : $P_m = \frac{n_m}{N_q} \times 100$ ;
   - Taux de satisfaction positif : $T_{\text{sat}}(q) = P_3 + P_4$ ;
   - Moyenne sur 4 : $\bar{x}_q = \frac{1\cdot n_1 + 2\cdot n_2 + 3\cdot n_3 + 4\cdot n_4}{N_q}$ ;
   - Écart-type : $\sigma_q = \sqrt{\frac{1}{N_q}\sum_{m=1}^{4} n_m (m - \bar{x}_q)^2}$ *(signalé en orange si $\sigma_q > 1{,}0$, typique d'un écart de prérequis Bac vs passerelles BTS en L2/L3)*.

---

## 6. Spécifications des Imports Excel Scolarité (`Q8`) & des 3 Exports Officiels (PDF CAMES, PDF CIAQ, Excel)

### 6.1. Module d'Import Excel / CSV Scolarité (`Q8`)

L'espace `admin_scolarite` propose 4 boutons **« Télécharger le modèle `.xlsx` »** et un importateur transactionnel affichant un rapport précis des lignes créées, mises à jour ou rejetées :

| Gabarit Excel / CSV | Colonnes attendues (en-têtes normalisés) | Règles métier à l'import |
| :--- | :--- | :--- |
| **`1_enseignants.xlsx`** | `matricule_interne`, `civilite`, `nom`, `prenoms` *(nullable)*, `nom_affiche_edt`, `statut` (`permanent` \| `vacataire` \| `associe`), `grade_cames` (`Assistant` \| `MA` \| `MC` \| `PT` \| vide), `cts_cames` (`STI` \| `MPC` \| vide), `fonction_actuelle` | Crée/met à jour l'entité métier `Enseignant` (**sans créer de compte utilisateur**). Tolère `prenoms` vide (18/22 profs EDT). Vérifie `statut` pour le filtre `Q27`. |
| **`2_maquettes_iter.xlsx`** | `annee_academique`, `niveau` (`L1` \| `L2` \| `L3`), `semestre` (`S1`..`S6`), `filiere_code` (`TC_L1` \| `TC` \| `I` \| `IMT` \| `EEA`), `code_ue`, `intitule_ue`, `code_ecue`, `intitule_ecue`, `credits_cect`, `vh_cm`, `vh_td`, `vh_tp`, `has_tp` (`0` \| `1`), `source_donnee` | Force automatiquement `TC_L1` si `niveau = L1` (`Q3`). Active automatiquement `has_tp = 1` si `vh_tp > 0`. |
| **`3_affectations.xlsx`** | `annee_academique`, `semestre`, `classe_code` (`L1-G1`, `L1-G2`, `L1-G3`, `L2-INFO`, `L2-IMT`, `L2-EEA`, `L3-INFO`, `L3-IMT`, `L3-EEA`), `filiere_code`, `code_ecue`, `matricule_interne_enseignant` *(nullable)*, `salle_principale` *(nullable)*, `creneau_edt` | Alimente la table Many-to-Many `affectations` (`Q6`). Tolère `enseignant_id = NULL` (`STIM511` ligne 91) et relie `salle_id` aux 19 salles réelles. |
| **`4_classes_et_salles.xlsx`** | `type_entite` (`classe` \| `salle`), `code`, `intitule`, `niveau` (`L1` \| `L2` \| `L3` \| vide), `filiere_code` (vide pour salle), `batiment_ou_zone` | Alimente les **9 classes/groupes** et les **19 salles réelles** (`SALLE 9`, `SALLE B1..B20` hors B9/B11). **Zéro import d'étudiants** : les effectifs sont saisis par campagne (`campagne_classes.effectif_attendu`). |

> **Jeu de données réel prêt à l'emploi (`donnees_seeders_laravel/`) :** 4 fichiers CSV UTF-8 vérifiés (**`1_enseignants_iter.csv`** [22 enseignants], **`2_maquettes_ues_ecues_iter.csv`** [38 UE / 63 ECUE], **`3_affectations_iter_2026_2027.csv`** [108 affectations], **`4_classes_et_salles_iter.csv`** [9 classes/groupes + 19 salles]) sont disponibles pour les tests d'import et les Seeders Laravel (voir [REFERENTIEL_UE_ECUE_ENSEIGNANTS_SALLES_ITER.md](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/REFERENTIEL_UE_ECUE_ENSEIGNANTS_SALLES_ITER.md)).

---

### 6.2. Export Officiel n°1 — PDF `Fiche Synthèse d'Évaluation des Enseignements` (Modèle CAMES CCI 2024–2028)

Généré via **DomPDF** en UTF-8 parfait, reproduisant fidèlement les pages **68 à 71** du *Guide d'Évaluation des Enseignants-Chercheurs du CAMES 2024–2028* :

1. **Les 5 contrôles bloquants vérifiés par Laravel avant génération du PDF** :
   - **Contrôle 1 (Statut CAMES)** : Enseignant de statut `permanent` (avec possibilité de dérogation explicite « Bilan formatif interne » pour un vacataire, mais sans mention de candidature CCI) ;
   - **Contrôle 2 (Anonymat)** : Nombre de répondants $N \ge 5$ ;
   - **Contrôle 3 (Antériorité Note CAMES `139.2025`)** : Présence d'une lettre de désignation de l'Évaluateur des enseignements dont **`date_signature_lettre < date_fiche_synthese`** ;
   - **Contrôle 4 (Indépendance des évaluateurs Note `139.2025`)** : `evaluateur_enseignements` différent du candidat évalué et différent du nom renseigné pour l'`evaluateur_pedagogique` ;
   - **Contrôle 5 (Complétude qualitative & éthique)** : Les 3 encadrés de synthèse qualitative ont été rédigés par l'Évaluateur désigné et la case du Code d'Éthique et de Déontologie du CAMES est cochée.

2. **Structure exacte du PDF généré** :
   - **En-tête institutionnel** : Logo UTT-LOKO + titre réglementaire **`FICHE SYNTHÈSE D'ÉVALUATION DES ENSEIGNEMENTS`** ;
   - **Cartouche candidat** : *Nom*, *Prénoms*, *Institution : Université Tertiaire et Technologique LOKO (UTT-LOKO)*, *Fonction actuelle*, *Formation (ex. Licence 3 ITER — Filière Informatique)*, *Année universitaire*, *Titre du cours (ECUE)*, *Effectif de l'échantillon retenu ($N \le 50$)* ;
   - **Mention réglementaire encadrée** : *« N.B. : Cette évaluation est qualitative et vise à aider le candidat à améliorer ses enseignements. Elle ne doit en aucun cas servir pour le classement des candidats. »* ;
   - **Tableau des 25 critères officiels CAMES** (sans `CAMES-04`), regroupés sous les **5 rubriques CAMES** (*1. CONTENU [4 lignes]*, *2. DÉROULEMENT [9 lignes]*, *3. ACTIVITÉS [5 lignes]*, *4. PRÉSENTATION ET INTERACTION [5 lignes]*, *5. APPRÉCIATION GLOBALE [2 lignes]*), affichant pour chacune des **4 colonnes** (*Pas du tout satisfaisant*, *Peu satisfaisant*, *Satisfaisant*, *Très satisfaisant*) le **pourcentage `%` (et l'effectif)** ;
   - **Les 3 encadrés qualitatifs** :
     1. *Récapitulatif des points forts du cours cités par les étudiants* ;
     2. *Synthèse des aspects du cours à améliorer* ;
     3. *Remarques, précisions et suggestions complémentaires* ;
   - **Engagement déontologique** : `[X] Je déclare respecter le Code d'Éthique et de Déontologie du CAMES` + référence de la lettre de désignation de l'évaluateur (numéro et date antérieure) ;
   - **Double bloc de signature officiel** :
     - Colonne gauche : **L'Évaluateur désigné des enseignements** (*Nom et Prénoms, Fonction/Qualité, Date, Signature et Cachet*) ;
     - Colonne droite : **Le Directeur de Département / Directeur d'UFR** (*M. GNENESSIO ROBERT, Directeur du Département ITER — UTT-LOKO, Date, Signature et Cachet*) ;
   - **Pied de page probant** : Identifiant unique du document + empreinte d'intégrité **`SHA-256`** (Loi n° 2013-546).

---

### 6.3. Export Officiel n°2 — PDF `Rapport Consolidé Interne Direction ITER / Filière & CIAQ`

Destiné au pilotage interne de **M. GNENESSIO ROBERT**, des responsables de filière (`I`, `IMT`, `EEA`) et de la **CIAQ** (preuves DGQE `C.1.4.6.4` & `C.1.4.6.5`) :
- Couvre soit **un enseignement / ECUE complet** (croisant les retours anonymes étudiants incluant `CAMES-04`, `ITER-ECUE-27/28`, bloc TP `ITER-TP-01..03`, moyenne `/4`, écart-type $\sigma$, variables contextuelles **et l'état de conformité de la fiche de séquence `fiches_sequences`** : dépôt, complétude, heures prévues vs réalisées, notions couvertes), soit **une filière entière (`L1`, `I`, `IMT`, `EEA`) + le Volet B (Organisation & Infrastructures Marcory)** ;
- Intègre le tableau de suivi du **Plan d'Action PDCA** (*Constat → Action corrective décidée → Responsable → Échéance → Statut*).

### 6.4. Export Officiel n°3 — Fichiers Excel (`.xlsx`) et CSV Anonymisés
- Export tabulaire des statistiques agrégées par campagne, niveau, filière, UE/ECUE et axe (moyennes `/4`, écarts-types, répartitions `%` sur les 4 modalités, taux de participation), strictement purgé de tout identifiant étudiant et de tout horodatage fin.

---

## 7. Audit Flask (`app.py`) → Architecture Cible Laravel (MCD/MLD 23 Tables & MVC)

### 7.1. Les 6 défauts critiques du prototype Flask (`app.py`) corrigés dans Laravel

| # | Anomalie constatée dans l'ancien `app.py` (Flask) | Architecture corrigée dans le nouveau projet Laravel (L3) |
| :-: | :--- | :--- |
| **1** | Portail `/teacher/login` et `/teacher/dashboard` avec compte partagé voyant les cours en temps réel (**viole `Q18`, `Q19 : JAMAIS` et `Q20 : NON`**). | **Suppression totale de l'authentification enseignant**. `Enseignant` est un modèle Eloquent métier pur ; remise du PDF uniquement par la Direction en entretien. |
| **2** | `Teacher.assigned_subject_name` stocké en texte 1-à-1 sans notion de `permanent`/`vacataire` ni d'année/semestre (**viole `Q6` et `Q27`**). | Modèle relationnel normalisé 3NF : `enseignants` (`statut = permanent/vacataire`, `grade_cames`, `cts_cames`, `prenoms` nullable, `nom_affiche_edt`) relié à `ecues`, `classes` et `salles` via **`affectations`** (`enseignant_id` et `salle_id` nullables). |
| **3** | Échelle `0 à 10` arbitraire, aucune question CAMES, et champs texte obligatoires bloquant l'envoi. | **Grille officielle CAMES (26+3)** sur l'**échelle CAMES à 4 niveaux + Sans objet** + Volet A (ECUE/TP) & Volet B (Semestriel Organisation/Infrastructures), textes ouverts **facultatifs**. |
| **4** | Corrélation temporelle à la seconde près (`EvaluationToken.used_at` + `AuditLog` vs `SurveyResponse.id`) et affichage même avec `1 seul répondant`. | **Zéro table `etudiants`**, `jetons_evaluation` (SHA-256, pass brûlé) + `emargements_jeton` physiquement séparés de `soumissions_anonymes` (**UUID v4, zéro `jeton_id`, zéro IP, dates tronquées au jour `DATE`**), ***k-anonymat* `N ≥ 5`**, seuil `35 %` et plafond CAMES `N ≤ 50`. |
| **5** | Saisie manuelle uniquement, aucun import de fichiers scolarité (**viole `Q8`**). | Service d'**import Excel/CSV transactionnel `null-safe`** aligné sur les 4 vrais gabarits de `donnees_seeders_laravel/` (enseignants, maquettes, affectations, classes et salles). |
| **6** | Générateur PDF binaire artisanal supprimant tous les accents français (`encode('ascii', 'ignore')`) et non conforme au CAMES. | Templates Blade UTF-8 rendus par **`barryvdh/laravel-dompdf`** avec logo officiel UTT-LOKO, tableau réglementaire CAMES 25 lignes, contrôles Note `139.2025`, hash `SHA-256` et **coupons PDF/QR jetables**. |

---

### 7.2. Schéma Conceptuel & Logique des Données (21 Modèles Eloquent + 2 Pivots = 23 Tables SQL)

```mermaid
erDiagram
    DEPARTEMENTS ||--o{ FILIERES : "regroupe"
    FILIERES ||--o{ CLASSES : "structure"
    ANNEES_ACADEMIQUES ||--o{ CLASSES : "ouvre"
    FILIERES ||--o{ UES : "rattache"
    UES ||--o{ ECUES : "compose"
    ENSEIGNANTS ||--o{ AFFECTATIONS : "assure_0_1"
    SALLES ||--o{ AFFECTATIONS : "accueille_0_1"
    SALLES ||--o{ PLANS_ACTIONS_PDCA : "cible_0_1"
    ECUES ||--o{ AFFECTATIONS : "concerne"
    CLASSES ||--o{ AFFECTATIONS : "cible"
    ANNEES_ACADEMIQUES ||--o{ AFFECTATIONS : "periode"
    ANNEES_ACADEMIQUES ||--o{ CAMPAGNES : "cadre"
    CAMPAGNES ||--o{ CAMPAGNE_CLASSES : "fixe_effectif"
    CLASSES ||--o{ CAMPAGNE_CLASSES : "participe"
    CAMPAGNES ||--o{ CAMPAGNE_AFFECTATIONS : "inclut"
    AFFECTATIONS ||--o{ CAMPAGNE_AFFECTATIONS : "evaluee_dans"
    CAMPAGNES ||--o{ JETONS_EVALUATION : "genere_pass"
    JETONS_EVALUATION ||--o{ EMARGEMENTS_JETON : "emarge_sans_lien_vote"
    CAMPAGNES ||--o{ SOUMISSIONS_ANONYMES : "urne_anonyme"
    AFFECTATIONS ||--o{ SOUMISSIONS_ANONYMES : "porte_sur_ecue"
    SOUMISSIONS_ANONYMES ||--o{ REPONSES_DETAILS : "contient"
    QUESTIONS ||--o{ REPONSES_DETAILS : "mesure"
    USERS ||--o{ DESIGNATIONS_EVALUATEURS : "habilite_cames"
    DESIGNATIONS_EVALUATEURS ||--o{ SYNTHESES_CAMES : "signe_avant_fiche"
    AFFECTATIONS ||--o| FICHES_SEQUENCES : "controle_sequence"
    USERS ||--o{ FICHES_SEQUENCES : "verifie_depot"
    AFFECTATIONS ||--o{ SYNTHESES_CAMES : "synthetise_cames"
    CAMPAGNES ||--o{ PLANS_ACTIONS_PDCA : "declenche_suivi"
    USERS ||--o{ AUDIT_LOGS : "journalise_admin"
```

#### Dictionnaire complet des 23 tables (21 Modèles Eloquent + 2 Pivots — zéro table `etudiants`)

1. **`departements`** : `id`, `code` (unique : `ITER`, `GMPE`, `GCV`, `IC-RH`, `SEG`, `IAA`), `intitule`, `directeur_nom` (`M. GNENESSIO ROBERT`), `directeur_titre`, `is_active`, `timestamps`.
2. **`annees_academiques`** : `id`, `libelle` (unique : `2026-2027`), `date_debut`, `date_fin`, `is_courante`, `timestamps`.
3. **`filieres`** : `id`, `departement_id` (FK), `code` (`TC_L1`, `I`, `IMT`, `EEA`), `intitule`, `niveau_entree` (`L1` ou `L2`), `responsable_user_id` (FK nullable vers `users`), `timestamps`.
4. **`classes`** : `id`, `annee_academique_id` (FK), `filiere_id` (FK), `code` (`L1-G1`, `L1-G2`, `L1-G3`, `L2-INFO`, `L2-IMT`, `L2-EEA`, `L3-INFO`, `L3-IMT`, `L3-EEA`), `intitule`, `niveau` (`L1`, `L2`, `L3`), `timestamps`. *(Sans colonne `effectif_inscrit` : saisi par campagne dans `campagne_classes`.)*
5. **`salles`** *(CSV 2026–2027)* : `id`, `code` (unique : `SALLE 9`, `SALLE B1..B20` hors B9/B11), `intitule`, `batiment_ou_zone`, `capacite` (nullable), `timestamps`.
6. **`ues`** : `id`, `filiere_id` (FK), `niveau` (`L1`, `L2`, `L3`), `semestre` (`S1`..`S6`), `code` (unique, 6 car. `STxxSU`), `intitule`, `credits_cect` (nullable), `timestamps`.
7. **`ecues`** : `id`, `ue_id` (FK), `code` (unique, 7 car. `STxxSUE`), `intitule`, `credits_cect` (nullable), `vh_cm`, `vh_td`, `vh_tp`, `has_tp` (boolean — active `ITER-TP-01..03`), `source_donnee` (nullable : `EDT 2026-2027` / `FOAD`), `timestamps`.
8. **`enseignants`** *(entité métier pure — aucun login)* : `id`, `matricule_interne` (unique), `civilite`, `nom`, `prenoms` (**nullable**, 18/22 profs EDT), `nom_affiche_edt`, `statut` (`permanent`, `vacataire`, `associe`), `grade_cames` (nullable), `cts_cames` (nullable), `fonction_actuelle` (nullable), `timestamps`.
9. **`affectations`** : `id`, `annee_academique_id` (FK), `semestre` (`S1`..`S6`), `classe_id` (FK), `filiere_id` (FK), `ecue_id` (FK), `enseignant_id` (FK **nullable** — ex. `STIM511` ligne 91), `salle_id` (FK **nullable**), `creneau_edt` (nullable), `contexte_notes` (text nullable), `timestamps` — *Unique `(annee_academique_id, classe_id, ecue_id, semestre)`*.
10. **`campagnes`** : `id`, `titre`, `annee_academique_id` (FK), `departement_id` (FK), `semestre` (`S1`..`S6`), `cible_enseignants` (`tous`, `permanents_uniquement`), `inclure_volet_semestriel` (défaut `true`), `statut` (`brouillon`, `ouverte`, `cloturee`), `date_ouverture`, `date_cloture`, `seuil_k_anonymat` (défaut `5`), `seuil_alerte_participation_pct` (défaut `35`), `plafond_echantillon_cames` (défaut `50`), `timestamps`.
11. **`campagne_classes`** *(Pivot `N:M`)* : `campagne_id` (FK), `classe_id` (FK), `effectif_attendu` (int unsigned — dénominateur $E$ et nombre de coupons générés) — *PK `(campagne_id, classe_id)`*.
12. **`campagne_affectations`** *(Pivot `N:M`)* : `campagne_id` (FK), `affectation_id` (FK) — *PK `(campagne_id, affectation_id)`*.
13. **`jetons_evaluation`** *(Pass jetable 1/étudiant — zéro identité)* : `id`, `token_hash` (CHAR(64) unique, SHA-256 du code 8 car.), `campagne_id` (FK), `classe_id` (FK), `is_epuise` (boolean défaut `false`), `epuise_date` (`DATE` nullable, **sans heure**), `created_date` (`DATE`).
14. **`emargements_jeton`** *(Anti-double-vote — **AUCUNE FK vers l'urne**)* : `id`, `jeton_id` (FK), `campagne_id` (FK), `type_volet` (`ecue`, `semestriel`), `affectation_id` (FK nullable, null si `semestriel`), `emarge_date` (`DATE` **sans heure**) — *Unique `(jeton_id, type_volet, affectation_id)` (index fonctionnel `COALESCE(affectation_id, 0)` pour protéger le Volet B)*.
15. **`questions`** : `id`, `code` (unique), `volet` (`ecue_cames`, `ecue_iter`, `ecue_tp`, `org`, `infra`), `libelle`, `type_reponse` (`likert_4_na`, `texte_ouvert`), `inclure_fiche_synthese_cames` (`false` pour `CAMES-04`), `requiert_tp`, `ordre_affichage`, `is_active`, `timestamps`.
16. **`soumissions_anonymes`** *(Urne anonyme — **ZÉRO `jeton_id`, ZÉRO IP, ZÉRO heure fine**)* : `id`, `uuid` (UUID v4 unique), `campagne_id` (FK), `type_volet` (`ecue`, `semestriel`), `affectation_id` (FK nullable), `classe_id` (FK), `filiere_id` (FK), `submitted_date` (`DATE`), `suspect_uniforme` (boolean défaut `false`).
17. **`reponses_details`** : `id`, `soumission_id` (FK cascade), `question_id` (FK), `valeur_numerique` (1..4 ou `NULL`), `valeur_texte` (nullable), `masquer_impression` (défaut `false`) — *Unique `(soumission_id, question_id)`*.
18. **`users`** *(comptes back-office uniquement)* : `id`, `username` (unique), `email` (unique nullable), `password`, `nom_complet`, `role` (`admin_scolarite`, `direction_iter`, `evaluateur_responsable`, `ciaq`), `filiere_id` (FK nullable), `enseignant_lie_id` (FK nullable — bloque l'auto-évaluation), `is_actif`, `remember_token`, `timestamps`.
19. **`fiches_sequences`** *(Cadrage M. CAMARA — contrôle Direction ITER)* : `id`, `affectation_id` (FK **unique** vers `affectations`), `statut_depot` (`non_deposee`, `deposee_retard`, `deposee_a_temps`), `date_depot` (`DATE` nullable), `qualite_remplissage` (`incomplet`, `partiel`, `complet`, nullable), `vh_prevu_total` (smallint), `vh_realise_total` (smallint), `couverture_notions` (`non`, `partielle`, `complete`, nullable), `scan_fiche_path` (nullable), `observations_direction` (text nullable), `controle_par_user_id` (FK nullable vers `users`), `date_controle` (`DATE` nullable), `timestamps`.
20. **`designations_evaluateurs`** *(Note CAMES `139.2025`)* : `id`, `user_id` (FK), `departement_id` (FK), `annee_academique_id` (FK), `reference_lettre`, `date_signature_lettre` (`DATE < date_fiche_synthese`), `autorite_signataire`, `fichier_lettre_path` (nullable), `timestamps`.
21. **`syntheses_cames`** : `id`, `campagne_id` (FK), `affectation_id` (FK), `designation_evaluateur_id` (FK), `evaluateur_pedagogique_nom`, `effectif_echantillon_retenu` (`≤ 50`), `graine_echantillonnage` (nullable), `encadre_forts`, `encadre_ameliorer`, `encadre_remarques`, `code_ethique_cames_accepte`, `date_fiche_synthese` (`DATE`), `statut` (`brouillon`, `validee`, `remise_entretien`), `pdf_path`, `pdf_sha256` (CHAR(64) nullable), `date_remise_entretien` (`DATE` nullable), `timestamps`.
22. **`plans_actions_pdca`** *(DGQE `C.1.4.6.5`)* : `id`, `campagne_id` (FK), `filiere_id` (FK nullable), `affectation_id` (FK nullable), `salle_id` (FK nullable vers `salles`), `axe_concerne`, `constat`, `action_decidee`, `responsable_user_id` (FK nullable), `echeance` (`DATE` nullable), `statut` (`planifie`, `en_cours`, `realise`), `timestamps`.
23. **`audit_logs`** *(Art. 41 Loi 2013-450)* : `id`, `user_id` (FK nullable), `action`, `cible_type`, `cible_id`, `details_json`, `ip_admin` (nullable, **jamais alimentée sur `/evaluer/*`**), `created_at`.

---

### 7.3. Architecture Applicative Laravel 11 / 12 Recommandée

- **Stack technique** :
  - **PHP 8.2+ / Laravel 11 ou 12** (architecture MVC stricte, Eloquent ORM, Migrations, Seeders, Policies, FormRequests) ;
  - **Base de données** : **MySQL 8 / MariaDB** en développement local (WAMP/XAMPP/Laragon) et en production (SQLite pour les tests automatisés PHPUnit/Pest) ;
  - **Front-end** : **Blade + Tailwind CSS** compilé via Vite + **Alpine.js** léger pour la page **`/evaluer`** et la sauvegarde `localStorage` (`< 100 Ko`, zéro CDN externe) + **Chart.js** local côté back-office ;
  - **Exports PDF, Coupons QR & Imports Excel** : `barryvdh/laravel-dompdf` (templates Blade PDF UTF-8 CAMES, CIAQ & planches coupons QR) + `openspout/openspout` / `maatwebsite/excel`.

- **Organisation modulaire des Services Métier (`app/Services/`)** :
  - `AnonymizationVoteService` : exécute la transaction atomique d'émargement du jeton, brûlage automatique si complet, et dépôt anonyme à date tronquée, sans log d'IP ;
  - `StatisticalAggregationService` : calcule $T_{\text{part}}$ avec `campagne_classes.effectif_attendu`, applique le *k-anonymat* ($N \ge 5$), le tirage reproductible CAMES ($N \le 50$), les pourcentages sur 4 modalités hors `NULL`, les moyennes `/4` et les écarts-types $\sigma$ ;
  - `CamesComplianceValidator` : vérifie les 5 garde-fous réglementaires (enseignant `permanent` renseigné, $N \ge 5$, `date_signature_lettre < date_fiche_synthese`, séparation des 2 évaluateurs, déclaration du Code d'Éthique) ;
  - `CamesPdfGeneratorService`, `CiaqReportPdfService` & `TokenCouponPdfService` : génèrent les PDF officiels (empreinte `SHA-256`) et les coupons PDF/QR jetables ;
  - `ScolariteImportService` : parse et valide les 4 fichiers CSV/Excel réels de la scolarité (`Q8`, tolérance `null-safe`).

---

## 8. Organisation de l'Équipe L3 & État des Données Réelles du Projet

### 8.1. Répartition des lots Laravel entre les 5 membres (sous la supervision de M. CAMARA)

| Membre | Rôle | Lot technique Laravel attribué |
| :--- | :--- | :--- |
| **SIBY MODY** | Chef de projet | Initialisation Laravel, configuration Git/branches, middleware RBAC des 4 rôles, orchestration des campagnes (`Q4`/`Q27`), intégration finale des modules & validation qualité. |
| **SORE RAMATOU** | Analyste fonctionnelle & Qualité | Seeder officiel des 50 questions (`CAMES-01..26`, `ITER-*`), notice ARTCI sur `/evaluer`, module **`FicheSequence`**, `SyntheseCames` & `PlanActionPdca` (`C.1.4.6.5`), documentation technique & cahier de recette. |
| **TANAPO DJENEBA** | Développeuse Front-end | Charte visuelle UTT-LOKO (`utt_loko_logo.png`), page minimale `/evaluer` Mobile-First `< 100 Ko` avec `localStorage`, tableaux de bord Direction / Filières / CIAQ (Chart.js). |
| **TALL MADANI** | Développeur Back-end & Sécurité | `AnonymizationVoteService` (brûlage des jetons), `ScolariteImportService` (4 CSV/Excel `Q8`), `CamesComplianceValidator`, exports PDF DomPDF (`Fiche synthèse` 25 lignes, `SHA-256`, coupons QR) & `audit_logs`. |
| **YAO DAH KOUAKOU** | Responsable BDD & Tests | Migrations des **23 tables SQL** (21 modèles + 2 pivots, dont `fiches_sequences`, zéro `etudiants`), relations Many-to-Many `affectations` (`Q6`), `DatabaseSeeder` réaliste ITER (`L1`, `L2`, `L3` `I/IMT/EEA`), tests Feature PHPUnit/Pest (anonymat, brûlage jeton, règles CAMES). |

---

### 8.2. Données locales réelles du `DatabaseSeeder` (Statut : Collectées ✅)
Grâce aux 3 emplois du temps officiels **2026–2027** et au portail FOAD `https://utt.groupeloko.online`, la quasi-totalité des données locales d'ITER est **déjà extraite, vérifiée et prête pour le `DatabaseSeeder`** dans [REFERENTIEL_UE_ECUE_ENSEIGNANTS_SALLES_ITER.md](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/REFERENTIEL_UE_ECUE_ENSEIGNANTS_SALLES_ITER.md) et `donnees_seeders_laravel/` :
1. **`✅` Intitulés/codes officiels UE & ECUE (`L1` à `L3`, `TC_L1`, `I`, `IMT`, `EEA`)** : **38 UE (`STxxSU`) et 63 ECUE (`STxxSUE`)** — dont `STIT51` → `STIT511/512`, `STII53` → `STII531` (*Base et Frameworks*) / `STII532` (*Projet et pratique*) — ainsi que **22 enseignants réels** et **108 affectations** ;
2. **`✅` Classes / groupes et salles réelles du campus Marcory Zone 4C** : **9 classes/groupes** (`L1-G1`, `L1-G2`, `L1-G3`, `L2-INFO/IMT/EEA`, `L3-INFO/IMT/EEA`) et **19 salles réelles** (`SALLE 9`, `SALLE B1` à `SALLE B20` hors B9/B11) ;
3. **`⏳` Seul paramètre optionnel restant** : **Le nom du Responsable Interne d'Assurance Qualité (`RIAQ`)** de la CIAQ d'UTT-LOKO (paramétrable à tout moment depuis l'interface d'administration, ainsi que la confirmation RH des statuts `permanent`/`vacataire` des 22 enseignants).
