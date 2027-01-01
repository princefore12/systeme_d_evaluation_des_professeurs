# Référentiel Officiel UE / ECUE, Enseignants, Classes & Salles — Département ITER (UTT-LOKO)
## Données réelles consolidées (L1 à L3 · Année académique 2026–2027)

> **Objectif :** Ce référentiel rassemble les **données pédagogiques authentiques du Département ITER** (*Informatique, Télécommunications, Électronique et Réseaux*) de l'**UTT-LOKO**, prêtes à alimenter les **Seeders Laravel** (`DatabaseSeeder.php`) et le module d'**Import Excel/CSV (`Q8`)** décrits dans [SPECIFICATIONS_MAITRE_UTT_LOKO_ITER_CAMES_LARAVEL.md](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/SPECIFICATIONS_MAITRE_UTT_LOKO_ITER_CAMES_LARAVEL.md).
>
> **Sources croisées :**
> 1. **Source principale** — Les 3 emplois du temps officiels **2026–2027** (`19/10/2026 au 20/02/2027`, semestres impairs `S1`, `S3`, `S5`) :
>    - [emplois du temps L1 groupe(1,2,3).pdf](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/docs%20emploi%20du%20temps/emplois%20du%20temps%20L1%20groupe(1,2,3).pdf)
>    - [LICENCE_2_EMPLOIS DU TEMPSpdf.pdf](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/docs%20emploi%20du%20temps/LICENCE_2_EMPLOIS%20DU%20TEMPSpdf.pdf)
>    - [EMPLOIS_ DU TEMPS-L3_.2pdf (1) (1).pdf](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/docs%20emploi%20du%20temps/EMPLOIS_%20DU%20TEMPS-L3_.2pdf%20(1)%20(1).pdf)
> 2. **Source complémentaire** — Catalogue public de la plateforme FOAD officielle **`https://utt.groupeloko.online`** (catégories publiques `L1`, `L2`, `L3` ITER : intitulés d'UE parentes à 2 chiffres et cours des semestres pairs `S2` / `S4` + compléments `S5`).

---

## 1. Synthèse chiffrée & Fichiers CSV prêts pour Laravel

| Élément référentiel | Quantité vérifiée | Fichier CSV UTF-8 prêt à importer (`donnees_seeders_laravel/`) |
| :--- | :-: | :--- |
| **Enseignants réels d'ITER** | **22** | [1_enseignants_iter.csv](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/donnees_seeders_laravel/1_enseignants_iter.csv) |
| **Unités d'Enseignement (`UE`, 6 caractères `STxxSU`)** | **38** | [2_maquettes_ues_ecues_iter.csv](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/donnees_seeders_laravel/2_maquettes_ues_ecues_iter.csv) |
| **ECUE / Matières (`7 caractères STxxSUE`)** | **63** *(46 EDT + 17 FOAD ; 29 avec `has_tp = 1`)* | [2_maquettes_ues_ecues_iter.csv](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/donnees_seeders_laravel/2_maquettes_ues_ecues_iter.csv) |
| **Affectations réelles 2026–2027 (Classe × ECUE × Enseignant)** | **108** *(dont 1 sans prof précisé : `STIM511`)* | [3_affectations_iter_2026_2027.csv](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/donnees_seeders_laravel/3_affectations_iter_2026_2027.csv) |
| **Classes / Groupes réels (`L1-G1..G3`, `L2`, `L3`)** | **9** | [4_classes_et_salles_iter.csv](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/donnees_seeders_laravel/4_classes_et_salles_iter.csv) |
| **Salles du campus Marcory Zone 4C** | **19** *(`SALLE 9`, `SALLE B1`..`B20` hors B9/B11)* | [4_classes_et_salles_iter.csv](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/donnees_seeders_laravel/4_classes_et_salles_iter.csv) |

> **Remarque de fiabilité :** Les crédits CECT (`credits_cect`), volumes horaires (`vh_cm`, `vh_td`, `vh_tp`), statuts `permanent`/`vacataire` et grades CAMES contenus dans les CSV sont des **valeurs initiales de référence** (conformes à la norme CAMES `1 CECT = 20–30 h`), ces colonnes n'étant pas publiées dans les emplois du temps PDF ni sur la FOAD publique. Ils restent intégralement modifiables via l'import Excel/CSV de la scolarité (`Q8`).

---

## 2. Décryptage de la nomenclature officielle LMD UTT-LOKO / ITER

Le croisement entre les emplois du temps 2026–2027 et la plateforme FOAD `https://utt.groupeloko.online` met en évidence la **grammaire exacte des codes UTT-LOKO** :

```text
Code UE parente  (6 caractères) :  ST  xx  S  U
Code ECUE enfant (7 caractères) :  ST  xx  S  U  E
```

- **`ST`** : Domaine **Sciences et Technologies** ;
- **`xx`** : Famille disciplinaire :
  - `MU` : Mathématiques & Physique fondamentale ;
  - `IT` : Tronc commun technologique **ITER** ;
  - `II` : Spécialité **Informatique (`I`)** ;
  - `IM` : Spécialité **Informatique, Microélectronique et Télécommunications (`IMT`)** ;
  - `EA` : Spécialité **Électronique, Électrotechnique et Automatisme (`EEA`)** ;
  - `RE` : Sciences fondamentales & Recherche (Histoire des sciences, Structure de la matière) ;
  - `LA` : Langues & Communication ;
  - `CU` : Culture d'entreprise, Économie, Gestion & Techniques d'expression ;
  - `PR` : Projet Professionnel, Méthodologie & Projets tutorés ;
- **`S`** : Numéro du **Semestre** (`1` à `6` : `L1` = `S1/S2`, `L2` = `S3/S4`, `L3` = `S5/S6`) ;
- **`U`** : Numéro de l'**Unité d'Enseignement (`UE`)** dans le semestre ;
- **`E`** : Numéro de l'**ECUE** à l'intérieur de son UE parente.

### Réponse exacte pour votre exemple : `STIT511` et `STIT512`
- **UE parente officielle** : **`STIT51` — *Mathématiques de l'information*** *(confirmée sur `https://utt.groupeloko.online`, catégorie L3 ITER `course/view.php?id=29`)* ;
- **ECUE 1** : **`STIT511`** = ***Théorie des graphes*** (`M. N'GUESSAN`, EDT 2026–2027 L3 INFO/IMT/EEA — *anciennement libellé « Outils mathématiques de modélisation » sur la FOAD*) ;
- **ECUE 2** : **`STIT512`** = ***Probabilités et statistiques*** (`M. YAVO`, EDT 2026–2027 L3 INFO/IMT/EEA — *déjà à jour sur la FOAD EEA, anciennement « Compléments de mathématiques générales » en INFO/IM*).

### Normalisation des 2 coquilles typographiques repérées dans le PDF L3
| PDF d'origine | Coquille lue en légende | Code normalisé (conforme à la grille horaire) | Matière / Enseignant |
| :--- | :---: | :---: | :--- |
| L3 INFO (`S5`) | `STII61` | **`STII561`** *(Samedi 08h–11h, Salle B14)* | Méthodes, modèle et cycles de développement (`M. ANGAMAN`) |
| L3 EEA (`S5`) | `STE542` | **`STEA542`** *(Mardi 14h–17h, Salle B12)* | Simulations et projets (`M. NEMLIN`) |

---

## 3. Les 9 classes / groupes officiels du Département ITER (2026–2027)

Conformément à la décision `Q2`/`Q3` de **M. GNENESSIO ROBERT** (*Département ITER, cycle Licence uniquement, L1 en tronc commun et spécialisation dès L2 en I / IMT / EEA — sans filière `GE`*) :

| Code classe | Intitulé officiel | Niveau | Filière (`filiere_code`) | Remarque pédagogique |
| :--- | :--- | :-: | :-: | :--- |
| **`L1-G1`** | Licence 1 ITER — Groupe 1 | `L1` | `TC_L1` | Tronc commun sans filière (`STIT132` : `M. AKOSSO`) |
| **`L1-G2`** | Licence 1 ITER — Groupe 2 | `L1` | `TC_L1` | Tronc commun sans filière (`STIT132` : `M. GONO`) |
| **`L1-G3`** | Licence 1 ITER — Groupe 3 | `L1` | `TC_L1` | Tronc commun sans filière (`STIT132` : `M. AKOSSO`) |
| **`L2-INFO`** | Licence 2 ITER — Informatique (`I`) | `L2` | `I` | Tronc commun L2 + spécialité `STII34` (Merise / UML) |
| **`L2-IMT`** | Licence 2 ITER — IMT | `L2` | `IMT` | Tronc commun L2 + `STIT332` (`M. GNENESSIO ROBERT`) |
| **`L2-EEA`** | Licence 2 ITER — EEA | `L2` | `EEA` | Tronc commun L2 + `STIT331` (`M. CAMARA`) & `STIT332` (`M. NINDJIN`) |
| **`L3-INFO`** | Licence 3 ITER — Informatique (`I`) | `L3` | `I` | Spécialité `STII53` (**Base & Frameworks / Projet** — `M. CAMARA`) & `STII56` |
| **`L3-IMT`** | Licence 3 ITER — IMT | `L3` | `IMT` | Spécialité `STIM51`, `STIM53`, `STIM55` |
| **`L3-EEA`** | Licence 3 ITER — EEA | `L3` | `EEA` | Spécialité `STEA53`, `STEA54`, `STEA56` |

---

## 4. Catalogue complet des UE & ECUE de L1 à L3 (`38 UE` · `63 ECUE`)

> **Convention `has_tp` :** `1` active automatiquement les **3 questions conditionnelles TP (`ITER-TP-01..03`)** dans le Volet A du questionnaire. *(Note : `STPR511` — Projets tutorés en entreprise — conserve `has_tp = 0` car il se déroule en entreprise et non en salle de TP campus.)*

### 4.1. Licence 1 — Semestre 1 (`EDT 2026–2027` : `7 UE` · `14 ECUE`)

| Code UE | Intitulé UE (reconstitué / normalisé) | Code ECUE | Intitulé ECUE | Enseignant(s) 2026–2027 | TP ? |
| :--- | :--- | :--- | :--- | :--- | :-: |
| `STMU11` | Mathématiques Générales 1 : Algèbre et Analyse | `STMU111` | Algèbre et Trigonométrie | `M. KOSSA` (G1, G2, G3) | `0` |
| `STMU11` | Mathématiques Générales 1 : Algèbre et Analyse | `STMU112` | Fondamentaux d'analyse | `M. YAVO` (G1, G2, G3) | `0` |
| `STMU12` | Physique Fondamentale 1 : Mécanique et Électrocinétique | `STMU121` | Mécanique 1 | `M. ZAKA` (G1, G2, G3) | `0` |
| `STMU12` | Physique Fondamentale 1 : Mécanique et Électrocinétique | `STMU122` | Électrocinétique | `M. ZAKA` (G1, G2, G3) | **`1`** |
| `STIT13` | Fondements Informatique, Numération et Électronique | `STIT131` | Algorithme et Programmation 1 | `M. CAMARA` (G1, G2, G3) | **`1`** |
| `STIT13` | Fondements Informatique, Numération et Électronique | `STIT132` | Numération et codage de l'information | `M. AKOSSO` (G1, G3) · `M. GONO` (G2) | `0` |
| `STIT13` | Fondements Informatique, Numération et Électronique | `STIT133` | Fonctions et composants de l'électronique | `M. ACHY ACHY BORIS` (G1, G2, G3) | **`1`** |
| `STRE14` | Histoire des Sciences et Structure de la Matière | `STRE141` | Histoire des sciences | `M. TOURE` (G1, G2, G3) | `0` |
| `STRE14` | Histoire des Sciences et Structure de la Matière | `STRE142` | Structure de la matière | `M. ZAKA` (en cours : G1, G2, G3) | `0` |
| `STLA15` | Langues et Techniques d'Expression 1 | `STLA151` | Anglais scientifique 1 | `M. KONE AMIDOU` (G1, G2, G3) | `0` |
| `STLA15` | Langues et Techniques d'Expression 1 | `STLA152` | Technique d'expression française écrite et orale (TEFEO) | `M. AFFI` (G1, G2, G3) | `0` |
| `STCU16` | Économie et Gestion des Organisations | `STCU161` | Économie et gestion des organisations | `M. KOKOBOU` (G1, G2, G3) | `0` |
| `STPR17` | Projet Professionnel et Méthodologie Universitaire | `STPR171` | Projet personnalisé professionnel | `M. PEKOULAS` (G1, G2, G3) | `0` |
| `STPR17` | Projet Professionnel et Méthodologie Universitaire | `STPR172` | Techniques et outils pour le travail universitaire | `M. PEKOULAS` (G1, G2, G3) | `0` |

### 4.2. Licence 1 — Semestre 2 (`Compléments FOAD utt.groupeloko.online` : `2 UE` · `2 ECUE`)

| Code UE | Intitulé UE | Code ECUE | Intitulé ECUE (FOAD) | TP ? |
| :--- | :--- | :--- | :--- | :-: |
| `STIT21` | Algorithmique et Programmation 2 | `STIT211` | Algo et Programmation C (Niveau 2) | **`1`** |
| `STLA26` | Langues Vivantes 2 | `STLA261` | Anglais 2 | `0` |

### 4.3. Licence 2 — Semestre 3 (`EDT 2026–2027` + complément FOAD : `6 UE` · `14 ECUE`)

| Code UE | Intitulé UE | Filière | Code ECUE | Intitulé ECUE | Enseignant(s) 2026–2027 | TP ? |
| :--- | :--- | :-: | :--- | :--- | :--- | :-: |
| `STIT31` | Langages, Architecture Machine et Systèmes d'Exploitation | `TC` | `STIT311` | Théories des langages | `M. N'GUESSAN` (INFO, IMT, EEA) | `0` |
| `STIT31` | Langages, Architecture Machine et Systèmes d'Exploitation | `TC` | `STIT312` | Initiation au langage machine | `M. ACHY ACHY BORIS` (INFO, IMT, EEA) | **`1`** |
| `STIT31` | Langages, Architecture Machine et Systèmes d'Exploitation | `TC` | `STIT313` | Systèmes d'exploitation | `M. AKOSSO` (INFO) · `M. GONO` (IMT, EEA) | **`1`** |
| `STIT32` | Électronique des Communications et Réseaux | `TC` | `STIT321` | Électronique des communications | `M. ACHY ACHY BORIS` (INFO, IMT, EEA) | **`1`** |
| `STIT32` | Électronique des Communications et Réseaux | `TC` | `STIT322` | Concepts généraux des réseaux | `M. N'GBESSO` (INFO, IMT, EEA) | **`1`** |
| `STIT32` | Électronique des Communications et Réseaux | `TC` | `STIT323` | Électronique numérique *(FOAD)* | *(Non présent sur EDT S3 2026–2027)* | **`1`** |
| `STIT33` | Programmation Logicielle et Développement Web | `TC` | `STIT331` | Programmation impérative et développement logiciel | **`M. GNENESSIO ROBERT`** (INFO) · `M. ANGAMAN` (IMT) · **`M. CAMARA`** (EEA) | **`1`** |
| `STIT33` | Programmation Logicielle et Développement Web | `TC` | `STIT332` | Programmation web | **`M. GNENESSIO ROBERT`** (IMT) · `M. NINDJIN` (EEA) | **`1`** |
| `STII34` | Ingénierie des Systèmes d'Information | `I` | `STII341` | Analyse de gestion Merise | `M. ANGAMAN` (INFO) | `0` |
| `STII34` | Ingénierie des Systèmes d'Information | `I` | `STII342` | Modélisation de système d'information (UML) | **`M. GNENESSIO ROBERT`** (INFO) | `0` |
| `STLA35` | Communication Professionnelle et Anglais 3 | `TC` | `STLA351` | Communication écrite et orale | `M. N'GUESSAN BI` (INFO, IMT, EEA) | `0` |
| `STLA35` | Communication Professionnelle et Anglais 3 | `TC` | `STLA352` | Compréhension | `M. KONE AMIDOU` (INFO, IMT, EEA) | `0` |
| `STCU36` | Techniques d'Expression Orale et Écrite 3 | `TC` | `STCU361` | Technique d'expression orale | `M. AFFI` (INFO, IMT, EEA) | `0` |
| `STCU36` | Techniques d'Expression Orale et Écrite 3 | `TC` | `STCU362` | Technique d'expression écrite | `M. AYIHA HYPOLITE` (INFO, IMT, EEA) | `0` |

### 4.4. Licence 2 — Semestre 4 (`Compléments FOAD utt.groupeloko.online` : `2 UE` · `4 ECUE`)

| Code UE | Intitulé UE | Code ECUE | Intitulé ECUE (FOAD) | TP ? |
| :--- | :--- | :--- | :--- | :-: |
| `STIT42` | Systèmes et Transmissions Numériques | `STIT421` | Fonctions transmissions | **`1`** |
| `STIT42` | Systèmes et Transmissions Numériques | `STIT422` | Transmissions numériques | **`1`** |
| `STIT43` | Réseaux Locaux et Administration Système | `STIT431` | Réseaux locaux | **`1`** |
| `STIT43` | Réseaux Locaux et Administration Système | `STIT432` | Administration des S.E. Réseaux | **`1`** |

### 4.5. Licence 3 — Semestre 5 (`EDT 2026–2027` + compléments FOAD : `21 UE` · `29 ECUE`)

#### A. Enseignements inter-filières Licence 3 (`L3-INFO`, `L3-IMT`, `L3-EEA` — sans tronc commun : `4 UE` · `7 ECUE`)
> En Licence 3, il n'y a plus de cours de tronc commun (`TC`). Les enseignements ci-dessous sont rattachés directement aux filières concernées (`I`, `IMT`, `EEA`) et dispensés séparément dans chaque classe.

| Code UE | Intitulé UE | Filières | Code ECUE | Intitulé ECUE | Enseignant(s) 2026–2027 | TP ? |
| :--- | :--- | :-: | :--- | :--- | :--- | :-: |
| **`STIT51`** | **Mathématiques de l'information** *(FOAD)* | `I/IMT/EEA` | **`STIT511`** | **Théorie des graphes** | `M. N'GUESSAN` (INFO, IMT, EEA) | `0` |
| **`STIT51`** | **Mathématiques de l'information** *(FOAD)* | `I/IMT/EEA` | **`STIT512`** | **Probabilités et statistiques** | `M. YAVO` (INFO, IMT, EEA) | `0` |
| `STIT52` | Management de Projet et Assurance Qualité | `I/IMT/EEA` | `STIT521` | Gestion de projet | `M. N'GBESSO` (INFO, IMT, EEA) | `0` |
| `STIT52` | Management de Projet et Assurance Qualité | `I/IMT/EEA` | `STIT522` | Gestion de la qualité | `M. N'GBESSO` (INFO, IMT, EEA) | `0` |
| `STLA57` | Communication Professionnelle et Anglais 5 | `I/IMT/EEA` | `STLA571` | Communication écrite et orale 3 | `M. KONE AMIDOU` (INFO, IMT, EEA) | `0` |
| `STLA57` | Communication Professionnelle et Anglais 5 | `I/IMT/EEA` | `STLA572` | Compréhension 3 | `M. N'GUESSAN BI` (INFO, IMT, EEA) | `0` |
| `STCU58` | Entrepreneuriat et Montage de Projet | `IMT/EEA` | `STCU582` | Montage et gestion de projet entrepreneuriat | `M. KOKOBOU` (IMT, EEA) | `0` |

#### B. Spécialité `L3-INFO` — Filière `I` (`6 UE` · `7 ECUE`)
| Code UE | Intitulé UE | Code ECUE | Intitulé ECUE | Enseignant / Source | TP ? |
| :--- | :--- | :--- | :--- | :--- | :-: |
| `STII53` | Bases, Frameworks et Pratique Logicielle | **`STII531`** | **Base et Frameworks** | **`M. CAMARA`** (EDT — Samedi 14h–17h, B13) | **`1`** |
| `STII53` | Bases, Frameworks et Pratique Logicielle | **`STII532`** | **Projet et pratique** *(FOAD : Interface homme-machine)* | **`M. CAMARA`** (EDT — Vendredi 14h–17h, B13) | **`1`** |
| `STII56` | Méthodologies et Cycles de Développement Logiciel | `STII561` | Méthodes, modèle et cycles de développement *(ex `STII61`)* | `M. ANGAMAN` (EDT — Samedi 08h–11h, B14) | `0` |
| `STII51` | Programmation Web avancée *(FOAD)* | `STII511` | Programmation Web Dynamique | *(FOAD — `M. AKOSSO`)* | **`1`** |
| `STII52` | Modélisation des systèmes d'information *(FOAD)* | `STII521` | Modélisation des systèmes d'information | *(FOAD — `M. AKOSSO`)* | `0` |
| `STII54` | Éléments de Génie logiciel et Intelligence Artificielle *(FOAD)* | `STII541` | Introduction à l'Intelligence artificielle | *(FOAD)* | **`1`** |
| `STPR51` | Projets Tutorés en Entreprise *(FOAD)* | `STPR511` | Projets Tutorés dans l'entreprise | *(FOAD — en entreprise)* | `0` |

#### C. Spécialité `L3-IMT` — Filière `IMT` (`6 UE` · `7 ECUE`)
| Code UE | Intitulé UE | Code ECUE | Intitulé ECUE | Enseignant / Source | TP ? |
| :--- | :--- | :--- | :--- | :--- | :-: |
| `STIM51` | **Programmation des systèmes et réseaux** *(FOAD)* | `STIM511` | Programmation des systèmes et réseaux | *(EDT — Samedi 08h–11h, B13 ; prof non précisé)* | **`1`** |
| `STIM53` | Modélisation Physique, Mesures et Propagation | `STIM531` | Modèles et lois physiques | `M. ZAKA` (EDT — Jeudi 08h–11h, B14) | `0` |
| `STIM53` | Modélisation Physique, Mesures et Propagation | `STIM532` | Application et mesure | `M. ZAKA` (EDT — Vendredi 08h–11h, B12) | **`1`** |
| `STIM55` | Principes et Technologies Télécoms et Microélectronique | `STIM551` | Principe et technologie | `M. NIAVA` (EDT — Mardi 11h–14h, B13) | **`1`** |
| `STIM52` | Téléphonie, RNIS *(FOAD)* | `STIM521` | Téléphonie, RNIS | *(FOAD)* | `0` |
| `STIM56` | Électronique des transmissions *(FOAD)* | `STIM561` | Électronique des transmissions | *(FOAD)* | **`1`** |
| `STMU52` | Optique et Propagation *(FOAD)* | `STMU521` | Fibres optiques | *(FOAD)* | **`1`** |

#### D. Spécialité `L3-EEA` — Filière `EEA` (`5 UE` · `8 ECUE`)
| Code UE | Intitulé UE | Code ECUE | Intitulé ECUE | Enseignant / Source | TP ? |
| :--- | :--- | :--- | :--- | :--- | :-: |
| `STEA53` | Automatique des Systèmes Continus | `STEA531` | Systèmes continus | `M. NEMLIN` (EDT légende) | `0` |
| `STEA53` | Automatique des Systèmes Continus | `STEA532` | Simulation et applications | `M. NEMLIN` (EDT légende) | **`1`** |
| `STEA54` | Modélisation Scientifique et Simulation MATLAB | `STEA541` | Modélisation et calculs scientifiques | `M. NEMLIN` (EDT — Mardi 11h–14h, B13) | **`1`** |
| `STEA54` | Modélisation Scientifique et Simulation MATLAB | `STEA542` | Simulations et projets *(ex `STE542`)* | `M. NEMLIN` (EDT — Mardi 14h–17h, B12) | **`1`** |
| `STEA56` | Modélisation et Analyse des Systèmes Électriques | `STEA561` | Modélisation et analyse | `M. ADOPO` (EDT — Vendredi 08h–11h, B13) | `0` |
| `STEA51` | Physique des semi-conducteurs *(FOAD)* | `STEA511` | Physique des semi-conducteurs | *(FOAD)* | `0` |
| `STEA55` | Outils électriques pour l'E.E.A *(FOAD)* | `STEA551` | Composants et instruments | *(FOAD)* | **`1`** |
| `STEA55` | Outils électriques pour l'E.E.A *(FOAD)* | `STEA552` | Applications pratiques | *(FOAD)* | **`1`** |

---

## 5. Répertoire des 22 enseignants réels d'ITER (Multi-affectations `Q6`)

> Les codes `ENS-001` à `ENS-022` correspondent aux clés étrangères de [1_enseignants_iter.csv](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/donnees_seeders_laravel/1_enseignants_iter.csv) et [3_affectations_iter_2026_2027.csv](file:///c:/Users/prince/Music/systeme_d_evaluation_des_professeurs/donnees_seeders_laravel/3_affectations_iter_2026_2027.csv). Ils confirment directement la réponse **`Q6 = Oui`** du Directeur (*un même enseignant intervient sur plusieurs classes et/ou plusieurs matières*).

| Matricule | Enseignant (EDT 2026–2027) | Affectations observées (Niveaux / Classes / ECUE) |
| :--- | :--- | :--- |
| `ENS-001` | **M. GNENESSIO ROBERT** *(Directeur ITER)* | L2-INFO (`STIT331`, `STII342`) · L2-IMT (`STIT332`) |
| `ENS-002` | **M. CAMARA** *(Encadrant L3)* | L1-G1/G2/G3 (`STIT131`) · L2-EEA (`STIT331`) · L3-INFO (`STII531`, `STII532`) |
| `ENS-003` | `M. AKOSSO` | L1-G1/G3 (`STIT132`) · L2-INFO (`STIT313`) *(+ FOAD L3-INFO `STII511`, `STII521`)* |
| `ENS-004` | `M. GONO` | L1-G2 (`STIT132`) · L2-IMT (`STIT313`) · L2-EEA (`STIT313`) |
| `ENS-005` | `M. ACHY ACHY BORIS` | L1-G1/G2/G3 (`STIT133`) · L2-INFO/IMT/EEA (`STIT312`, `STIT321`) |
| `ENS-006` | `M. N'GUESSAN` | L2-INFO/IMT/EEA (`STIT311`) · L3-INFO/IMT/EEA (`STIT511`) |
| `ENS-007` | `M. YAVO` | L1-G1/G2/G3 (`STMU112`) · L3-INFO/IMT/EEA (`STIT512`) |
| `ENS-008` | `M. N'GBESSO` | L2-INFO/IMT/EEA (`STIT322`) · L3-INFO/IMT/EEA (`STIT521`, `STIT522`) |
| `ENS-009` | `M. ANGAMAN` | L2-INFO (`STII341`) · L2-IMT (`STIT331`) · L3-INFO (`STII561`) |
| `ENS-010` | `M. ZAKA` | L1-G1/G2/G3 (`STMU121`, `STMU122`, `STRE142`) · L3-IMT (`STIM531`, `STIM532`) |
| `ENS-011` | `M. KOSSA` | L1-G1/G2/G3 (`STMU111`) |
| `ENS-012` | `M. TOURE` | L1-G1/G2/G3 (`STRE141`) |
| `ENS-013` | `M. KOKOBOU` | L1-G1/G2/G3 (`STCU161`) · L3-IMT/EEA (`STCU582`) |
| `ENS-014` | `M. PEKOULAS` | L1-G1/G2/G3 (`STPR171`, `STPR172`) |
| `ENS-015` | `M. KONE AMIDOU` | L1-G1/G2/G3 (`STLA151`) · L2-INFO/IMT/EEA (`STLA352`) · L3-INFO/IMT/EEA (`STLA571`) |
| `ENS-016` | `M. N'GUESSAN BI` | L2-INFO/IMT/EEA (`STLA351`) · L3-INFO/IMT/EEA (`STLA572`) |
| `ENS-017` | `M. AFFI` | L1-G1/G2/G3 (`STLA152`) · L2-INFO/IMT/EEA (`STCU361`) |
| `ENS-018` | `M. AYIHA HYPOLITE` | L2-INFO/IMT/EEA (`STCU362`) |
| `ENS-019` | `M. NINDJIN` | L2-EEA (`STIT332`) |
| `ENS-020` | `M. NIAVA` | L3-IMT (`STIM551`) |
| `ENS-021` | `M. NEMLIN` | L3-EEA (`STEA531`, `STEA532`, `STEA541`, `STEA542`) |
| `ENS-022` | `M. ADOPO` | L3-EEA (`STEA561`) |

---

## 6. Inventaire des 19 salles réelles du campus Marcory Zone 4C

Salles effectivement utilisées par les promotions `L1`, `L2` et `L3` ITER sur les emplois du temps `19/10/2026 – 20/02/2027` :

- **Hors Bâtiment B** : `SALLE 9` *(cours L1-G1/G2/G3 & L2-EEA)*
- **Bâtiment B (18 salles identifiées)** : `SALLE B1`, `SALLE B2`, `SALLE B3`, `SALLE B4`, `SALLE B5`, `SALLE B6`, `SALLE B7`, `SALLE B8`, `SALLE B10`, `SALLE B12`, `SALLE B13`, `SALLE B14`, `SALLE B15`, `SALLE B16`, `SALLE B17`, `SALLE B18`, `SALLE B19`, `SALLE B20` *(les salles B9 et B11 n'apparaissent sur aucun des 3 PDF fournis)*.

*Note d'exploitation :* Ces 19 libellés réels peuvent être référencés dans le module **Volet B — Infrastructures pédagogiques** et dans les **Plans d'action PDCA (`C.1.4.6.5`)** (ex. *« Remplacement du vidéoprojecteur en SALLE B13 »* ou *« Renforcement de la couverture Wi-Fi entre SALLE B12 et SALLE B14 »*).
