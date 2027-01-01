# Dossier de Conception UML 2.5 — Architecture Laravel 13
## Système Web d'Évaluation des Enseignements — UTT-LOKO / Département ITER

> **Alignement documentaire :** Ce dossier de modélisation orientée objet reflète l'état réel de l'application **Laravel 13 (PHP 8.3 / 8.4)** du Département ITER (UTT-LOKO), conforme à [SPECIFICATIONS_MAITRE_UTT_LOKO_ITER_CAMES_LARAVEL.md](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/documentation_projet/SPECIFICATIONS_MAITRE_UTT_LOKO_ITER_CAMES_LARAVEL.md), au **cadrage de M. CAMARA** (*évaluation exclusive de l'enseignement via double regard : retours anonymes étudiants + fiches de séquence séance par séance*), ainsi qu'aux données réelles 2026–2027 de [REFERENTIEL_UE_ECUE_ENSEIGNANTS_SALLES_ITER.md](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/documentation_projet/REFERENTIEL_UE_ECUE_ENSEIGNANTS_SALLES_ITER.md) et [donnees_seeders_laravel/](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/documentation_projet/donnees_seeders_laravel/). Il applique une collecte **100 % jetons jetables de campagne (zéro matricule, zéro table `etudiants`)** et un pilotage resserré à **2 comptes back-office**.

---

## Sommaire

1. [Introduction, périmètre & conventions UML 2.5](#1-introduction-périmètre--conventions-uml-25)
2. [Vue fonctionnelle — Diagramme de cas d'utilisation global (`01_use_case_global`)](#2-vue-fonctionnelle--diagramme-de-cas-dutilisation-global-01_use_case_global)
3. [Vue statique métier — Diagramme de classes Eloquent (`02_classes_metier_eloquent`)](#3-vue-statique-métier--diagramme-de-classes-eloquent-02_classes_metier_eloquent)
4. [Vue statique applicative — Architecture MVC + Services Laravel 13 (`03_architecture_mvc_laravel`)](#4-vue-statique-applicative--architecture-mvc--services-laravel-13-03_architecture_mvc_laravel)
5. [Vue dynamique — Diagrammes de séquence critiques (`04` à `06`)](#5-vue-dynamique--diagrammes-de-séquence-critiques-04-à-06)
6. [Vue comportementale — États-transitions & Activité (`07_etats_et_activite`)](#6-vue-comportementale--états-transitions--activité-07_etats_et_activite)
7. [Passage UML vers le modèle relationnel — MLD SQL des 24 tables métier (`25` avec `migrations`)](#7-passage-uml-vers-le-modèle-relationnel--mld-sql-des-24-tables-métier-25-avec-migrations)

---

## 1. Introduction, périmètre & conventions UML 2.5

### 1.1. Architecture UML 2.5 alignée sur Laravel 13 (PHP 8.3 / 8.4)

Le système repose sur une architecture **orientée objet MVC + Services** sous **Laravel 13** (compatible **PHP 8.3 et PHP 8.4** en CI GitHub Actions), **MariaDB 10.11** (tests automatisés sous **SQLite `:memory:`**) et **Eloquent ORM** :

| Artefact UML 2.5 | Correspondance directe dans Laravel 13 |
| :--- | :--- |
| **Cas d'utilisation & acteurs** | 2 rôles back-office RBAC (`direction_iter`, `evaluateur_responsable`) + urne anonyme `/evaluer` par coupon/QR |
| **Diagramme de classes métier** | **22 modèles Eloquent** (`app/Models/*.php`) + **2 tables pivots** (`campagne_affectations`, `campagne_classes`) |
| **Diagramme d'architecture applicative** | Middlewares (`EnsureRoleMiddleware`, `StripStudentIpMiddleware`, `SecurityHeaders`), **13 contrôleurs**, **10 services** |
| **Diagrammes de séquence** | Transactions `DB::transaction()` + `lockForUpdate()`, HMAC-SHA256 poivré, PK CSPRNG 53 bits, garde-fous CAMES, imports L1/L2/L3 |
| **Diagrammes d'états-transitions & d'activité** | Cycle `Campagne` (date de fin auto, secours plafonné, quota `<= E`), cycle `SyntheseCames`, activité `/evaluer` |

### 1.2. Conventions strictes appliquées dans tout le dossier

- **Notation UML 2.5 pure** : multiplicités sous la forme `1`, `0..1`, `1..*`, `0..*` uniquement.
- **Dépendances fonctionnelles normatives** : `Base ..> Inclus : <<include>>` et `Extension ..> Base : <<extend>>`.
- **Boîtes de classes à 3 compartiments** : nom (+ stéréotype éventuel), attributs typés, opérations principales.
- **Fragments combinés en séquence** : `alt` / `else`, `critical` (atomicité transactionnelle), `loop`.
- **Sources autonomes** : chaque diagramme est livré en **SVG vectoriel haute définition** (`documentation_projet/conception_uml/svg/*.svg`) et en **source PlantUML versionnable** (`documentation_projet/conception_uml/puml/*.puml`).

### 1.3. Règles métier structurantes intégrées au modèle

1. **Règle académique L1 / L2 / L3 (validée sur les EDT 2026–2027)** :
   - **Licence 1 (`L1` — `S1`, `S2`)** : 100 % Tronc commun L1 (`TC_L1`) pour les 3 groupes (`L1-G1..G3`) et toutes les UE.
   - **Licence 2 (`L2` — `S3`, `S4`)** : classes de spécialité (`L2-INFO`, `L2-IMT`, `L2-EEA`) suivant **à la fois** des cours de **Tronc commun Licence 2 (`TC`)** et des cours de **leur filière (`I`, `IMT`, `EEA`)**.
   - **Licence 3 (`L3` — `S5`, `S6`)** : **aucun cours de Tronc commun (`TC` et `TC_L1` strictement interdits)**. Les UE partagées entre plusieurs classes L3 (`STIT51`, `STIT52`, `STLA57`, `STCU58`) portent la liste de leurs spécialités dans `ues.filieres_cibles` (`JSON`) avec `filiere_id` pointant vers la première spécialité.
2. **Gouvernance RBAC resserrée à 2 comptes back-office (zéro compte enseignant `Q19`)** :
   - **`direction.iter` (`direction_iter`)** — M. GNENESSIO ROBERT, Directeur ITER : pilotage complet + prérogatives exclusives (désignations Note `139.2025`, scellement PDF CAMES `SHA-256` & remise en entretien, consultation & export CSV `CWE-1236` de `audit_logs`).
   - **`rf.iter` (`evaluateur_responsable`)** — Responsable de Filière ITER : périmètre transversal `L1..L3` (`TC_L1`, `TC` L2, `I`, `IMT`, `EEA`).
3. **Vraie Fiche de Séquence UTT-LOKO séance par séance (`SeanceSequence`)** :
   - En complément de la synthèse `FicheSequence` (`1`–`0..1` par `Affectation`), la table **`seances_sequences`** (`1`–`0..*` par `Affectation`) trace chaque séance (date, plage horaire, durée `15..720 min`, intervenant, signature, contenu, événement perturbateur éventuel et scan privé), recalcule automatiquement `vh_realise_total` et génère le PDF officiel (`FicheSequencePdfService`).
4. **Anonymat renforcé ARTCI (Loi n° 2013-450) & anti-bourrage d'urne** :
   - **Zéro table `etudiants`**, zéro matricule, zéro IP ni `audit_logs` sur `/evaluer/*`.
   - Coupons **HMAC-SHA256 poivrés via HKDF** (`UTT_TOKEN_HMAC_PEPPER`, brouillés aléatoirement à la clôture).
   - **Marge contrôlée de coupons de remplacement** (`min(15, max(3, ceil(0.20 × E)))`) avec **double garde atomique limitant l'urne à `E = effectif_attendu` répondants/bulletins maximum** (`T_part <= 100 %`).
   - **Clés primaires 53 bits CSPRNG sans `AUTO_INCREMENT`** sur `emargements_jeton`, `soumissions_anonymes` et `reponses_details` + mélange **Fisher-Yates** des lignes de réponses.

> **Bilan exact du modèle SQL :** **22 modèles Eloquent** (`9` Académique + `3` Campagnes/Jetons + `3` Urne Anonyme + `7` Gouvernance/Fiches & Séances/CAMES/PDCA/Audit) + **2 tables pivots** (`campagne_affectations`, `campagne_classes`) = **24 tables métier SQL** (**`25` tables physiques** en comptant `migrations`).

---

## 2. Vue fonctionnelle — Diagramme de cas d'utilisation global (`01_use_case_global`)

- **SVG vectoriel :** [01_use_case_global.svg](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/documentation_projet/conception_uml/svg/01_use_case_global.svg)
- **Source PlantUML :** [01_use_case_global.puml](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/documentation_projet/conception_uml/puml/01_use_case_global.puml)

![Diagramme de cas d'utilisation global UML 2.5 — UTT-LOKO ITER (Laravel 13)](conception_uml/svg/01_use_case_global.svg)

```mermaid
flowchart LR
    Dir["Directeur ITER\n(direction.iter)"]
    RF["Resp. de Filière ITER\n(rf.iter · L1 à L3)"]
    Etudiant["Étudiant Répondant\n(Coupon 8 car. / QR)"]

    subgraph SYS["Système Web d'Évaluation des Enseignements — UTT-LOKO / ITER (Laravel 13)"]
        subgraph P1["Prérogatives exclusives Directeur ITER"]
            UC3(["UC3: Lettres désignation 139.2025"])
            UC5(["UC5: Sceller PDF CAMES (Q18)"])
            UC5a(["UC5a: 5 garde-fous & SHA-256"])
            UC13(["UC13: Audit Art. 41 & CSV safe"])
        end
        subgraph P2["Pilotage opérationnel partagé"]
            UC1(["UC1: Campagnes, date fin & effectifs"])
            UC2(["UC2: Fiches & séances PDF/scans"])
            UC4(["UC4: Résultats croisés"])
            UC4a(["UC4a: k>=5 & plafond N<=50"])
            UC6(["UC6: Participation < 35 %"])
            UC7(["UC7: Brouillons CAMES & vérif. SHA-256"])
            UC8(["UC8: Plans d'action PDCA"])
            UC9(["UC9: Rapport PDF & Excel"])
            UC10(["UC10: Référentiel L1/L2/L3"])
            UC11(["UC11: Imports 4 CSV/XLSX Q8"])
            UC12(["UC12: Coupons PDF/QR INIT+SEC"])
        end
        subgraph P3["Urne anonyme /evaluer (ARTCI)"]
            UC14(["UC14: Évaluer enseignement (Volet A)"])
            UC14a(["UC14a: Quota<=E, CSPRNG & brûlage"])
            UC14b(["UC14b: Bloc TP [has_tp=true]"])
            UC15(["UC15: Évaluer Org. & Infra. (Volet B)"])
        end
    end

    Dir --- UC3 & UC5 & UC13 & UC1 & UC2 & UC4 & UC6 & UC7 & UC8 & UC9 & UC10 & UC11 & UC12
    RF --- UC1 & UC2 & UC4 & UC6 & UC7 & UC8 & UC9 & UC10 & UC11 & UC12
    UC5 -.->|"<<include>>"| UC5a
    UC4 -.->|"<<include>>"| UC4a
    Etudiant --- UC14 & UC15
    UC14 -.->|"<<include>>"| UC14a
    UC15 -.->|"<<include>>"| UC14a
    UC14b -.->|"<<extend>>"| UC14
```

### 2.1. Recensement des 3 acteurs du système

| Acteur | Compte / Rôle technique | Périmètre et restrictions |
| :--- | :--- | :--- |
| **Directeur ITER** | `direction.iter` (`direction_iter`) | **M. GNENESSIO ROBERT**. Accès opérationnel intégral **plus** prérogatives exclusives : enregistrement des lettres de désignation (Note `139.2025`), scellement PDF des Fiches Synthèse CAMES (`SHA-256`) & remise en entretien humain (`Q18`), consultation et export CSV protégé `CWE-1236` de `audit_logs`. |
| **Responsable de Filière ITER** | `rf.iter` (`evaluateur_responsable`) | Périmètre transversal couvrant **`TC_L1`, `TC` (L2), `I`, `IMT`, `EEA` (`L1` à `L3`)**. Gestion du référentiel et des imports CSV/XLSX, campagnes & coupons PDF/QR, fiches de séquence séance par séance, résultats croisés, exports PDF/Excel, plans PDCA, brouillons CAMES (sous garde anti-auto-évaluation) et vérificateur `SHA-256`. |
| **Étudiant Répondant** *(sans compte)* | Aucun compte — coupon jetable / QR sur `/evaluer` | Saisie d'un code à 8 caractères ou scan QR (`#code=` purgé de l'URL) pour remplir le Volet A et le Volet B. Aucun profil, aucun matricule, aucune trace IP ni accès aux résultats. |

> **Exclusion métier stricte (`Q18`, `Q19 : JAMAIS`, `Q20 : NON`) :** L'**Enseignant** n'est **pas** un acteur connecté du système. Aucune route `/teacher/*` ou `/enseignant/*` ni aucun compte enseignant n'existe.

### 2.2. Fiches descriptives détaillées des cas d'utilisation (`UC1` à `UC15`)

| Code | Cas d'utilisation | Acteur(s) | Préconditions | Flux principal résumé | Postconditions & règles clés |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **UC1** | Gérer campagnes, date fin & effectifs attendus (`Q4` / `Q27`) | Directeur ITER, Resp. Filière | Rôle back-office authentifié. | Création en `brouillon`, choix des affectations (badges `TC L2`), saisie obligatoire de `effectif_attendu >= 1` par classe (`campagne_classes`), `date_cloture` optionnelle, ouverture et clôture manuelle ou automatique (`23:59:59`). | Cycle strict `brouillon` → `ouverte` → `cloturee`. La clôture expire les coupons et brouille les `token_hash` HMAC. |
| **UC2** | Contrôler les fiches de séquence séance par séance | Directeur ITER, Resp. Filière | Affectation existante. | Saisie chronologique des séances (`SeanceSequence`), dépôt/téléchargement privé des scans PDF/image (`AttachmentController`), recalcul automatique de `vh_realise_total` sur `FicheSequence` et export PDF officiel (`FicheSequencePdfService`). | `1`–`0..1` `FicheSequence` + `1`–`0..*` `SeanceSequence`. Zéro login enseignant (`Q19`). |
| **UC3** | Enregistrer la lettre de désignation | Directeur ITER *(exclusif)* | Compte évaluateur existant. | Saisie de `reference_lettre`, `date_signature_lettre`, `autorite_signataire` et dépôt privé du scan signé (Note CAMES `139.2025`). | Preuve d'antériorité obligatoire (`date_signature_lettre < date_fiche_synthese`). |
| **UC4** | Consulter résultats croisés (cours & fiches de séquence) | Directeur ITER, Resp. Filière | Campagne existante ; filtre `filiere_id` cohérent (`TC` = L2 uniquement). | Lecture croisée des scores Volet A/B, verbatims, agrégation par grande rubrique pédagogique et état des fiches de séquence. | `<<include>>` UC4a. Masquage à l'impression possible (`masquer_impression`) sans suppression. |
| **UC4a** | Appliquer *k*-anonymat (`N >= 5`) & plafond `N <= 50` | Système (inclus par UC4) | Requête d'agrégation statistique. | Masquage complet si `N < seuil_k_anonymat`, exclusion des `NULL` (« Sans objet »), protection anti-différenciation Volet B (`TC` L2 inclus) et tirage reproductible à graine si `N > 50`. | Empêche la ré-identification des petits groupes de L3. |
| **UC5** | Sceller PDF Fiche Synthèse CAMES & remise entretien | Directeur ITER *(exclusif)* | Brouillon complet ; campagne éligible. | Vérification des 5 garde-fous, calcul sur **25 lignes exactes** (hors `CAMES-04`), rendu DomPDF UTF-8, stockage privé, empreinte `SHA-256` et marquage `remise_entretien`. | `<<include>>` UC5a. Téléchargement privé sécurisé (`nosniff`). |
| **UC5a** | Vérifier 5 garde-fous CAMES & empreinte `SHA-256` | Système (inclus par UC5) | Appel interne `CamesComplianceValidator`. | (1) Permanent renseigné, (2) `N >= 5`, (3) `date_signature_lettre < date_fiche_synthese`, (4) 3 personnes distinctes (anti-auto-évaluation), (5) 3 encadrés + Code d'Éthique. | Blocage HTTP `422` si un contrôle échoue. |
| **UC6** | Suivre la participation en temps réel | Directeur ITER, Resp. Filière | Campagne `ouverte`. | Décompte des bulletins par classe divisé par `campagne_classes.effectif_attendu` (`T_part <= 100 %`). Alerte si `T_part < 35 %`. | Aucun score visible tant que `N < 5`. |
| **UC7** | Rédiger brouillons CAMES & vérifier intégrité `SHA-256` | Directeur ITER, Resp. Filière | `DesignationEvaluateur` valide ; `N >= 5`. | Rédaction des 3 encadrés qualitatifs et engagement éthique (`brouillon`), puis vérification `hash_equals` d'un PDF scellé face au fichier stocké. | Blocage d'auto-évaluation via `User.enseignant_lie_id`. |
| **UC8** | Piloter les plans d'action PDCA | Directeur ITER, Resp. Filière | Campagne évaluée ou clôturée. | Création, filtrage (retard automatique, axe, filière, statut), mise à jour et suppression auditée des actions reliées à une salle/affectation. | Preuve DGQE `C.1.4.6.5`. |
| **UC9** | Exporter Rapport consolidé PDF & Excel | Directeur ITER, Resp. Filière | Droits back-office. | Agrégation Volet A/B filtrable (y compris **`TC` = L2 uniquement** via `forFiliereFilter`), génération PDF DomPDF (`CiaqReportPdfService`) et export `.xlsx` (`StatisticalExcelExportService`). | Export strictement anonymisé (`N >= 5`). |
| **UC10** | Gérer le référentiel pédagogique ITER | Directeur ITER, Resp. Filière | Rôle back-office. | Création manuelle (modales) et filtrage des classes, salles, enseignants, UE (`filieres_cibles` multi-filières en L3), ECUE (`has_tp` auto) et affectations avec gardes L1/L2/L3. | `L1`: `TC_L1` · `L2`: `TC` ou spécialité · `L3`: spécialités uniquement. |
| **UC11** | Importer les 4 CSV / Excel Scolarité (`Q8`) | Directeur ITER, Resp. Filière | `.csv`/`.xlsx` UTF-8 <= 10 Mo. | Contrôle anti-zip-bomb (20 Mo), validation des règles `L1`/`L2`/`L3` (`TC` rejeté en L3), tolérance `null-safe` (`prenoms`, `enseignant_id`, `salle_id`), transaction atomique. | Rapport détaillé + trace `audit_logs`. Zéro import étudiants. |
| **UC12** | Générer coupons PDF/QR (initiaux & secours) | Directeur ITER, Resp. Filière | Campagne `ouverte`, `effectif_attendu > 0`. | Génération de lots `INIT-...` (`<= E`) et `SEC-...` (marge de remplacement `min(15, max(3, ceil(0.20 × E)))`), stockage exclusif en **HMAC-SHA256 poivré**, rendu DomPDF hors verrou. | Aucun code clair conservé en base (`Cache-Control: no-store`). |
| **UC13** | Consulter `audit_logs` & exporter CSV protégé | Directeur ITER *(exclusif)* | Rôle `direction_iter`. | Filtrage combinable (action, utilisateur, dates) et export CSV UTF-8 BOM avec neutralisation anti-formules tableur (`CWE-1236`). | Zéro trace des routes `/evaluer/*`. |
| **UC14** | Évaluer un enseignement reçu (Volet A) | Étudiant Répondant | Campagne `ouverte`, coupon actif, quota classe `< E`. | Accès `/evaluer` par code ou `#code=` (effacé de l'URL), tableau de bord des ECUE (badges `Tronc commun L2` / `Filière` en L2 uniquement), saisie échelle 4 niveaux + `Sans objet`, brouillon `localStorage`, soumission atomique. | `<<include>>` UC14a ; `<<extend>>` UC14b si `has_tp == true`. |
| **UC14a** | Contrôler quota `<= E`, émarger CSPRNG & brûler | Système (inclus par UC14, UC15) | `DB::transaction()` + `lockForUpdate()`. | Double garde bloquant tout nouveau coupon au-delà de `effectif_attendu` ; insertion `EmargementJeton` (PK CSPRNG, `DATE`), brûlage si complet, insertion `SoumissionAnonyme` (PK CSPRNG, `UUID v4`, zéro FK) et `ReponseDetail` mélangés **Fisher-Yates**. | Zéro IP, zéro `User-Agent`, zéro `audit_logs`. |
| **UC14b** | Compléter le bloc TP | Étudiant Répondant | `ecue.has_tp == true`. | Affichage conditionnel des 3 critères `ITER-TP-01..03`. | Rattaché au même bulletin anonyme. |
| **UC15** | Évaluer Org. & Infra. (Volet B) | Étudiant Répondant | `inclure_volet_semestriel = true`, Volet B non voté. | Évaluation unique par coupon des 14 items fermés et 2 champs ouverts sur le campus Marcory. | `<<include>>` UC14a (`type_volet = semestriel`, `affectation_id = NULL`). |

---

## 3. Vue statique métier — Diagramme de classes Eloquent (`02_classes_metier_eloquent`)

- **SVG vectoriel :** [02_classes_metier_eloquent.svg](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/documentation_projet/conception_uml/svg/02_classes_metier_eloquent.svg)
- **Source PlantUML :** [02_classes_metier_eloquent.puml](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/documentation_projet/conception_uml/puml/02_classes_metier_eloquent.puml)

![Diagramme de classes métier UML 2.5 — 22 Modèles Eloquent + 2 Pivots (24 Tables Métier)](conception_uml/svg/02_classes_metier_eloquent.svg)

```mermaid
classDiagram
    class Departement { +id; +code; +intitule; +directeur_nom }
    class AnneeAcademique { +id; +libelle; +is_courante }
    class Filiere { +id; +code "TC_L1|TC|I|IMT|EEA"; +niveau_entree }
    class Classe { +id; +code; +niveau }
    class Salle { +id; +code; +intitule; +capacite }
    class Ue { +id; +filiere_id; +filieres_cibles json?; +code; +niveau; +semestre }
    class Ecue { +id; +code; +vh_cm; +vh_td; +vh_tp; +has_tp }
    class Enseignant { +id; +matricule_interne; +nom_affiche_edt; +statut; +grade_cames; +cts_cames }
    class Affectation { +id; +semestre; +enseignant_id?; +salle_id?; +creneau_edt? }

    class Campagne { +id; +titre; +statut; +date_cloture?; +seuil_k_anonymat }
    class JetonEvaluation { +id; +token_hash; +is_hmac_peppered; +lot_reference?; +is_epuise }
    class EmargementJeton { +id CSPRNG; +type_volet; +emarge_date }

    class Question { +id; +code; +volet; +rubrique_cames?; +inclure_fiche_synthese_cames; +requiert_tp }
    class SoumissionAnonyme { +id CSPRNG; +uuid; +type_volet; +submitted_date; +suspect_uniforme }
    class ReponseDetail { +id CSPRNG; +valeur_numerique?; +valeur_texte?; +masquer_impression }

    class User { +id; +username; +role "direction_iter|evaluateur_responsable"; +filiere_id?; +enseignant_lie_id? }
    class DesignationEvaluateur { +id; +reference_lettre; +date_signature_lettre }
    class FicheSequence { +id; +statut_depot; +qualite_remplissage; +vh_prevu_total; +vh_realise_total }
    class SeanceSequence { +id; +date_seance; +plage_horaire; +duree_minutes; +est_signee; +contenu }
    class SyntheseCames { +id; +effectif_echantillon_retenu; +date_fiche_synthese; +pdf_sha256? }
    class PlanActionPdca { +id; +axe_concerne; +constat; +action_decidee; +echeance?; +statut }
    class AuditLog { +id; +action; +cible_type?; +details_json; +ip_admin? }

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
    Affectation "1" *-- "0..*" SeanceSequence
    User "0..1" --> "0..*" FicheSequence
    User "0..1" --> "0..*" SeanceSequence
    User "1" --> "0..*" DesignationEvaluateur
    DesignationEvaluateur "1" --> "0..*" SyntheseCames
    Affectation "1" --> "0..*" SyntheseCames
    Campagne "1" --> "0..*" PlanActionPdca
    User "0..1" --> "0..*" AuditLog
```

### 3.1. Organisation en 4 packages UML

1. **Package `Académique ITER` (`9` modèles — zéro `Etudiant`)** : `Departement`, `AnneeAcademique`, `Filiere` (**5 codes : `TC_L1`, `TC` Licence 2, `I`, `IMT`, `EEA`**), `Classe`, `Salle`, `Ue` (**`filieres_cibles` JSON + `acceptsClasse()`**), `Ecue`, `Enseignant` (*sans login*), `Affectation` (*`scopeForFiliereFilter()`*).
2. **Package `Campagnes & Jetons Jetables` (`3` modèles + `2` pivots)** : `Campagne` (`date_cloture`, `plafondEmissionJetons()`), `JetonEvaluation` (`token_hash` HMAC-SHA256 poivré, `is_hmac_peppered`, `lot_reference`), `EmargementJeton` (PK 53 bits CSPRNG, `emarge_date`).
3. **Package `Urne Anonyme ARTCI` (`3` modèles)** : `Question`, `SoumissionAnonyme` (PK 53 bits CSPRNG, `uuid`, `submitted_date`), `ReponseDetail` (PK 53 bits CSPRNG, mélange Fisher-Yates). **Aucune clé étrangère** ne relie ce package aux jetons ou aux émargements.
4. **Package `Gouvernance RBAC, Fiches & Séances, CAMES, PDCA & Audit` (`7` modèles)** : `User` (**2 rôles**), `DesignationEvaluateur`, `FicheSequence` (`1`–`0..1`), **`SeanceSequence` (`1`–`0..*`, 22e modèle)**, `SyntheseCames`, `PlanActionPdca`, `AuditLog`.

---

## 4. Vue statique applicative — Architecture MVC + Services Laravel 13 (`03_architecture_mvc_laravel`)

- **SVG vectoriel :** [03_architecture_mvc_laravel.svg](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/documentation_projet/conception_uml/svg/03_architecture_mvc_laravel.svg)
- **Source PlantUML :** [03_architecture_mvc_laravel.puml](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/documentation_projet/conception_uml/puml/03_architecture_mvc_laravel.puml)

![Architecture MVC et 10 Services Laravel 13 — UTT-LOKO ITER](conception_uml/svg/03_architecture_mvc_laravel.svg)

```mermaid
flowchart TB
    subgraph L1["1. Présentation & Middlewares"]
        V1["Blade /evaluer + Alpine.js"]
        V2["Blade Back-Office + Chart.js"]
        MW1["EnsureRoleMiddleware (2 rôles)"]
        MW2["StripStudentIp + SecurityHeaders"]
    end
    subgraph L2["2. 13 Contrôleurs Laravel 13"]
        C1["TokenVoteController"]
        C2["Auth · Dashboard · Referentiel · ScolariteImport"]
        C3["Campagne · FicheSequence · Attachment"]
        C4["Resultats · Designation · SyntheseCames"]
        C5["PlanActionPdca · AuditLog"]
    end
    subgraph L3["3. 10 Services Métier (app/Services/)"]
        S1["AnonymizationVoteService"]
        S2["StatisticalAggregationService"]
        S3["CamesComplianceValidator"]
        S4["CamesPdfGeneratorService"]
        S5["TokenCouponPdfService"]
        S6["FicheSequencePdfService"]
        S7["CiaqReportPdfService"]
        S8["StatisticalExcelExportService"]
        S9["ScolariteImportService"]
        S10["AuditLoggerService"]
    end
    subgraph L4["4. Persistance & Librairies locales"]
        DB[("22 Modèles + 2 pivots\n(24 tables métier · 25 SQL)")]
        PDF["barryvdh/laravel-dompdf"]
        XLS["openspout/openspout"]
        ST["Storage local privé + HMAC/SHA-256"]
    end

    V1 --> MW2 --> C1 --> S1 --> DB
    V2 --> MW1 --> C2 & C3 & C4 & C5
    C2 --> S9 & S10
    C3 --> S5 & S6
    C4 --> S2 & S3 & S4 & S7 & S8
    C5 --> S10
    S4 & S5 & S6 & S7 --> PDF
    S8 & S9 --> XLS
    S4 --> ST
```

### 4.1. Responsabilités des 10 Services métier (`app/Services/`)

| Service | Responsabilité unique | Dépendances clés |
| :--- | :--- | :--- |
| **`AnonymizationVoteService`** | Vérifie le code HMAC-SHA256 poivré, applique la **double garde atomique de quota `<= effectif_attendu`**, émarge avec PK CSPRNG, brûle le coupon si complet et insère le bulletin + réponses mélangées **Fisher-Yates**. | `JetonEvaluation`, `EmargementJeton`, `SoumissionAnonyme`, `ReponseDetail` |
| **`StatisticalAggregationService`** | Calcule fréquences `n1..n4`, % hors `NULL`, écart-type, participation (`T_part`, alerte `< 35 %`), *k*-anonymat (`N >= 5`), tirage reproductible (`N <= 50`), rubriques pédagogiques et Volet B (incluant le filtre **`TC` = L2**). | `SoumissionAnonyme`, `ReponseDetail`, `Question`, `Filiere` |
| **`CamesComplianceValidator`** | Vérifie les **5 garde-fous bloquants** de la Note CAMES `139.2025` (permanent, `N >= 5`, chronologie lettre/fiche, 3 personnes distinctes, 3 encadrés + éthique). | `SyntheseCames`, `DesignationEvaluateur`, `Affectation`, `Enseignant` |
| **`CamesPdfGeneratorService`** | Rend la Fiche Synthèse CAMES officielle (**25 lignes** hors `CAMES-04`), stocke sur disque privé `local`, calcule `pdf_sha256` et trace dans `audit_logs`. | `barryvdh/laravel-dompdf`, `Storage`, `AuditLoggerService` |
| **`TokenCouponPdfService`** | Génère les lots initiaux (`INIT-...`) et de remplacement (`SEC-...`, marge plafonnée), rend le PDF hors verrou `lockForUpdate()` avec compensation en cas d'erreur et QR SVG local. | `barryvdh/laravel-dompdf`, `JetonEvaluation` |
| **`FicheSequencePdfService`** | Produit la vraie **Fiche de Séquence UTT-LOKO** (pré-remplie ou renseignée séance par séance) en PDF officiel UTF-8. | `barryvdh/laravel-dompdf`, `SeanceSequence`, `FicheSequence` |
| **`CiaqReportPdfService`** | Génère le rapport consolidé PDF croisant Volet A/B (filtrable par `forFiliereFilter()`), fiches de séquence et plans PDCA. | `barryvdh/laravel-dompdf`, `StatisticalAggregationService`, `PlanActionPdca` |
| **`StatisticalExcelExportService`** | Exporte un classeur `.xlsx` anonymisé protégé par *k*-anonymat et filtrable par `forFiliereFilter()`. | `openspout/openspout`, `StatisticalAggregationService` |
| **`ScolariteImportService`** | Ingère les 4 gabarits `.csv`/`.xlsx` (`Q8`, anti-zip-bomb `20 Mo`), applique les règles **`L1 -> TC_L1`**, **`L2 -> TC ou I/IMT/EEA`**, **`L3 -> I/IMT/EEA sans TC`**, contrôle `Ue::acceptsClasse()` et force `affectations.filiere_id = classe.filiere_id`. | `openspout/openspout`, `Ue`, `Classe`, `Affectation`, `AuditLoggerService` |
| **`AuditLoggerService`** | Journalise exclusivement les actions d'administration back-office (Art. 41 Loi `2013-450`), jamais les routes `/evaluer/*`. | `AuditLog` |

---

## 5. Vue dynamique — Diagrammes de séquence critiques (`04` à `06`)

### 5.1. Séquence 04 — Vote anonyme, HMAC-SHA256 poivré, quota `<= E` & PK CSPRNG

- **SVG vectoriel :** [04_sequence_vote_anonyme.svg](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/documentation_projet/conception_uml/svg/04_sequence_vote_anonyme.svg)
- **Source PlantUML :** [04_sequence_vote_anonyme.puml](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/documentation_projet/conception_uml/puml/04_sequence_vote_anonyme.puml)

![Diagramme de séquence — Vote anonyme HMAC-SHA256, quota urne et PK CSPRNG](conception_uml/svg/04_sequence_vote_anonyme.svg)

```mermaid
sequenceDiagram
    autonumber
    actor Etu as Étudiant Répondant (Coupon / QR)
    participant Ctrl as TokenVoteController (stripIp)
    participant Svc as AnonymizationVoteService
    participant Jeton as Campagne & JetonEvaluation
    participant Emarg as EmargementJeton (CSPRNG)
    participant Urne as Urne Anonyme (CSPRNG · Zéro FK)

    Etu->>Ctrl: POST /evaluer/verifier (code 8 car., sans IP stockée)
    Ctrl->>Jeton: findByRawCode() -> HMAC-SHA256(code, pepper HKDF)
    alt Coupon invalide / épuisé / clôturé OU quota classe E atteint
        Jeton-->>Ctrl: Rejet
        Ctrl-->>Etu: Message d'erreur clair (zéro audit_logs)
    else Place disponible (<= effectif_attendu)
        Etu->>Ctrl: POST /evaluer/{volet} (réponses 1..4|NULL, textes)
        critical DB::transaction() + lockForUpdate() — ARTCI
            Ctrl->>Svc: soumettreVote(code, volet, réponses, durée)
            Svc->>Jeton: Double garde quota classe <= E
            Svc->>Emarg: INSERT id=CSPRNG, emarge_date=DATE
            Svc->>Jeton: si complet -> is_epuise=true
            Svc->>Urne: INSERT SoumissionAnonyme (id=CSPRNG, UUID v4, DATE)
            Svc->>Urne: INSERT ReponseDetail (id=CSPRNG, Fisher-Yates)
            Svc-->>Ctrl: COMMIT
        end
        Ctrl-->>Etu: 200 OK — Purge localStorage (zéro audit_logs)
    end
```

### 5.2. Séquence 05 — Synthèse CAMES (Note `139.2025`) & vérificateur `SHA-256`

- **SVG vectoriel :** [05_sequence_fiche_synthese_cames.svg](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/documentation_projet/conception_uml/svg/05_sequence_fiche_synthese_cames.svg)
- **Source PlantUML :** [05_sequence_fiche_synthese_cames.puml](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/documentation_projet/conception_uml/puml/05_sequence_fiche_synthese_cames.puml)

![Diagramme de séquence — Synthèse CAMES Note 139.2025 et vérification SHA-256](conception_uml/svg/05_sequence_fiche_synthese_cames.svg)

```mermaid
sequenceDiagram
    autonumber
    actor Dir as Directeur ITER (ou rf.iter brouillon)
    participant Ctrl as SyntheseCamesController
    participant Val as CamesComplianceValidator
    participant Stat as StatisticalAggregationService
    participant Pdf as CamesPdfGeneratorService
    participant Aud as Storage privé & AuditLog

    Dir->>Ctrl: PUT /admin/syntheses-cames/{camp}/{aff} (brouillon)
    Dir->>Ctrl: POST /admin/syntheses-cames/{id}/export-pdf (direction_iter)
    Ctrl->>Val: verifierConformite(synthese, aff, designation)
    alt Violation d'un des 5 garde-fous CAMES
        Val-->>Ctrl: ValidationException
        Ctrl-->>Dir: 422 — PDF bloqué
    else Conforme
        Val-->>Ctrl: true
        Ctrl->>Stat: agregerPourCames(plafond <= 50)
        Stat-->>Ctrl: 25 lignes (hors CAMES-04) + graine
        Ctrl->>Pdf: rendrePdf(logo UTT-LOKO, double signature)
        Pdf->>Aud: stocker PDF + pdf_sha256 + AuditLog
        Ctrl-->>Dir: PDF officiel (remise entretien Q18)
        Dir->>Ctrl: POST /admin/syntheses-cames/{id}/verifier-integrite
        Ctrl->>Aud: hash_equals(pdf_sha256, hash_file('sha256', pdf))
    end
```

### 5.3. Séquence 06 — Import CSV/Excel (`Q8`) & règles `L1` / `L2` / `L3`

- **SVG vectoriel :** [06_sequence_import_scolarite.svg](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/documentation_projet/conception_uml/svg/06_sequence_import_scolarite.svg)
- **Source PlantUML :** [06_sequence_import_scolarite.puml](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/documentation_projet/conception_uml/puml/06_sequence_import_scolarite.puml)

![Diagramme de séquence — Import transactionnel CSV/Excel Scolarité (L1/L2/L3)](conception_uml/svg/06_sequence_import_scolarite.svg)

```mermaid
sequenceDiagram
    autonumber
    actor Adm as Directeur ITER / rf.iter
    participant Ctrl as ScolariteImportController
    participant Svc as ScolariteImportService (OpenSpout)
    participant DB as DB::transaction (Référentiel)
    participant Aud as AuditLog

    Adm->>Ctrl: POST /admin/imports/{type} (.csv / .xlsx UTF-8, max 10 Mo)
    Ctrl->>Svc: importFile(type, path, ext)
    Svc->>Svc: contrôle zip-bomb (<= 20 Mo) & en-têtes normalisés
    loop Chaque ligne (classes/salles | enseignants | maquettes | affectations)
        Svc->>DB: L1 -> TC_L1 | L2 -> TC ou I/IMT/EEA | L3 -> I/IMT/EEA (zéro TC)
        Svc->>Svc: vérifier Ue::acceptsClasse(classe) & cohérence filiere_code
        Svc->>DB: updateOrCreate(Affectation -> filiere_id = classe.filiere_id)
    end
    Svc->>Aud: AuditLog('import_scolarite', stats_json)
    Svc-->>Ctrl: ImportReportDTO
    Ctrl-->>Adm: Rapport détaillé (zéro import étudiant)
```

---

## 6. Vue comportementale — États-transitions & Activité (`07_etats_et_activite`)

- **SVG vectoriel :** [07_etats_et_activite.svg](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/documentation_projet/conception_uml/svg/07_etats_et_activite.svg)
- **Source PlantUML :** [07_etats_et_activite.puml](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/documentation_projet/conception_uml/puml/07_etats_et_activite.puml)

![États-transitions (Campagne, SyntheseCames) et activité /evaluer — UML 2.5](conception_uml/svg/07_etats_et_activite.svg)

```mermaid
stateDiagram-v2
    state "Cycle Campagne & Jetons (Q4)" as Camp {
        [*] --> Brouillon : Affectations, date_cloture? & E saisis
        Brouillon --> Ouverte : ouvrir() [INIT + SEC <= plafond]
        Ouverte --> Cloturee : cloturer() / auto date_cloture [HMAC brouillés]
        Cloturee --> [*]
    }
    state "Cycle SyntheseCames (Note 139.2025)" as Syn {
        [*] --> SynBrouillon : 3 encadrés saisis (N >= 5)
        SynBrouillon --> ValideePdfScelle : exportPdf() [5 garde-fous + SHA-256]
        ValideePdfScelle --> RemiseEnEntretien : remettreEnEntretien() (Q18)
        RemiseEnEntretien --> [*]
    }
```

### 6.1. Garde-fous des transitions et parcours `/evaluer`

- **`Campagne`** : `brouillon` → `ouverte` autorise les lots `INIT-...` (`<= E`) et `SEC-...` (marge de remplacement `min(15, max(3, ceil(0.20 × E)))`). `ouverte` → `cloturee` (manuelle ou automatique à `date_cloture` `23:59:59`) expire tous les coupons et remplace leurs empreintes `token_hash` par des HMAC aléatoires.
- **`SyntheseCames`** : `brouillon` → `validee` (PDF scellé `SHA-256`, exclusivement par `direction_iter`) → `remise_entretien` (archive 5 ans, Loi `2013-546`). Vérifiable à tout moment via `verifierIntegrite()`.
- **Activité `/evaluer`** : saisie code 8 car. ou scan `#code=` (purgé de l'URL), vérification du quota de classe (`<= E`), affichage des badges `Tronc commun L2` / `Filière` **uniquement en Licence 2**, Volet A (+3 items TP si `has_tp`) ou Volet B (1x/coupon), brouillon `localStorage`, soumission transactionnelle CSPRNG + Fisher-Yates et purge immédiate de `localStorage`.

---

## 7. Passage UML vers le modèle relationnel — MLD SQL des 24 tables métier (`25` avec `migrations`)

Les **22 modèles Eloquent** et les **2 tables pivots** (`campagne_classes`, `campagne_affectations`) correspondent exactement aux **24 tables métier** créées par les migrations `2026_01_01_000001` à `2026_01_01_000008` (**`25` tables physiques** dans `information_schema.tables` avec `migrations`, vérifiées automatiquement par la CI GitHub Actions).

### 7.1. Package Académique ITER (`9` tables — zéro table `etudiants`)

| Table SQL (`Model`) | Colonnes clés, types SQL & contraintes (`PK`, `FK`, `UQ`, `NULL`) | Index & règles métier |
| :--- | :--- | :--- |
| **`departements`** (`Departement`) | `id` BIGINT `PK`, `code` VARCHAR(16) `UQ`, `intitule` VARCHAR(150), `directeur_nom` VARCHAR(120), `directeur_titre` VARCHAR(150), `is_active` BOOLEAN, `timestamps` | Seed initial : `ITER` actif (*M. GNENESSIO ROBERT*) + 5 autres départements UTT-LOKO. |
| **`annees_academiques`** (`AnneeAcademique`) | `id` BIGINT `PK`, `libelle` VARCHAR(15) `UQ`, `date_debut` DATE, `date_fin` DATE, `is_courante` BOOLEAN, `timestamps` | Année active : `2026-2027` (`19/10/2026` – `31/07/2027`). |
| **`filieres`** (`Filiere`) | `id` BIGINT `PK`, `departement_id` `FK`, `code` VARCHAR(12) `UQ`, `intitule` VARCHAR(150), `niveau_entree` VARCHAR(4), `responsable_user_id` `FK NULL`→`users`, `timestamps` | **5 codes** : `TC_L1`, **`TC` (*Tronc Commun Licence 2*)**, `I`, `IMT`, `EEA`. |
| **`classes`** (`Classe`) | `id` BIGINT `PK`, `annee_academique_id` `FK`, `filiere_id` `FK`, `code` VARCHAR(20), `intitule` VARCHAR(150), `niveau` VARCHAR(4), `batiment_ou_zone` VARCHAR(120) `NULL`, `timestamps` | `UQ(annee_academique_id, code)`. 9 classes : `L1-G1..G3` (`TC_L1`), `L2-INFO/IMT/EEA`, `L3-INFO/IMT/EEA`. |
| **`salles`** (`Salle`) | `id` BIGINT `PK`, `code` VARCHAR(24) `UQ`, `intitule` VARCHAR(120), `batiment_ou_zone` VARCHAR(120) `NULL`, `capacite` SMALLINT UNSIGNED `NULL`, `timestamps` | 19 salles réelles du campus Marcory Zone 4C (`SALLE 9`, `SALLE B1..B20` hors B9/B11). |
| **`ues`** (`Ue`) | `id` BIGINT `PK`, `filiere_id` `FK`, **`filieres_cibles` JSON `NULL`**, `code` VARCHAR(10) `UQ`, `intitule` VARCHAR(180), `niveau` VARCHAR(4), `semestre` VARCHAR(4), `credits_cect` TINYINT UNSIGNED `NULL`, `timestamps` | 38 UE. En L3 : zéro `TC`/`TC_L1` (`STIT51/52/STLA57` = `["I","IMT","EEA"]`, `STCU58` = `["IMT","EEA"]`). |
| **`ecues`** (`Ecue`) | `id` BIGINT `PK`, `ue_id` `FK` (`CASCADE`), `code` VARCHAR(12) `UQ`, `intitule` VARCHAR(180), `vh_cm`/`vh_td`/`vh_tp` SMALLINT, `credits_cect` TINYINT `NULL`, `has_tp` BOOLEAN, `source_donnee` VARCHAR(60) `NULL`, `timestamps` | 63 ECUE (29 avec `has_tp = true`). |
| **`enseignants`** (`Enseignant`) | `id` BIGINT `PK`, `matricule_interne` VARCHAR(24) `UQ`, `civilite` VARCHAR(10), `nom` VARCHAR(100), `prenoms` VARCHAR(120) `NULL`, `nom_affiche_edt` VARCHAR(160), `statut` VARCHAR(20), `grade_cames` VARCHAR(40) `NULL`, `cts_cames` VARCHAR(40) `NULL`, `fonction_actuelle` VARCHAR(180) `NULL`, `timestamps` | 22 enseignants. Zéro compte de connexion (`Q19`). |
| **`affectations`** (`Affectation`) | `id` BIGINT `PK`, `annee_academique_id` `FK`, `classe_id` `FK`, `filiere_id` `FK`, `ecue_id` `FK`, `enseignant_id` `FK NULL`, `salle_id` `FK NULL`, `semestre` VARCHAR(4), `creneau_edt` VARCHAR(120) `NULL`, `contexte_notes` TEXT `NULL`, `timestamps` | `UQ(annee_academique_id, classe_id, ecue_id, semestre)`. **108 lignes** seedées (dont `STIM511` sans enseignant). `filiere_id` = filière de la classe. |

### 7.2. Package Campagnes & Jetons Jetables (`3` tables + `2` pivots = `5` tables)

| Table SQL (`Model`) | Colonnes clés, types SQL & contraintes | Index & sécurité |
| :--- | :--- | :--- |
| **`campagnes`** (`Campagne`) | `id` BIGINT `PK`, `annee_academique_id` `FK`, `departement_id` `FK`, `titre` VARCHAR(180), `semestre` VARCHAR(4), `cible_enseignants` VARCHAR(30), `inclure_volet_semestriel` BOOLEAN, `statut` VARCHAR(20), `date_ouverture` DATETIME `NULL`, `date_cloture` DATETIME `NULL`, `seuil_k_anonymat` TINYINT (5), `seuil_alerte_participation_pct` TINYINT (35), `plafond_echantillon_cames` TINYINT (50), `timestamps` | Clôture manuelle ou automatique à `date_cloture` (`23:59:59`). |
| **`campagne_classes`** *(Pivot `N:M`)* | `campagne_id` `FK` (`CASCADE`), `classe_id` `FK` (`CASCADE`), `effectif_attendu` INT UNSIGNED | `PK(campagne_id, classe_id)`. Fixe le plafond d'urne `E` et le calcul de marge secours. |
| **`campagne_affectations`** *(Pivot `N:M`)* | `campagne_id` `FK` (`CASCADE`), `affectation_id` `FK` (`CASCADE`) | `PK(campagne_id, affectation_id)`. |
| **`jetons_evaluation`** (`JetonEvaluation`) | `id` BIGINT `PK`, `token_hash` CHAR(64) `UQ`, **`is_hmac_peppered` BOOLEAN**, `campagne_id` `FK`, `classe_id` `FK`, `lot_reference` VARCHAR(40) `NULL`, `is_epuise` BOOLEAN, `epuise_date` DATE `NULL`, `created_date` DATE | Empreinte **HMAC-SHA256 poivrée via HKDF** (`UTT_TOKEN_HMAC_PEPPER`), brouillée à la clôture. |
| **`emargements_jeton`** (`EmargementJeton`) | **`id` BIGINT `PK` (CSPRNG 53 bits, sans `AUTO_INCREMENT`)**, `jeton_id` `FK`, `campagne_id` `FK`, `type_volet` VARCHAR(16), `affectation_id` `FK NULL`, `emarge_date` DATE | Index unique NULL-safe `emargements_jeton_volet_uq` (`COALESCE(affectation_id, 0)`). **Zéro FK vers l'urne.** |

### 7.3. Package Urne Anonyme ARTCI (`3` tables)

| Table SQL (`Model`) | Colonnes clés, types SQL & contraintes | Index & confidentialité |
| :--- | :--- | :--- |
| **`questions`** (`Question`) | `id` BIGINT `PK`, `code` VARCHAR(24) `UQ`, `volet` VARCHAR(24), `rubrique_cames` VARCHAR(80) `NULL`, `libelle` TEXT, `type_reponse` VARCHAR(20), `inclure_fiche_synthese_cames` BOOLEAN, `requiert_tp` BOOLEAN, `ordre_affichage` SMALLINT, `is_active` BOOLEAN, `timestamps` | **50 questions** (`CAMES-04` exclu du PDF CAMES = 25 lignes). |
| **`soumissions_anonymes`** (`SoumissionAnonyme`) | **`id` BIGINT `PK` (CSPRNG 53 bits, sans `AUTO_INCREMENT`)**, `uuid` CHAR(36) `UQ`, `campagne_id` `FK`, `type_volet` VARCHAR(16), `affectation_id` `FK NULL`, `classe_id` `FK`, `filiere_id` `FK`, `submitted_date` DATE, `suspect_uniforme` BOOLEAN | Index `(campagne_id, classe_id, type_volet)` pour le contrôle de quota `<= E`. **Zéro `jeton_id`, zéro IP.** |
| **`reponses_details`** (`ReponseDetail`) | **`id` BIGINT `PK` (CSPRNG 53 bits, sans `AUTO_INCREMENT`)**, `soumission_id` `FK` (`CASCADE UPDATE/DELETE`), `question_id` `FK`, `valeur_numerique` TINYINT `NULL`, `valeur_texte` TEXT `NULL`, `masquer_impression` BOOLEAN | `UQ(soumission_id, question_id)`. Insertion dans un ordre mélangé **Fisher-Yates**. |

### 7.4. Package Gouvernance RBAC, Fiches & Séances, CAMES, PDCA & Audit (`7` tables)

| Table SQL (`Model`) | Colonnes clés, types SQL & contraintes | Index & règles |
| :--- | :--- | :--- |
| **`users`** (`User`) | `id` BIGINT `PK`, `username` VARCHAR(60) `UQ`, `email` VARCHAR(150) `UQ NULL`, `password` VARCHAR(255), `nom_complet` VARCHAR(150), `role` VARCHAR(32), `fonction_qualite` VARCHAR(150) `NULL`, `filiere_id` `FK NULL`, `enseignant_lie_id` `FK NULL`, `is_actif` BOOLEAN, `remember_token`, `timestamps` | **2 comptes seedés** : `direction.iter` (`direction_iter`) et `rf.iter` (`evaluateur_responsable`). |
| **`designations_evaluateurs`** (`DesignationEvaluateur`) | `id` BIGINT `PK`, `user_id` `FK`, `departement_id` `FK`, `annee_academique_id` `FK`, `reference_lettre` VARCHAR(80), `date_signature_lettre` DATE, `autorite_signataire` VARCHAR(150), `fichier_lettre_path` VARCHAR(255) `NULL`, `timestamps` | Note CAMES `139.2025` : preuve d'antériorité et scan privé. |
| **`fiches_sequences`** (`FicheSequence`) | `id` BIGINT `PK`, `affectation_id` `FK UQ` (`CASCADE`), `statut_depot` VARCHAR(24), `date_depot` DATE `NULL`, `qualite_remplissage` VARCHAR(20) `NULL`, `vh_prevu_total` SMALLINT, `vh_realise_total` SMALLINT, `couverture_notions` VARCHAR(20) `NULL`, `scan_fiche_path` VARCHAR(255) `NULL`, `observations_direction` TEXT `NULL`, `controle_par_user_id` `FK NULL`, `date_controle` DATE `NULL`, `timestamps` | Synthèse administrative (`1`–`0..1` par `Affectation`), cumul auto depuis `seances_sequences`. |
| **`seances_sequences`** (`SeanceSequence`) *(22e modèle)* | `id` BIGINT `PK`, `affectation_id` `FK` (`CASCADE`), `date_seance` DATE, `heure_debut` VARCHAR(5), `heure_fin` VARCHAR(5), `plage_horaire` VARCHAR(40), `duree_minutes` SMALLINT (`CHECK 15..720`), `intervenant_nom_complet` VARCHAR(150), `est_signee` BOOLEAN, `contenu` TEXT, `evenement_perturbateur` TEXT `NULL`, `scan_seance_path` VARCHAR(255) `NULL`, `saisi_par_user_id` `FK NULL`, `timestamps` | Détail séance par séance de la vraie *Fiche de Séquence UTT-LOKO*. Index `(affectation_id, date_seance)`. |
| **`syntheses_cames`** (`SyntheseCames`) | `id` BIGINT `PK`, `campagne_id` `FK`, `affectation_id` `FK`, `designation_evaluateur_id` `FK`, `evaluateur_pedagogique_nom` VARCHAR(150), `effectif_echantillon_retenu` SMALLINT (`CHECK <= 50`), `graine_echantillonnage` VARCHAR(64) `NULL`, `encadre_forts`/`ameliorer`/`remarques` TEXT, `code_ethique_cames_accepte` BOOLEAN, `date_fiche_synthese` DATE, `statut` VARCHAR(24), `pdf_path` VARCHAR(255) `NULL`, `pdf_sha256` CHAR(64) `NULL`, `date_remise_entretien` DATE `NULL`, `timestamps` | `UQ(campagne_id, affectation_id)`. Empreinte `SHA-256` vérifiable par `hash_equals`. |
| **`plans_actions_pdca`** (`PlanActionPdca`) | `id` BIGINT `PK`, `campagne_id` `FK`, `filiere_id` `FK NULL`, `affectation_id` `FK NULL`, `salle_id` `FK NULL`, `axe_concerne` VARCHAR(24), `constat` TEXT, `action_decidee` TEXT, `responsable_user_id` `FK NULL`, `echeance` DATE `NULL`, `statut` VARCHAR(20), `timestamps` | Preuve DGQE `C.1.4.6.5`. Suivi interne Direction ITER & Resp. Filière. |
| **`audit_logs`** (`AuditLog`) | `id` BIGINT `PK`, `user_id` `FK NULL`, `action` VARCHAR(80), `cible_type` VARCHAR(80) `NULL`, `cible_id` BIGINT `NULL`, `details_json` JSON `NULL`, `ip_admin` VARCHAR(45) `NULL`, `created_at` TIMESTAMP | Art. 41 Loi `2013-450`. Export CSV protégé `CWE-1236`. Jamais alimentée par `/evaluer/*`. |

### 7.5. Chaîne des 8 migrations Laravel (`database/migrations/`)

1. **`000001`** — `departements`, `annees_academiques`, `users`, `filieres`, `classes`, `salles`.
2. **`000002`** — `ues`, `ecues`, `enseignants`, `affectations` + FK différées sur `users`.
3. **`000003`** — `campagnes`, `campagne_classes`, `campagne_affectations`, `jetons_evaluation`, `emargements_jeton`.
4. **`000004`** — `questions`, `soumissions_anonymes`, `reponses_details`.
5. **`000005`** — `designations_evaluateurs`, `fiches_sequences`, `syntheses_cames`, `plans_actions_pdca`, `audit_logs`.
6. **`000006`** — **`seances_sequences`** (contrainte `CHECK duree_minutes 15..720`).
7. **`000007`** — Durcissement ARTCI (`jetons_evaluation.is_hmac_peppered`, index quota `soumissions_camp_classe_volet_idx`, suppression `AUTO_INCREMENT` pour PK 53 bits CSPRNG).
8. **`000008`** — Règle `L1` / `L2` / `L3` (`ues.filieres_cibles` JSON, renommage `TC` en *Tronc Commun Licence 2 (ITER)*, bascule idempotente des UE `L3` hors `TC`/`TC_L1`).
