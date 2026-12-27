# Dossier de Conception UML 2.5 — Architecture Laravel
## Système Web d'Évaluation des Enseignements — UTT-LOKO / Département ITER

> **Alignement documentaire :** Ce dossier de modélisation orientée objet traduit intégralement les exigences métier, normatives et légales établies dans [SPECIFICATIONS_MAITRE_UTT_LOKO_ITER_CAMES_LARAVEL.md](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/SPECIFICATIONS_MAITRE_UTT_LOKO_ITER_CAMES_LARAVEL.md), le **cadrage vocal de M. CAMARA** (*évaluation exclusive de l'enseignement via double regard : retours anonymes étudiants + contrôle administratif des fiches de séquence*), ainsi que les données réelles 2026–2027 consolidées dans [REFERENTIEL_UE_ECUE_ENSEIGNANTS_SALLES_ITER.md](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/REFERENTIEL_UE_ECUE_ENSEIGNANTS_SALLES_ITER.md) et [donnees_seeders_laravel/](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/donnees_seeders_laravel/). Il applique une approche **100 % jetons jetables de campagne (zéro matricule, zéro table `etudiants`)**.

---

## Sommaire

1. [Introduction, périmètre & conventions UML 2.5](#1-introduction-périmètre--conventions-uml-25)
2. [Vue fonctionnelle — Diagramme de cas d'utilisation global (`01_use_case_global`)](#2-vue-fonctionnelle--diagramme-de-cas-dutilisation-global-01_use_case_global)
3. [Vue statique métier — Diagramme de classes Eloquent (`02_classes_metier_eloquent`)](#3-vue-statique-métier--diagramme-de-classes-eloquent-02_classes_metier_eloquent)
4. [Vue statique applicative — Architecture MVC + Services Laravel (`03_architecture_mvc_laravel`)](#4-vue-statique-applicative--architecture-mvc--services-laravel-03_architecture_mvc_laravel)
5. [Vue dynamique — Diagrammes de séquence critiques (`04` à `06`)](#5-vue-dynamique--diagrammes-de-séquence-critiques-04-à-06)
6. [Vue comportementale — États-transitions & Activité (`07_etats_et_activite`)](#6-vue-comportementale--états-transitions--activité-07_etats_et_activite)
7. [Passage UML vers le modèle relationnel — MLD SQL des 23 tables Laravel](#7-passage-uml-vers-le-modèle-relationnel--mld-sql-des-23-tables-laravel)

---

## 1. Introduction, périmètre & conventions UML 2.5

### 1.1. Pourquoi UML 2.5 pour le projet Laravel UTT-LOKO / ITER

Le système à développer est une **plateforme de pilotage destinée au Département ITER** (Direction, Évaluateur désigné / Responsables de filière, Scolarité et CIAQ), alimentée par une collecte anonyme **100 % par jetons jetables**. Il repose sur une architecture **orientée objet MVC + Services** sous **Laravel 11/12 (PHP 8.5)** avec **Eloquent ORM** :

| Artefact UML 2.5 | Correspondance directe dans Laravel 11/12 |
| :--- | :--- |
| **Cas d'utilisation & acteurs** | Routes back-office RBAC (`Policies`), interface minimale `/evaluer` par jeton/QR |
| **Diagramme de classes métier** | **21 modèles Eloquent** (`app/Models/*.php`) + **2 tables pivots** (`campagne_affectations`, `campagne_classes`) |
| **Diagramme d'architecture applicative** | Couches `Middlewares`, `Controllers`, `FormRequests`, `Services`, `DomPDF`, `OpenSpout` |
| **Diagrammes de séquence** | Transactions `DB::transaction()`, brûlage des jetons, garde-fous CAMES Note `139.2025`, imports CSV/XLSX |
| **Diagrammes d'états-transitions & d'activité** | Transitions d'attribut `statut` (`Campagne`, `SyntheseCames`), logique conditionnelle `has_tp` |

### 1.2. Conventions strictes appliquées dans tout le dossier

- **Notation UML 2.5 pure** : aucune notation Merise n'est mélangée dans les diagrammes. Les multiplicités s'expriment uniquement sous la forme `1`, `0..1`, `1..*`, `0..*`.
- **Dépendances fonctionnelles normatives** :
  - `Base ..> Inclus : <<include>>` (l'exécution de `Base` inclut systématiquement `Inclus`) ;
  - `Extension ..> Base : <<extend>>` (l'extension pointe vers le cas de base qu'elle enrichit conditionnellement).
- **Boîtes de classes à 3 compartiments** : nom (+ stéréotype éventuel), attributs typés, opérations principales.
- **Fragments combinés en séquence** : `alt` / `else`, `critical` (atomicité transactionnelle), `loop`.
- **Sources autonomes** : chaque diagramme est livré en **SVG vectoriel haute définition** (`conception_uml/svg/*.svg`) et en **source PlantUML versionnable** (`conception_uml/puml/*.puml`).

### 1.3. Principe directeur M. CAMARA (double regard sur l'enseignement), anonymat par conception & CSV 2026–2027

L'architecture retenue intègre la consigne explicite de **M. CAMARA** : **« On n'évalue pas la personne de l'enseignant, on évalue l'enseignement dispensé et reçu »**, en croisant deux sources complémentaires : **(a) le vécu en salle** recueilli anonymement auprès des étudiants par jetons jetables (ponctualité/assiduité constatée, clarté, adéquation contenu/objectifs) et **(b) le contrôle administratif des fiches de séquence (`FicheSequence`)** par la Direction ITER / RF (dépôt, complétude des champs, heures prévues vs réalisées, couverture des notions du programme).

Elle s'aligne à 100 % sur les 4 fichiers réels de [donnees_seeders_laravel/](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/donnees_seeders_laravel/) :

1. **Suppression définitive du matricule et de la table `etudiants`** — Aucun nom, prénom, matricule ni mot de passe étudiant n'est stocké dans le SGBD. L'accès au questionnaire sur la page unique minimale **`/evaluer`** repose exclusivement sur un **jeton jetable** (*pass de campagne*) remis sous forme de coupon imprimé (code de 8 caractères non ambigu + QR code local).
2. **1 jeton jetable = 1 « pass de campagne » par étudiant** — Chaque coupon permet d'évaluer **une seule fois** chacun des cours (ECUE) ouverts pour sa classe dans la campagne (Volet A) ainsi que le Volet B semestriel (*Organisation & Infrastructures*, si activé). Dès que tous les volets ouverts sont soumis sur ce jeton, `jetons_evaluation.is_epuise` passe à `true` (`epuise_date = DATE`) et le jeton est définitivement brûlé ; tous les jetons restants expirent automatiquement à `Campagne::cloturer()`.
3. **Saisie manuelle de l'effectif à chaque campagne (`campagne_classes`)** — La table pivot `campagne_classes` (`campagne_id`, `classe_id`, `effectif_attendu`) est renseignée lors de la création de chaque campagne. Cet `effectif_attendu` fixe à la fois le dénominateur officiel $E$ du taux de participation ($T_{\text{part}} = \frac{N}{E} \times 100$, alerte `< 35 %`) et le nombre de coupons générés pour la classe. La table `classes` ne stocke plus `effectif_inscrit`.
4. **Adaptations exactes issues des 4 CSV réels 2026–2027** :
   - **Création de la classe et table `Salle` (`salles`)** : **19 salles réelles** du campus Marcory Zone 4C (`SALLE 9`, `SALLE B1..B20` hors B9/B11) issues de `4_classes_et_salles_iter.csv` (28 lignes : 9 classes + 19 salles), reliées en `0..1` à `Affectation` et `PlanActionPdca`.
   - **Clé `Affectation.enseignant_id` nullable (`0..1`)** : supporte la ligne **91** de `3_affectations_iter_2026_2027.csv` (`STIM511`, `L3-IMT`, enseignant non précisé sur l'emploi du temps officiel) tout en bloquant `SyntheseCames` tant qu'un enseignant permanent n'est pas affecté.
   - **Attribut `Enseignant.prenoms` nullable + `nom_affiche_edt`** : **18/22 enseignants** de `1_enseignants_iter.csv` figurent sans prénom distinct sur les emplois du temps.
   - **Attribut `Ecue.source_donnee` nullable** : trace l'origine (`EDT 2026-2027` vs `FOAD utt.groupeloko.online`) des **63 ECUE** / **38 UE** de `2_maquettes_ues_ecues_iter.csv` (29 ECUE avec `has_tp = 1`).

> **Bilan exact du modèle cible :** **21 classes métier Eloquent** (9 Académique + 3 Campagnes/Jetons + 3 Urne Anonyme + 6 Gouvernance/Fiches de séquence/CAMES/PDCA/Audit) + **2 tables pivots** (`campagne_affectations`, `campagne_classes`) = **23 tables SQL de migrations Laravel** (zéro table `etudiants`, zéro login enseignant).

---

## 2. Vue fonctionnelle — Diagramme de cas d'utilisation global (`01_use_case_global`)

- **SVG vectoriel :** [01_use_case_global.svg](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/conception_uml/svg/01_use_case_global.svg)
- **Source PlantUML :** [01_use_case_global.puml](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/conception_uml/puml/01_use_case_global.puml)

![Diagramme de cas d'utilisation global UML 2.5 — UTT-LOKO ITER (100% Jetons Jetables)](conception_uml/svg/01_use_case_global.svg)

```mermaid
flowchart LR
    Dir["Acteur: Directeur ITER\n(direction_iter)"]
    Eval["Acteur: Évaluateur Désigné\n/ Resp. Filière (I, IMT, EEA)"]
    CIAQ["Acteur: CIAQ (RIAQ)"]
    Admin["Acteur: Admin Scolarité\n(admin_scolarite)"]
    Etudiant["Acteur: Étudiant Répondant\n(Jeton jetable / QR)"]

    subgraph SYS["Système Web d'Évaluation des Enseignements — UTT-LOKO (ITER)"]
        UC1(["UC1: Campagnes & effectifs attendus"])
        UC2(["UC2: Contrôler fiches de séquence"])
        UC3(["UC3: Lettre désignation 139.2025"])
        UC4(["UC4: Résultats croisés (cours & fiche séq.)"])
        UC4a(["UC4a: k-anonymat N>=5 & N<=50"])
        UC5(["UC5: PDF Fiche Synthèse CAMES"])
        UC5a(["UC5a: 5 garde-fous & SHA-256"])
        UC6(["UC6: Participation seuil 35%"])
        UC7(["UC7: 3 encadrés & éthique"])
        UC8(["UC8: Plans d'action PDCA"])
        UC9(["UC9: Rapport Filière CIAQ"])
        UC10(["UC10: Référentiel ITER"])
        UC11(["UC11: 4 CSV/Excel Q8"])
        UC12(["UC12: Coupons PDF/QR jetons"])
        UC13(["UC13: Journal audit_logs"])
        UC14(["UC14: Saisir jeton & évaluer enseignement"])
        UC14a(["UC14a: Émarger & brûler jeton"])
        UC14b(["UC14b: Compléter bloc TP"])
        UC15(["UC15: Évaluer Org. & Infra. (Volet B)"])
    end

    Dir --- UC1 & UC2 & UC3 & UC4 & UC5 & UC8
    UC4 -.->|"<<include>>"| UC4a
    UC5 -.->|"<<include>>"| UC5a
    Eval --- UC2 & UC4 & UC6 & UC7
    CIAQ --- UC4 & UC8 & UC9
    Admin --- UC10 & UC11 & UC12 & UC13
    Admin -.-> UC2
    Etudiant --- UC14 & UC15
    UC14 -.->|"<<include>>"| UC14a
    UC15 -.->|"<<include>>"| UC14a
    UC14b -.->|"<<extend>>"| UC14
```

### 2.1. Recensement des acteurs du système

| Acteur | Rôle technique Laravel | Périmètre et restrictions |
| :--- | :--- | :--- |
| **Directeur ITER** | `direction_iter` | **M. GNENESSIO ROBERT**. Pilotage des campagnes à la demande (`Q4`) et saisie des effectifs attendus, lettres de désignation (Note `139.2025`), lecture intégrale des résultats (`Q16`), génération et remise en entretien des Fiches Synthèse CAMES (`Q18`). |
| **Évaluateur Désigné / Resp. de Filière** | `evaluateur_responsable` | Périmètre restreint à sa filière (`I`, `IMT` ou `EEA`) et aux campagnes où une lettre de désignation valide existe. Saisie des 3 encadrés qualitatifs et suivi du taux de participation. |
| **Cellule Qualité CIAQ (RIAQ)** | `ciaq` | Consultation des indicateurs agrégés et Volet B (organisation et infrastructures), suivi des plans d'action PDCA (`C.1.4.6.5`), exports consolidés PDF/Excel anonymisés. |
| **Admin Scolarité** | `admin_scolarite` | Maintenance du référentiel pédagogique 2026–2027, imports des 4 CSV/XLSX (`Q8`, sans fichier étudiants), génération et impression des **coupons PDF/QR de jetons jetables**, consultation technique de `audit_logs`. |
| **Étudiant Répondant** *(sans compte)* | Aucun compte — coupon jeton / QR sur `/evaluer` | Saisie ponctuelle du code jeton de sa classe (`L1-G1..G3`, `L2-INFO/IMT/EEA`, `L3-INFO/IMT/EEA`) pour remplir le Volet A et le Volet B. Aucun profil personnel, aucun accès aux résultats ni aux bilans. |

> **Exclusion métier stricte (`Q18`, `Q19 : JAMAIS`, `Q20 : NON`) :** L'**Enseignant** n'est **pas** un acteur connecté du système. Aucune route `/teacher/login`, aucun compte `users` enseignant et aucune consultation en ligne croisée entre pairs n'existent. La restitution s'effectue exclusivement lors d'un **entretien humain** avec remise du PDF officiel.

### 2.2. Fiches descriptives détaillées des cas d'utilisation (UC1 à UC15)

| Code | Cas d'utilisation | Acteur(s) principal(aux) | Préconditions | Flux principal résumé | Postconditions & règles clés |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **UC1** | Gérer campagnes & effectifs attendus (Q4 / Q27) | Directeur ITER | Rôle `direction_iter`. | Création en `brouillon`, choix des affectations (`campagne_affectations`), **saisie manuelle de `effectif_attendu` par classe (`campagne_classes`)**, choix `cible_enseignants` (`permanents_uniquement` par défaut Q27 ou `tous`), ouverture et clôture avant publication des notes. | Cycle strict `brouillon` → `ouverte` → `cloturee`. La clôture invalide immédiatement tous les jetons restants. |
| **UC2** | Contrôler les fiches de séquence déposées | Directeur ITER, Évaluateur / RF *(Admin Scolarité en saisie dépôt)* | Affectation existante ; fiche papier/PDF déposée en fin de cours. | Pointage du **statut de dépôt** (`non_deposee`, `deposee_retard`, `deposee_a_temps`), vérification de la **complétude des champs**, saisie du **volume horaire prévu vs réalisé** et du **taux de couverture des notions**, ajout facultatif du scan PDF et des observations de la Direction. | Enregistré dans `fiches_sequences` (`0..1` par `Affectation`), zéro login enseignant (`Q19`). Alimente la vue croisée de `UC4`. |
| **UC3** | Enregistrer la lettre de désignation | Directeur ITER | Évaluateur (`User`) existant. | Saisie de `reference_lettre`, `date_signature_lettre`, `autorite_signataire` et dépôt du scan signé (Note CAMES `139.2025`). | Stockage sécurisé du justificatif et vérification d'antériorité avant tout PDF CAMES. |
| **UC4** | Consulter résultats croisés (retours cours & fiche séquence) | Directeur ITER, Évaluateur, CIAQ | Campagne existante ; périmètre filière respecté. | Affichage croisé : **(1)** retours anonymes étudiants (sans modération `Q16`, répartition `1..4` + `Sans objet`, moyennes, écart-type, alerte `< 35 %`) et **(2)** état de conformité de la **fiche de séquence (`fiches_sequences`)** + contexte métier. | `<<include>>` UC4a. Verbatims bruts visibles uniquement par Direction ITER (et Évaluateur autorisé). |
| **UC4a** | Appliquer *k*-anonymat (`N ≥ 5`) & plafond `N ≤ 50` | Système (inclus par UC4) | Requête de lecture statistique. | Masquage complet des scores et verbatims si `N < 5` ; échantillonnage aléatoire reproductible à graine si `N > 50` pour le volet CAMES. | Protection contre la ré-identification de petits groupes. |
| **UC5** | Générer PDF Fiche Synthèse CAMES | Directeur ITER | Campagne `cloturee` ou complète ; `SyntheseCames` préparée. | Vérification des 5 garde-fous, calcul sur **25 lignes exactes** (exclusion de `CAMES-04`), rendu `DomPDF` UTF-8 avec logo UTT-LOKO, calcul SHA-256 et archivage. | `<<include>>` UC5a. Document destiné à la remise en entretien humain (`Q18`). |
| **UC5a** | Vérifier 5 garde-fous CAMES & sceller SHA-256 | Système (inclus par UC5) | Appel interne par `CamesComplianceValidator`. | Contrôle : (1) titulaire permanent renseigné, (2) `N ≥ 5`, (3) `date_signature_lettre < date_fiche_synthese`, (4) 3 personnes distinctes (éval. enseignements ≠ pédag. ≠ titulaire du cours), (5) 3 encadrés + Code d'Éthique. Calcul SHA-256. | Blocage HTTP `422` si un seul contrôle échoue ; horodatage et empreinte enregistrés sinon. |
| **UC6** | Suivre la participation en temps réel | Évaluateur, Directeur ITER | Campagne `ouverte`. | Décompte des bulletins soumis ou jetons émargés par classe divisé par `campagne_classes.effectif_attendu`. Indicateur d'alerte si `T_part < 35 %`. | Aucun accès aux réponses de l'urne tant que la règle `N ≥ 5` n'est pas satisfaite. |
| **UC7** | Rédiger les 3 encadrés & engagement éthique | Évaluateur Désigné | `DesignationEvaluateur` valide et `N ≥ 5`. | Saisie qualitative (points forts, aspects à améliorer, remarques), nom de l'évaluateur pédagogique (distinct), validation de l'engagement éthique CAMES. | Enregistrement dans `syntheses_cames` en état `brouillon`. |
| **UC8** | Piloter les plans d'action PDCA | Directeur ITER, CIAQ | Campagne évaluée ou clôturée. | Création d'actions correctives reliées à une filière, affectation ou salle (`SALLE B13`, etc.), suivi `planifie` → `en_cours` → `realise`. | Preuve d'amélioration continue exigée par le référentiel MESRS/DGQE `C.1.4.6.5`. |
| **UC9** | Exporter Rapport Filière CIAQ & Excel | CIAQ (RIAQ) | Droits `ciaq` ou `direction_iter`. | Agrégation consolidée par filière (`I`, `IMT`, `EEA`), inclusion du Volet B et des synthèses de fiches de séquence, génération PDF et export `.xlsx` strictement anonymisé (`N ≥ 5`). | Journalisation `audit_logs` de l'export (sans contenu individuel). |
| **UC10** | Gérer le référentiel ITER | Admin Scolarité | Rôle `admin_scolarite`. | CRUD des départements, années académiques, filières (`TC_L1`, `I`, `IMT`, `EEA`), classes (`9`), salles (`19`), UE (`38`), ECUE (`63`), enseignants (`22`) et affectations (`N:M`). | Toute mutation est tracée dans `audit_logs` (Art. 41). **Zéro table `etudiants`.** |
| **UC11** | Importer les 4 CSV / Excel Scolarité (Q8) | Admin Scolarité | Gabarit `.csv`/`.xlsx` UTF-8 conforme. | Analyse par `OpenSpout` des 4 fichiers (`enseignants`, `maquettes`, `affectations`, `classes & salles`), `updateOrCreate` en transaction avec tolérance `null-safe` (`prenoms`, `enseignant_id`, `salle_id`). | Rapport ligne par ligne (créées, mises à jour, rejetées) + trace `audit_logs`. |
| **UC12** | Générer & imprimer coupons PDF/QR jetons | Admin Scolarité | Campagne `ouverte`, `effectif_attendu > 0` pour la classe. | Génération d'un lot de codes aléatoires de 8 caractères non ambigus (à hauteur de `effectif_attendu`), stockage exclusif du hash SHA-256 (`token_hash`), export planche PDF imprimable avec QR codes locaux (ou CSV). | Coupons distribués physiquement aux étudiants ; zéro rattachement à un nom ou matricule. |
| **UC13** | Consulter le journal `audit_logs` | Admin Scolarité | Rôle `admin_scolarite`. | Recherche et filtrage paginé des actions back-office (imports, ouvertures campagnes, dépôts fiches de séquence, lots de coupons, exports PDF). | Zéro trace des routes `/evaluer/*` ni des réponses dans le journal. |
| **UC14** | Saisir jeton & évaluer la qualité d'un enseignement reçu (Volet A) | Étudiant Répondant | Campagne `ouverte`, jeton valide et non épuisé, ECUE non encore émargé sur ce jeton. | Accès sur `/evaluer` par code ou scan QR ; affichage des enseignements ouverts de sa classe (`À évaluer` / `Évalué`) ; remplissage des 26 items CAMES (`1..4` ou `Sans objet = NULL`), 2 items ITER et 3 champs ouverts facultatifs ; brouillon `localStorage` ; soumission atomique. | `<<include>>` UC14a ; `<<extend>>` UC14b si `ecue.has_tp == true`. Purge `localStorage` après `COMMIT`. |
| **UC14a** | Émarger jeton & brûler si épuisé | Système (inclus par UC14, UC15) | Transaction `DB::transaction()` ouverte. | Insertion dans `emargements_jeton` (`emarge_date` tronquée à `DATE`) ; si tous les volets ouverts de la classe sont désormais soumis sur ce jeton, passage à `is_epuise = true` (`epuise_date = DATE`) ; insertion indépendante d'un `UUID v4` dans `soumissions_anonymes` et des `reponses_details`. | **Zéro clé étrangère** vers l'urne, zéro IP, zéro heure fine (Loi `2013-450`). |
| **UC14b** | Compléter le bloc TP | Étudiant Répondant | `ecue.has_tp == true` (29/63 ECUE). | Affichage conditionnel des 3 critères `ITER-TP-01..03` (équipements, adéquation CM/TP, encadrement). | Réponses rattachées à la même `SoumissionAnonyme`. |
| **UC15** | Évaluer Org. & Infra. (Volet B) | Étudiant Répondant | Campagne `ouverte` avec `inclure_volet_semestriel = true`, Volet B non encore émargé sur ce jeton. | Évaluation 1 fois par jeton des 14 critères fermés et 2 champs ouverts (services, emploi du temps, salles B1..B20 / Salle 9, Wi-Fi, équipements). | `<<include>>` UC14a avec `type_volet = semestriel` et `affectation_id = NULL`. |

---

## 3. Vue statique métier — Diagramme de classes Eloquent (`02_classes_metier_eloquent`)

- **SVG vectoriel :** [02_classes_metier_eloquent.svg](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/conception_uml/svg/02_classes_metier_eloquent.svg)
- **Source PlantUML :** [02_classes_metier_eloquent.puml](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/conception_uml/puml/02_classes_metier_eloquent.puml)

![Diagramme de classes métier UML 2.5 — 21 Modèles Eloquent + 2 Pivots (23 Tables SQL)](conception_uml/svg/02_classes_metier_eloquent.svg)

```mermaid
classDiagram
    class Departement { +id; +code; +intitule; +directeur_nom }
    class AnneeAcademique { +id; +libelle; +is_courante }
    class Filiere { +id; +code; +niveau_entree }
    class Classe { +id; +code; +niveau }
    class Salle { +id; +code; +intitule; +batiment_ou_zone }
    class Ue { +id; +code; +semestre; +credits_cect }
    class Ecue { +id; +code; +vh_cm; +vh_td; +vh_tp; +has_tp; +source_donnee }
    class Enseignant { +id; +matricule_interne; +nom; +prenoms; +nom_affiche_edt; +statut }
    class Affectation { +id; +semestre; +enseignant_id; +salle_id; +creneau_edt }

    class Campagne { +id; +titre; +cible_enseignants; +statut; +seuil_k_anonymat }
    class JetonEvaluation { +id; +token_hash; +is_epuise; +epuise_date }
    class EmargementJeton { +id; +type_volet; +emarge_date }

    class Question { +id; +code; +volet; +inclure_fiche_synthese_cames; +requiert_tp }
    class SoumissionAnonyme { +id; +uuid; +type_volet; +submitted_date; +suspect_uniforme }
    class ReponseDetail { +id; +valeur_numerique; +valeur_texte; +masquer_impression }

    class User { +id; +username; +role; +filiere_id; +enseignant_lie_id }
    class DesignationEvaluateur { +id; +reference_lettre; +date_signature_lettre }
    class FicheSequence { +id; +statut_depot; +qualite_remplissage; +vh_prevu_total; +vh_realise_total; +couverture_notions }
    class SyntheseCames { +id; +effectif_echantillon_retenu; +date_fiche_synthese; +pdf_sha256 }
    class PlanActionPdca { +id; +axe_concerne; +constat; +action_decidee; +statut }
    class AuditLog { +id; +action; +cible_type; +details_json; +ip_admin }

    Departement "1" --> "1..*" Filiere
    Filiere "1" --> "0..*" Classe
    Filiere "1" --> "0..*" Ue
    AnneeAcademique "1" --> "0..*" Classe
    Ue "1" *-- "1..*" Ecue
    Ecue "1" --> "0..*" Affectation
    Classe "1" --> "0..*" Affectation
    AnneeAcademique "1" --> "0..*" Affectation
    Enseignant "0..1" --> "0..*" Affectation
    Salle "0..1" --> "0..*" Affectation
    Salle "0..1" --> "0..*" PlanActionPdca
    Campagne "0..*" -- "0..*" Classe : campagne_classes (effectif_attendu)
    Campagne "0..*" -- "0..*" Affectation : campagne_affectations
    Campagne "1" *-- "0..*" JetonEvaluation
    JetonEvaluation "1" *-- "0..*" EmargementJeton
    SoumissionAnonyme "1" *-- "1..*" ReponseDetail
    Question "1" --> "0..*" ReponseDetail
    Affectation "1" --> "0..1" FicheSequence
    User "0..1" --> "0..*" FicheSequence
    User "1" --> "0..*" DesignationEvaluateur
    DesignationEvaluateur "1" --> "0..*" SyntheseCames
    Affectation "1" --> "0..*" SyntheseCames
    Campagne "1" --> "0..*" PlanActionPdca
    User "0..1" --> "0..*" AuditLog
```

### 3.1. Organisation en 4 packages UML et barrière d'anonymat ARTCI

1. **Package `Académique ITER` (9 modèles — zéro `Etudiant`)** : `Departement`, `AnneeAcademique`, `Filiere`, `Classe`, `Salle`, `Ue`, `Ecue`, `Enseignant`, `Affectation`.
   - Composition stricte `Ue "1" *-- "1..*" Ecue` : un ECUE n'existe jamais sans son UE parente (`STxxSU` → `STxxSUE`).
   - Pivot métier `N:M` matérialisé par `Affectation` (`Q6`) avec clés étrangères optionnelles `enseignant_id` (`0..1` pour `STIM511`) et `salle_id` (`0..1`).
   - Classe `Enseignant` stéréotypée *Entity sans login (`Q19`)* : elle ne descend pas d'`Authenticatable` et n'est liée à aucun identifiant de connexion.
2. **Package `Campagnes & Jetons Jetables` (3 modèles + 2 tables pivots)** : `Campagne`, `JetonEvaluation`, `EmargementJeton` (+ `campagne_classes` portant `effectif_attendu`, et `campagne_affectations`).
   - `JetonEvaluation` stocke exclusivement le hash SHA-256 (`token_hash`) du coupon jetable et passe à `is_epuise = true` dès que tous les volets ouverts de la classe sont soumis (ou à la clôture).
   - `EmargementJeton` trace uniquement *quel volet a déjà été voté sur ce jeton*, avec une date tronquée au jour (`DATE`).
3. **Package `Urne Anonyme ARTCI` (3 modèles)** : `Question`, `SoumissionAnonyme`, `ReponseDetail`.
   - **Barrière physique « ZÉRO FK / ZÉRO IDENTITÉ »** : aucune association ni clé étrangère ne relie `JetonEvaluation` ou `EmargementJeton` à `SoumissionAnonyme`. Même avec un accès complet en lecture au SGBD, il est impossible de relier un bulletin à un coupon ni à une personne.
   - `Question.inclure_fiche_synthese_cames` conserve les **26 items** CAMES dans la base (pour le CIAQ) tout en n'exportant que **25 lignes** dans la Fiche Synthèse officielle (exclusion de `CAMES-04`).
4. **Package `Gouvernance RBAC, Fiches de Séquence, Conformité CAMES, PDCA & Audit` (6 modèles)** : `User`, `DesignationEvaluateur`, **`FicheSequence`**, `SyntheseCames`, `PlanActionPdca`, `AuditLog`.
   - **`FicheSequence`** (`0..1` par `Affectation`) matérialise le contrôle administratif demandé par **M. CAMARA** : statut et date de dépôt, complétude des champs, volume horaire prévu vs réalisé, couverture des notions du programme et observations de la Direction (**sans login enseignant**).
   - `User.enseignant_lie_id` (`0..1`) sert exclusivement à **empêcher l'auto-évaluation** (un responsable de filière ne peut pas produire la fiche d'un cours qu'il enseigne lui-même).
   - `PlanActionPdca` ne comporte plus d'option d'exposition étudiante : le suivi PDCA est un outil interne Direction ITER / CIAQ (preuve DGQE `C.1.4.6.5`).

---

## 4. Vue statique applicative — Architecture MVC + Services Laravel (`03_architecture_mvc_laravel`)

- **SVG vectoriel :** [03_architecture_mvc_laravel.svg](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/conception_uml/svg/03_architecture_mvc_laravel.svg)
- **Source PlantUML :** [03_architecture_mvc_laravel.puml](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/conception_uml/puml/03_architecture_mvc_laravel.puml)

![Architecture MVC et Services Laravel 11/12 — UTT-LOKO ITER](conception_uml/svg/03_architecture_mvc_laravel.svg)

```mermaid
flowchart TB
    subgraph L1["1. Présentation & Middlewares"]
        V1["Blade Back-Office + Chart.js"]
        V2["Blade /evaluer + Alpine.js\n(Jeton/QR < 100 Ko)"]
        MW1["EnsureRoleMiddleware (RBAC)"]
        MW2["StripStudentIpMiddleware (/evaluer/*)"]
    end
    subgraph L2["2. Controllers, FormRequests & Policies"]
        C1["TokenVoteController"]
        C2["ScolariteImportController"]
        C3["CampagneController & FicheSequenceController"]
        C4["SyntheseCamesController"]
        C5["CiaqReportController"]
    end
    subgraph L3["3. Services Métier (app/Services/)"]
        S1["AnonymizationVoteService"]
        S2["StatisticalAggregationService"]
        S3["CamesComplianceValidator"]
        S4["CamesPdfGeneratorService & TokenCouponPdfService"]
        S5["ScolariteImportService"]
    end
    subgraph L4["4. Persistance & Librairies locales"]
        DB[("21 Modèles Eloquent + 2 pivots\n(23 tables SQL)")]
        PDF["barryvdh/laravel-dompdf"]
        XLS["openspout / laravel-excel"]
        ST["Storage local + SHA-256"]
    end

    V2 --> MW2 --> C1 --> S1 --> DB
    V1 --> MW1 --> C2 --> S5 --> XLS
    S5 --> DB
    MW1 --> C3 --> S4
    MW1 --> C4 --> S3 & S2 & S4
    S4 --> PDF & ST
    MW1 --> C5 --> S2 --> DB
```

### 4.1. Responsabilités des Services métier (`app/Services/`)

| Service | Responsabilité unique | Dépendances principales |
| :--- | :--- | :--- |
| **`AnonymizationVoteService`** | Exécute la transaction atomique `DB::transaction()` d'émargement du jeton, brûle le coupon si tous les volets ouverts sont complétés (`is_epuise = true`), et dépose un bulletin anonyme (`UUID v4`, `DATE`, zéro IP/User-Agent, détection `suspect_uniforme`). | `JetonEvaluation`, `EmargementJeton`, `SoumissionAnonyme`, `ReponseDetail` |
| **`StatisticalAggregationService`** | Calcule fréquences `n1..n4`, pourcentages **hors `Sans objet (NULL)`**, moyennes, écart-type, taux de participation ($N / \text{effectif\_attendu}$, alerte `< 35 %`), masque *k*-anonymat (`N < 5`) et tirage reproductible à graine (`N ≤ 50`). | `SoumissionAnonyme`, `ReponseDetail`, `Question`, `campagne_classes` |
| **`CamesComplianceValidator`** | Vérifie les **5 garde-fous bloquants** de la Note CAMES `139.2025` (enseignant permanent renseigné, `N ≥ 5`, `date_signature_lettre < date_fiche_synthese`, 3 personnes distinctes, 3 encadrés + Code d'Éthique). | `SyntheseCames`, `DesignationEvaluateur`, `Affectation`, `Enseignant` |
| **`CamesPdfGeneratorService` & `TokenCouponPdfService`** | Génère d'une part le PDF officiel de la Fiche Synthèse CAMES (**25 lignes** hors `CAMES-04`, logo UTT-LOKO, hash `SHA-256`), et d'autre part les **planches PDF de coupons jetables** (code 8 car. + QR code local, stockés uniquement sous forme SHA-256). | `barryvdh/laravel-dompdf`, `Storage`, `AuditLog` |
| **`ScolariteImportService`** | Ingère en transaction les **4 gabarits CSV/XLSX (`Q8`)** (`enseignants`, `maquettes`, `affectations`, `classes & salles` — **zéro import étudiants**) avec logique `null-safe`, normalisation `L1` → `TC_L1` (`Q3`), activation automatique `has_tp` si `vh_tp > 0`. | `openspout`, `Salle`, `Classe`, `Ue`, `Ecue`, `Enseignant`, `Affectation`, `AuditLog` |

---

## 5. Vue dynamique — Diagrammes de séquence critiques (`04` à `06`)

### 5.1. Séquence 04 — Vote anonyme par jeton jetable & auto-destruction

- **SVG vectoriel :** [04_sequence_vote_anonyme.svg](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/conception_uml/svg/04_sequence_vote_anonyme.svg)
- **Source PlantUML :** [04_sequence_vote_anonyme.puml](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/conception_uml/puml/04_sequence_vote_anonyme.puml)

![Diagramme de séquence — Vote anonyme par jeton jetable et auto-destruction](conception_uml/svg/04_sequence_vote_anonyme.svg)

```mermaid
sequenceDiagram
    autonumber
    actor Etu as Étudiant Répondant (Coupon / QR)
    participant Ctrl as TokenVoteController (/evaluer)
    participant Req as SubmitVoteRequest
    participant Svc as AnonymizationVoteService
    participant Jeton as JetonEvaluation & EmargementJeton
    participant Urne as Urne Anonyme

    Etu->>Ctrl: POST /evaluer/{volet} (code_jeton, réponses, durée — SANS IP)
    Ctrl->>Req: valider(1..4|NULL, textes facultatifs, has_tp)
    Req-->>Ctrl: données validées
    alt Campagne fermée OU jeton invalide/épuisé OU volet déjà émargé
        Ctrl->>Jeton: vérifier SHA-256(code), is_epuise=false & unicité volet
        Ctrl-->>Etu: 422 / Jeton invalide, épuisé ou volet déjà soumis
    else Jeton valide et volet non émargé
        critical DB::transaction() — Barrière ARTCI
            Ctrl->>Svc: enregistrerVoteAnonyme(token_hash, volet, réponses)
            Svc->>Jeton: INSERT EmargementJeton(emarge_date=DATE)
            Svc->>Jeton: si complet : is_epuise=true, epuise_date=DATE
            Svc->>Urne: INSERT SoumissionAnonyme (UUID v4, ZÉRO jeton_id)
            Svc->>Urne: INSERT N × ReponseDetail (1..4|NULL)
            Svc-->>Ctrl: COMMIT
        end
        Ctrl-->>Etu: 200 OK — Purge localStorage (jeton brûlé si complet)
    end
```

**Points de vigilance garantis par le flux :**
- Le middleware `StripStudentIpMiddleware` neutralise toute trace d'adresse IP et de `User-Agent` sur les routes `/evaluer/*`.
- Le fragment `critical` assure qu'un jeton ne peut jamais être émargé ou brûlé sans que son bulletin soit effectivement déposé (et inversement).
- La détection `suspect_uniforme` s'exécute en mémoire (ex. durée `< 20 s` ou réponses intégralement identiques) sans jamais rejeter automatiquement le vote (Art. 25 de la Loi `2013-450`).

### 5.2. Séquence 05 — Contrôles Note CAMES `139.2025` & export PDF Fiche Synthèse (`SHA-256`)

- **SVG vectoriel :** [05_sequence_fiche_synthese_cames.svg](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/conception_uml/svg/05_sequence_fiche_synthese_cames.svg)
- **Source PlantUML :** [05_sequence_fiche_synthese_cames.puml](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/conception_uml/puml/05_sequence_fiche_synthese_cames.puml)

![Diagramme de séquence — Fiche Synthèse CAMES Note 139.2025 et PDF SHA-256](conception_uml/svg/05_sequence_fiche_synthese_cames.svg)

```mermaid
sequenceDiagram
    autonumber
    actor Dir as Directeur ITER
    participant Ctrl as SyntheseCamesController
    participant Val as CamesComplianceValidator
    participant Stat as StatisticalAggregationService
    participant Pdf as CamesPdfGeneratorService
    participant Aud as AuditLog & Storage

    Dir->>Ctrl: POST /syntheses-cames/{id}/export-pdf
    Ctrl->>Val: verifierConformite(synthese, affectation, designation)
    alt Violation d'un des 5 garde-fous CAMES
        Val-->>Ctrl: ValidationException (motifs précis)
        Ctrl-->>Dir: 422 — Génération PDF bloquée
    else Tous les garde-fous validés
        Val-->>Ctrl: conforme = true
        Ctrl->>Stat: agregerPourCames(inclure_synthese=true, max=50)
        Stat-->>Ctrl: stats 25 lignes (hors CAMES-04) + graine
        Ctrl->>Pdf: rendrePdf(logo UTT-LOKO, 25 lignes, double sign.)
        Pdf->>Aud: stocker PDF + hash SHA-256 + INSERT AuditLog
        Ctrl-->>Dir: PDF officiel (remise entretien humain Q18)
    end
```

**Les 5 garde-fous bloquants vérifiés par `CamesComplianceValidator` :**
1. L'affectation possède un **`enseignant_id` non nul** (cas `STIM511` bloqué tant qu'il est vacant) dont le statut est **`permanent`** (`Q27`).
2. L'effectif répondant satisfait **`N ≥ 5`** (*k*-anonymat).
3. La chronologie réglementaire est respectée : **`date_signature_lettre < date_fiche_synthese`** (Note CAMES `139.2025`).
4. Les trois acteurs sont **strictement distincts** : évaluateur des enseignements ≠ évaluateur pédagogique ≠ enseignant titulaire du cours évalué.
5. Les **3 encadrés qualitatifs** sont renseignés et la case **Code d'Éthique CAMES** est validée.

### 5.3. Séquence 06 — Import transactionnel des 4 CSV / Excel Scolarité (`Q8`, sans étudiants)

- **SVG vectoriel :** [06_sequence_import_scolarite.svg](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/conception_uml/svg/06_sequence_import_scolarite.svg)
- **Source PlantUML :** [06_sequence_import_scolarite.puml](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/conception_uml/puml/06_sequence_import_scolarite.puml)

![Diagramme de séquence — Import transactionnel des 4 CSV/Excel Scolarité Q8](conception_uml/svg/06_sequence_import_scolarite.svg)

```mermaid
sequenceDiagram
    autonumber
    actor Adm as Admin Scolarité
    participant Ctrl as ScolariteImportController
    participant Svc as ScolariteImportService
    participant DB as DB::transaction (Référentiel)
    participant Aud as AuditLog

    Adm->>Ctrl: POST /admin/imports/{type} (.csv / .xlsx UTF-8)
    Ctrl->>Svc: importer(type, fichier)
    Svc->>Svc: valider en-têtes normalisés
    loop Pour chaque ligne des 4 CSV/XLSX (sans étudiants)
        Svc->>DB: updateOrCreate(Salle / Classe / Enseignant / UE / ECUE)
        Svc->>DB: updateOrCreate(Affectation[classe, ecue, ens?, salle?])
        DB-->>Svc: créée / maj / rejetée + motif ligne
    end
    Svc->>Aud: INSERT AuditLog('import_scolarite', stats_json)
    Svc-->>Ctrl: ImportReportDTO
    Ctrl-->>Adm: Rapport récapitulatif téléchargeable
```

**Comportement idempotent et `null-safe` sur les 4 CSV réels :**
- Rejouer deux fois le même fichier met à jour les enregistrements existants sans créer de doublons (`updateOrCreate` sur les clés naturelles `code` / `matricule_interne` / clé composite d'affectation).
- Les **18/22 enseignants** sans prénom distinct sont acceptés sans erreur (`prenoms = NULL`).
- La ligne **91** (`STIM511`) est importée avec `enseignant_id = NULL` et un avertissement informatif non bloquant.
- Toute ligne de niveau `L1` force automatiquement `filiere_code = TC_L1` (`Q3`), tout ECUE avec `vh_tp > 0` active `has_tp = true`, et **aucune liste nominative d'étudiants n'est importée** (les effectifs sont saisis par campagne).

---

## 6. Vue comportementale — États-transitions & Activité (`07_etats_et_activite`)

- **SVG vectoriel :** [07_etats_et_activite.svg](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/conception_uml/svg/07_etats_et_activite.svg)
- **Source PlantUML :** [07_etats_et_activite.puml](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/conception_uml/puml/07_etats_et_activite.puml)

![Diagrammes d'états-transitions et d'activité UML 2.5 — UTT-LOKO ITER (Jetons Jetables)](conception_uml/svg/07_etats_et_activite.svg)

```mermaid
stateDiagram-v2
    state "Cycle de vie Campagne & Jetons (Q4)" as Camp {
        [*] --> Brouillon : Affectations & effectifs_attendus saisis
        Brouillon --> Ouverte : ouvrir() [génère jetons pass]
        Ouverte --> Cloturee : cloturer() [expire jetons restants]
        Cloturee --> [*]
    }
    state "Cycle de vie SyntheseCames (Note 139.2025)" as Syn {
        [*] --> SynBrouillon : 3 encadrés saisis (N >= 5)
        SynBrouillon --> ValideePdfScelle : valider() [5 garde-fous]
        ValideePdfScelle --> RemiseEnEntretien : remettreEnEntretien() (Q18)
        RemiseEnEntretien --> [*]
    }
```

### 6.1. Garde-fous des transitions d'états

- **`Campagne` & `JetonEvaluation`** :
  - `brouillon` → `ouverte` exige au moins une affectation rattachée dans `campagne_affectations` et au moins une classe dans `campagne_classes` ayant **`effectif_attendu > 0`** ; elle déclenche la génération du lot de jetons jetables.
  - `ouverte` → `cloturee` expire automatiquement tous les coupons non épuisés (`is_epuise = true`) et gèle définitivement les formulaires ; cette transition intervient **avant la publication des notes d'examen**.
- **`SyntheseCames`** :
  - `brouillon` → `validee` déclenche `CamesComplianceValidator` et verrouille le contenu des 3 encadrés dès que l'empreinte `pdf_sha256` est écrite (Loi ivoirienne `2013-546`).
  - `validee` → `remise_entretien` trace la date de remise physique du bilan PDF à l'enseignant lors de l'entretien individuel (`Q18`) et lance la rétention d'archive (5 ans).

### 6.2. Parcours d'activité répondant sur `/evaluer` & résilience réseau (`localStorage`)

1. Saisie du **code jeton de 8 caractères** ou scan du **QR code** imprimé sur le coupon (aucun compte, aucun matricule).
2. Choix d'un volet non encore émargé sur ce jeton :
   - **Volet A (ECUE)** : 26 items CAMES (`1..4` ou `Sans objet`) + 2 items ITER + 3 zones ouvertes facultatives ; **si `ecue.has_tp == true`**, insertion dynamique des **3 items `ITER-TP-01..03`**.
   - **Volet B (Semestriel)** : 14 items fermés + 2 champs ouverts sur l'organisation et les infrastructures du campus Marcory (1 fois par jeton).
3. Chaque réponse est sauvegardée localement dans `localStorage` pour éviter toute perte sur réseau mobile instable.
4. La soumission exécute `DB::transaction()` (émargement du jeton, dépôt anonyme, **brûlage définitif si tous les volets ouverts sont soumis**) puis **purge immédiatement `localStorage`**.

---

## 7. Passage UML vers le modèle relationnel — MLD SQL des 23 tables Laravel

Conformément aux règles standards de dérivation UML → Relationnel (une classe persistante = une table au pluriel *snake_case* ; une association `1`–`0..*` = clé étrangère côté `0..*` ; une association `0..*`–`0..*` = table pivot dédiée), les **21 modèles Eloquent** et les **2 tables pivots** (`campagne_affectations`, `campagne_classes`) produisent exactement **23 tables SQL** (MySQL 8 / MariaDB / SQLite tests).

### 7.1. Package Académique ITER (`9 tables` — zéro table `etudiants`)

| Table SQL (`Model`) | Colonnes clés, types SQL & contraintes (`PK`, `FK`, `UQ`, `NULL`) | Index & notes de mapping CSV 2026–2027 |
| :--- | :--- | :--- |
| **`departements`** (`Departement`) | `id` BIGINT `PK`, `code` VARCHAR(16) `UQ`, `intitule` VARCHAR(150), `directeur_nom` VARCHAR(120), `directeur_titre` VARCHAR(150), `timestamps` | Seed initial : `ITER` (*M. GNENESSIO ROBERT*) + 5 autres départements UTT-LOKO. |
| **`annees_academiques`** (`AnneeAcademique`) | `id` BIGINT `PK`, `libelle` VARCHAR(15) `UQ`, `date_debut` DATE, `date_fin` DATE, `is_courante` BOOLEAN DEFAULT `false`, `timestamps` | Valeur active : `2026-2027` (`19/10/2026` – `20/02/2027` pour S1/S3/S5). |
| **`filieres`** (`Filiere`) | `id` BIGINT `PK`, `departement_id` BIGINT `FK`→`departements`, `code` VARCHAR(12) `UQ`, `intitule` VARCHAR(150), `niveau_entree` ENUM(`L1`,`L2`), `responsable_user_id` BIGINT `FK NULL`→`users`, `timestamps` | 4 codes ITER : `TC_L1`, `I`, `IMT`, `EEA` (aucune filière `GE` en L3). |
| **`classes`** (`Classe`) | `id` BIGINT `PK`, `annee_academique_id` BIGINT `FK`→`annees_academiques`, `filiere_id` BIGINT `FK`→`filieres`, `code` VARCHAR(20), `intitule` VARCHAR(150), `niveau` ENUM(`L1`,`L2`,`L3`), `timestamps` | `UQ(annee_academique_id, code)`. 9 classes : `L1-G1..G3`, `L2-INFO/IMT/EEA`, `L3-INFO/IMT/EEA`. **Sans colonne `effectif_inscrit`** (porté par `campagne_classes`). |
| **`salles`** (`Salle`) | `id` BIGINT `PK`, `code` VARCHAR(24) `UQ`, `intitule` VARCHAR(120), `batiment_ou_zone` VARCHAR(120), `capacite` SMALLINT UNSIGNED `NULL`, `timestamps` | 19 salles réelles issues de `4_classes_et_salles_iter.csv` (`SALLE 9`, `SALLE B1..B20` hors B9/B11). |
| **`ues`** (`Ue`) | `id` BIGINT `PK`, `filiere_id` BIGINT `FK`→`filieres`, `code` VARCHAR(10) `UQ`, `intitule` VARCHAR(180), `niveau` ENUM(`L1`,`L2`,`L3`), `semestre` ENUM(`S1`,`S2`,`S3`,`S4`,`S5`,`S6`), `credits_cect` TINYINT UNSIGNED `NULL`, `timestamps` | 38 UE (`STxxSU`, 6 caractères). Index `(niveau, semestre, filiere_id)`. |
| **`ecues`** (`Ecue`) | `id` BIGINT `PK`, `ue_id` BIGINT `FK`→`ues` (`ON DELETE CASCADE`), `code` VARCHAR(12) `UQ`, `intitule` VARCHAR(180), `vh_cm` SMALLINT UNSIGNED DEFAULT `0`, `vh_td` SMALLINT UNSIGNED DEFAULT `0`, `vh_tp` SMALLINT UNSIGNED DEFAULT `0`, `credits_cect` TINYINT UNSIGNED `NULL`, `has_tp` BOOLEAN DEFAULT `false`, `source_donnee` VARCHAR(60) `NULL`, `timestamps` | 63 ECUE (`STxxSUE`, 7 caractères ; 29 avec `has_tp = true`). |
| **`enseignants`** (`Enseignant`) | `id` BIGINT `PK`, `matricule_interne` VARCHAR(24) `UQ`, `civilite` VARCHAR(10) DEFAULT `M.`, `nom` VARCHAR(100), `prenoms` VARCHAR(120) `NULL`, `nom_affiche_edt` VARCHAR(160), `statut` ENUM(`permanent`,`vacataire`,`associe`), `grade_cames` VARCHAR(40) `NULL`, `cts_cames` VARCHAR(40) `NULL`, `fonction_actuelle` VARCHAR(180) `NULL`, `timestamps` | 22 enseignants (`ENS-001..ENS-022`). `prenoms` nullable (18/22 sans prénom sur EDT). Aucun login (`Q19`). |
| **`affectations`** (`Affectation`) | `id` BIGINT `PK`, `annee_academique_id` BIGINT `FK`→`annees_academiques`, `classe_id` BIGINT `FK`→`classes`, `filiere_id` BIGINT `FK`→`filieres`, `ecue_id` BIGINT `FK`→`ecues`, `enseignant_id` BIGINT `FK NULL`→`enseignants`, `salle_id` BIGINT `FK NULL`→`salles`, `semestre` ENUM(`S1`,`S2`,`S3`,`S4`,`S5`,`S6`), `creneau_edt` VARCHAR(120) `NULL`, `contexte_notes` TEXT `NULL`, `timestamps` | `UQ(annee_academique_id, classe_id, ecue_id, semestre)`. Supporte `STIM511` (`enseignant_id = NULL`, ligne 91 CSV). |

### 7.2. Package Campagnes & Jetons Jetables (`3 tables + 2 pivots`)

| Table SQL (`Model`) | Colonnes clés, types SQL & contraintes (`PK`, `FK`, `UQ`, `NULL`) | Index & contraintes d'intégrité |
| :--- | :--- | :--- |
| **`campagnes`** (`Campagne`) | `id` BIGINT `PK`, `annee_academique_id` BIGINT `FK`→`annees_academiques`, `departement_id` BIGINT `FK`→`departements`, `titre` VARCHAR(180), `semestre` ENUM(`S1`,`S2`,`S3`,`S4`,`S5`,`S6`), `cible_enseignants` ENUM(`tous`,`permanents_uniquement`) DEFAULT `permanents_uniquement`, `inclure_volet_semestriel` BOOLEAN DEFAULT `true`, `statut` ENUM(`brouillon`,`ouverte`,`cloturee`) DEFAULT `brouillon`, `date_ouverture` DATETIME `NULL`, `date_cloture` DATETIME `NULL`, `seuil_k_anonymat` TINYINT UNSIGNED DEFAULT `5`, `seuil_alerte_participation` TINYINT UNSIGNED DEFAULT `35`, `plafond_echantillon_cames` TINYINT UNSIGNED DEFAULT `50`, `timestamps` | Défaut conforme `Q27` (permanents) et `Q4` (campagnes à la demande). |
| **`campagne_classes`** *(Pivot `N:M`)* | `campagne_id` BIGINT `FK`→`campagnes` (`ON DELETE CASCADE`), `classe_id` BIGINT `FK`→`classes` (`ON DELETE CASCADE`), `effectif_attendu` INT UNSIGNED | `PK(campagne_id, classe_id)`. Saisi manuellement à chaque campagne : fixe le dénominateur $E$ et le nombre de jetons générés pour la classe. |
| **`campagne_affectations`** *(Pivot `N:M`)* | `campagne_id` BIGINT `FK`→`campagnes` (`ON DELETE CASCADE`), `affectation_id` BIGINT `FK`→`affectations` (`ON DELETE CASCADE`) | Clé primaire composite `PK(campagne_id, affectation_id)`. |
| **`jetons_evaluation`** (`JetonEvaluation`) | `id` BIGINT `PK`, `token_hash` CHAR(64) `UQ`, `campagne_id` BIGINT `FK`→`campagnes` (`ON DELETE CASCADE`), `classe_id` BIGINT `FK`→`classes`, `is_epuise` BOOLEAN DEFAULT `false`, `epuise_date` DATE `NULL`, `created_date` DATE | Seul le SHA-256 du code à 8 caractères est stocké. **Zéro nom, zéro matricule, zéro FK** vers l'urne anonyme. |
| **`emargements_jeton`** (`EmargementJeton`) | `id` BIGINT `PK`, `jeton_id` BIGINT `FK`→`jetons_evaluation` (`ON DELETE CASCADE`), `campagne_id` BIGINT `FK`→`campagnes`, `type_volet` ENUM(`ecue`,`semestriel`), `affectation_id` BIGINT `FK NULL`→`affectations`, `emarge_date` DATE | `UQ(jeton_id, type_volet, affectation_id)`. **Aucune FK** vers `soumissions_anonymes`. Date tronquée (`DATE`) sans heure. *(Protéger `affectation_id IS NULL` en Volet B via index fonctionnel `COALESCE(affectation_id, 0)`.)* |

### 7.3. Package Urne Anonyme ARTCI (`3 tables` — Zéro FK identité)

| Table SQL (`Model`) | Colonnes clés, types SQL & contraintes (`PK`, `FK`, `UQ`, `NULL`) | Index & règles de confidentialité |
| :--- | :--- | :--- |
| **`questions`** (`Question`) | `id` BIGINT `PK`, `code` VARCHAR(24) `UQ`, `volet` ENUM(`ecue_cames`,`ecue_iter`,`ecue_tp`,`org`,`infra`), `libelle` TEXT, `type_reponse` ENUM(`likert_4_na`,`texte_ouvert`), `inclure_fiche_synthese_cames` BOOLEAN DEFAULT `false`, `requiert_tp` BOOLEAN DEFAULT `false`, `ordre_affichage` SMALLINT UNSIGNED, `is_active` BOOLEAN DEFAULT `true`, `timestamps` | 50 critères initiaux. `CAMES-04` a `inclure_fiche_synthese_cames = false` (25 lignes PDF CAMES / 26 CIAQ). |
| **`soumissions_anonymes`** (`SoumissionAnonyme`) | `id` BIGINT `PK`, `uuid` CHAR(36) `UQ`, `campagne_id` BIGINT `FK`→`campagnes`, `type_volet` ENUM(`ecue`,`semestriel`), `affectation_id` BIGINT `FK NULL`→`affectations`, `classe_id` BIGINT `FK`→`classes`, `filiere_id` BIGINT `FK`→`filieres`, `submitted_date` DATE, `suspect_uniforme` BOOLEAN DEFAULT `false` | **Zéro `jeton_id`, zéro IP, zéro `created_at` horodaté à la seconde.** Index `(campagne_id, affectation_id, type_volet)`. |
| **`reponses_details`** (`ReponseDetail`) | `id` BIGINT `PK`, `soumission_id` BIGINT `FK`→`soumissions_anonymes` (`ON DELETE CASCADE`), `question_id` BIGINT `FK`→`questions`, `valeur_numerique` TINYINT UNSIGNED `NULL`, `valeur_texte` TEXT `NULL`, `masquer_impression` BOOLEAN DEFAULT `false` | `UQ(soumission_id, question_id)`. `CHECK (valeur_numerique BETWEEN 1 AND 4 OR valeur_numerique IS NULL)`. |

### 7.4. Package Gouvernance RBAC, Fiches de Séquence, Conformité CAMES, PDCA & Audit (`6 tables`)

| Table SQL (`Model`) | Colonnes clés, types SQL & contraintes (`PK`, `FK`, `UQ`, `NULL`) | Index & règles réglementaires |
| :--- | :--- | :--- |
| **`users`** (`User`) | `id` BIGINT `PK`, `username` VARCHAR(60) `UQ`, `email` VARCHAR(150) `UQ NULL`, `password` VARCHAR(255), `nom_complet` VARCHAR(150), `role` ENUM(`admin_scolarite`,`direction_iter`,`evaluateur_responsable`,`ciaq`), `filiere_id` BIGINT `FK NULL`→`filieres`, `enseignant_lie_id` BIGINT `FK NULL`→`enseignants`, `is_actif` BOOLEAN DEFAULT `true`, `remember_token` VARCHAR(100) `NULL`, `timestamps` | 4 rôles back-office uniquement. `enseignant_lie_id` bloque l'auto-évaluation. |
| **`designations_evaluateurs`** (`DesignationEvaluateur`) | `id` BIGINT `PK`, `user_id` BIGINT `FK`→`users`, `departement_id` BIGINT `FK`→`departements`, `annee_academique_id` BIGINT `FK`→`annees_academiques`, `reference_lettre` VARCHAR(80), `date_signature_lettre` DATE, `autorite_signataire` VARCHAR(150), `fichier_lettre_path` VARCHAR(255) `NULL`, `timestamps` | Note CAMES `139.2025` : preuve d'antériorité obligatoire (`date_signature_lettre < date_fiche_synthese`). |
| **`fiches_sequences`** (`FicheSequence`) *(Cadrage M. CAMARA)* | `id` BIGINT `PK`, `affectation_id` BIGINT `FK UQ`→`affectations`, `statut_depot` ENUM(`non_deposee`,`deposee_retard`,`deposee_a_temps`) DEFAULT `non_deposee`, `date_depot` DATE `NULL`, `qualite_remplissage` ENUM(`incomplet`,`partiel`,`complet`) `NULL`, `vh_prevu_total` SMALLINT UNSIGNED DEFAULT `0`, `vh_realise_total` SMALLINT UNSIGNED DEFAULT `0`, `couverture_notions` ENUM(`non`,`partielle`,`complete`) `NULL`, `scan_fiche_path` VARCHAR(255) `NULL`, `observations_direction` TEXT `NULL`, `controle_par_user_id` BIGINT `FK NULL`→`users`, `date_controle` DATE `NULL`, `timestamps` | Contrôle administratif **Direction ITER / RF** des fiches déposées en fin d'enseignement (sans login enseignant `Q19`). Relation `1`–`0..1` avec `affectations`. |
| **`syntheses_cames`** (`SyntheseCames`) | `id` BIGINT `PK`, `campagne_id` BIGINT `FK`→`campagnes`, `affectation_id` BIGINT `FK`→`affectations`, `designation_evaluateur_id` BIGINT `FK`→`designations_evaluateurs`, `evaluateur_pedagogique_nom` VARCHAR(150), `effectif_echantillon_retenu` SMALLINT UNSIGNED, `graine_echantillonnage` VARCHAR(64) `NULL`, `encadre_forts` TEXT, `encadre_ameliorer` TEXT, `encadre_remarques` TEXT, `code_ethique_cames_accepte` BOOLEAN DEFAULT `false`, `date_fiche_synthese` DATE, `statut` ENUM(`brouillon`,`validee`,`remise_entretien`) DEFAULT `brouillon`, `pdf_path` VARCHAR(255) `NULL`, `pdf_sha256` CHAR(64) `NULL`, `date_remise_entretien` DATE `NULL`, `timestamps` | `UQ(campagne_id, affectation_id)`. `CHECK (effectif_echantillon_retenu <= 50)`. Archivage PDF 5 ans (`Q18`, Loi `2013-546`). |
| **`plans_actions_pdca`** (`PlanActionPdca`) | `id` BIGINT `PK`, `campagne_id` BIGINT `FK`→`campagnes`, `filiere_id` BIGINT `FK NULL`→`filieres`, `affectation_id` BIGINT `FK NULL`→`affectations`, `salle_id` BIGINT `FK NULL`→`salles`, `axe_concerne` ENUM(`pedagogie`,`tp`,`organisation`,`infrastructure`,`supports`), `constat` TEXT, `action_decidee` TEXT, `responsable_user_id` BIGINT `FK NULL`→`users`, `echeance` DATE `NULL`, `statut` ENUM(`planifie`,`en_cours`,`realise`) DEFAULT `planifie`, `timestamps` | Preuve DGQE `C.1.4.6.5`. `salle_id` relie directement une action matérielle aux 19 salles réelles du campus Marcory. |
| **`audit_logs`** (`AuditLog`) | `id` BIGINT `PK`, `user_id` BIGINT `FK NULL`→`users`, `action` VARCHAR(80), `cible_type` VARCHAR(80) `NULL`, `cible_id` BIGINT `NULL`, `details_json` JSON `NULL`, `ip_admin` VARCHAR(45) `NULL`, `created_at` TIMESTAMP | Art. 41 Loi `2013-450`. Index `(action, created_at)`. **Jamais alimentée par les routes `/evaluer/*`.** |

---

### 7.5. Ordre recommandé des migrations Laravel (`database/migrations/`)

1. **Lot 1 — Fondations & Gouvernance de base :** `departements`, `annees_academiques`, `users` *(sans FK `filiere_id`/`enseignant_lie_id`, ajoutées après)*, `filieres`, `classes`, `salles`.
2. **Lot 2 — Maquettes & Acteurs pédagogiques :** `ues`, `ecues`, `enseignants`, `affectations` + ajout des FK `users.filiere_id` et `users.enseignant_lie_id`.
3. **Lot 3 — Campagnes & Jetons Jetables :** `campagnes`, `campagne_classes`, `campagne_affectations`, `jetons_evaluation`, `emargements_jeton`.
4. **Lot 4 — Urne Anonyme ARTCI :** `questions`, `soumissions_anonymes`, `reponses_details`.
5. **Lot 5 — Fiches de Séquence, Conformité CAMES, PDCA & Audit :** `designations_evaluateurs`, `fiches_sequences`, `syntheses_cames`, `plans_actions_pdca`, `audit_logs`.

> **Validation des index uniques avec `NULL` (SQLite / MySQL 8) :** Sur `emargements_jeton`, l'unicité du **Volet B** (`affectation_id IS NULL`) doit être protégée côté SGBD par un index unique sur expression (ex. `COALESCE(affectation_id, 0)`) en complément de la vérification transactionnelle dans `AnonymizationVoteService`, car SQL considère deux valeurs `NULL` comme distinctes dans un index `UNIQUE` standard.
