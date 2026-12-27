<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Question;
use Illuminate\Database\Seeder;

/**
 * Référentiel exact des 50 critères :
 * - 26 items fermés CAMES CCI 2024–2028 (25 inclus PDF Fiche Synthèse ; CAMES-04 exclu PDF)
 * - 3 items ouverts facultatifs CAMES
 * - 2 items technologiques ITER + 3 items conditionnels TP (has_tp = true)
 * - 6+1 items Organisation (Volet B) + 8+1 items Infrastructures (Volet B)
 */
class QuestionReferentielSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            // --- 1. CONTENU (5 côté étudiant, 4 dans Fiche Synthèse PDF CAMES) ---
            ['CAMES-01', Question::VOLET_ECUE_CAMES, '1. CONTENU', "J'ai compris le programme de ce cours.", 'Compréhension du programme du cours.', Question::TYPE_LIKERT, true, false],
            ['CAMES-02', Question::VOLET_ECUE_CAMES, '1. CONTENU', "J'ai compris les objectifs et l'importance de ce cours.", "Compréhension des objectifs et de l'importance du cours.", Question::TYPE_LIKERT, true, false],
            ['CAMES-03', Question::VOLET_ECUE_CAMES, '1. CONTENU', 'Le contenu du cours est satisfaisant pour mon orientation pédagogique et professionnelle.', 'Contenu du cours satisfaisant pour un projet pédagogique et professionnel.', Question::TYPE_LIKERT, true, false],
            ['CAMES-04', Question::VOLET_ECUE_CAMES, '1. CONTENU', 'Je sais ce que je dois apprendre et sur quoi je serais jugé à l’examen.', null, Question::TYPE_LIKERT, false, false],
            ['CAMES-05', Question::VOLET_ECUE_CAMES, '1. CONTENU', 'Les ressources nécessaires me semblent appropriées et disponibles.', 'Ressources nécessaires appropriées et disponibles.', Question::TYPE_LIKERT, true, false],

            // --- 2. DÉROULEMENT (9) ---
            ['CAMES-06', Question::VOLET_ECUE_CAMES, '2. DÉROULEMENT', 'Les objectifs du cours sont bien définis.', 'Les objectifs du cours sont bien définis.', Question::TYPE_LIKERT, true, false],
            ['CAMES-07', Question::VOLET_ECUE_CAMES, '2. DÉROULEMENT', 'Le cours est bien adapté à mes connaissances préalables.', 'Le cours est bien adapté aux connaissances préalables des étudiants.', Question::TYPE_LIKERT, true, false],
            ['CAMES-08', Question::VOLET_ECUE_CAMES, '2. DÉROULEMENT', "L'enseignant est ponctuel et respecte la planification prévue dans le programme.", "L'enseignant est ponctuel et respecte la planification prévue dans le programme.", Question::TYPE_LIKERT, true, false],
            ['CAMES-09', Question::VOLET_ECUE_CAMES, '2. DÉROULEMENT', 'Le cours est bien équilibré entre éléments de théorie, exemples et applications.', 'Le cours est bien équilibré entre éléments de théorie, exemples et applications.', Question::TYPE_LIKERT, true, false],
            ['CAMES-10', Question::VOLET_ECUE_CAMES, '2. DÉROULEMENT', 'Le déroulement des cours, TD, TP reflète la difficulté et l’importance des sujets traités.', 'Le déroulement des cours, TD, TP reflète la difficulté et l’importance des sujets traités.', Question::TYPE_LIKERT, true, false],
            ['CAMES-11', Question::VOLET_ECUE_CAMES, '2. DÉROULEMENT', 'Le travail en cours, TD, TP prépare correctement aux différentes évaluations.', 'Le travail en cours, TD, TP prépare correctement aux différentes évaluations.', Question::TYPE_LIKERT, true, false],
            ['CAMES-12', Question::VOLET_ECUE_CAMES, '2. DÉROULEMENT', 'La documentation (lectures, polycopié, manuel, etc.) facilite la compréhension des notions enseignées.', 'La documentation (lectures, polycopié, manuel, etc.) facilite la compréhension des notions enseignées.', Question::TYPE_LIKERT, true, false],
            ['CAMES-13', Question::VOLET_ECUE_CAMES, '2. DÉROULEMENT', 'Les modalités et critères d’évaluation ont été clairement expliqués (type d’évaluation, durée, documentation autorisée, barème, etc.).', 'Les modalités et critères d’évaluation ont été clairement expliqués (type d’évaluation, durée, documentation autorisée, barème, etc.).', Question::TYPE_LIKERT, true, false],
            ['CAMES-14', Question::VOLET_ECUE_CAMES, '2. DÉROULEMENT', 'La charge de travail est adéquate par rapport au nombre de crédits accordés à ce cours (1 crédit CECT = 20-30 heures de travail, y compris la présence en classe et la préparation des examens).', 'La charge de travail est adéquate par rapport au nombre de crédits accordés à ce cours.', Question::TYPE_LIKERT, true, false],

            // --- 3. ACTIVITÉS (TD, TP, TPE, PROJET) (5) ---
            ['CAMES-15', Question::VOLET_ECUE_CAMES, '3. ACTIVITÉS (TD, TP, TPE, PROJET)', "Je sais quelles sont les activités que l'on attend de moi.", "Connaissance par l'étudiant des activités attendues de lui.", Question::TYPE_LIKERT, true, false],
            ['CAMES-16', Question::VOLET_ECUE_CAMES, '3. ACTIVITÉS (TD, TP, TPE, PROJET)', "J'ai compris quels sont les critères et directives de ces activités.", 'Connaissance des critères et directives de ces activités.', Question::TYPE_LIKERT, true, false],
            ['CAMES-17', Question::VOLET_ECUE_CAMES, '3. ACTIVITÉS (TD, TP, TPE, PROJET)', 'Je sais quels sont les objectifs évalués par ces activités.', 'Connaissance des objectifs évalués par ces activités.', Question::TYPE_LIKERT, true, false],
            ['CAMES-18', Question::VOLET_ECUE_CAMES, '3. ACTIVITÉS (TD, TP, TPE, PROJET)', 'Ces activités sont ordonnées en fonction de leur difficulté croissante.', 'Ces activités sont ordonnées en fonction de leur difficulté croissante.', Question::TYPE_LIKERT, true, false],
            ['CAMES-19', Question::VOLET_ECUE_CAMES, '3. ACTIVITÉS (TD, TP, TPE, PROJET)', 'Ces activités me permettent de vérifier ma progression.', "Ces activités permettent à l'étudiant de vérifier sa progression.", Question::TYPE_LIKERT, true, false],

            // --- 4. PRÉSENTATION ET INTERACTION (5) ---
            ['CAMES-20', Question::VOLET_ECUE_CAMES, '4. PRÉSENTATION ET INTERACTION', 'Le cours est présenté de façon dynamique.', 'Le cours est présenté de façon dynamique.', Question::TYPE_LIKERT, true, false],
            ['CAMES-21', Question::VOLET_ECUE_CAMES, '4. PRÉSENTATION ET INTERACTION', "L'utilisation de supports didactiques (slides, tableau, films, etc.) aide à mieux comprendre les notions enseignées.", "L'utilisation de supports didactiques (slides, tableau, films, etc.) aide à mieux comprendre les notions enseignées.", Question::TYPE_LIKERT, true, false],
            ['CAMES-22', Question::VOLET_ECUE_CAMES, '4. PRÉSENTATION ET INTERACTION', "L'expression orale de l'enseignant(e) est bonne (élocution, clarté, volume de voix, ton, débit).", "L'expression orale de l'enseignant(e) est bonne (élocution, clarté, volume de voix, ton, débit).", Question::TYPE_LIKERT, true, false],
            ['CAMES-23', Question::VOLET_ECUE_CAMES, '4. PRÉSENTATION ET INTERACTION', "L'enseignant(e) manifeste de l'intérêt pour son enseignement.", "L'enseignant(e) manifeste de l'intérêt pour son enseignement.", Question::TYPE_LIKERT, true, false],
            ['CAMES-24', Question::VOLET_ECUE_CAMES, '4. PRÉSENTATION ET INTERACTION', "L'enseignant(e) est suffisamment disponible pour répondre aux questions.", "L'enseignant(e) est suffisamment disponible pour répondre aux questions.", Question::TYPE_LIKERT, true, false],

            // --- 5. APPRÉCIATION GLOBALE (2) ---
            ['CAMES-25', Question::VOLET_ECUE_CAMES, '5. APPRÉCIATION GLOBALE', 'Vous avez réalisé des apprentissages significatifs dans ce cours.', 'Réalisation des apprentissages significatifs dans ce cours.', Question::TYPE_LIKERT, true, false],
            ['CAMES-26', Question::VOLET_ECUE_CAMES, '5. APPRÉCIATION GLOBALE', 'Globalement, vous appréciez cet enseignement.', 'Appréciation globale de cet enseignement.', Question::TYPE_LIKERT, true, false],

            // --- Compléments technologiques ITER par ECUE (2 + 3 TP conditionnels) ---
            ['ITER-ECUE-27', Question::VOLET_ECUE_ITER, 'COMPLÉMENTS ITER', "L'enseignant utilise de façon pertinente les outils numériques, environnements logiciels ou simulateurs adaptés à cette matière.", null, Question::TYPE_LIKERT, false, false],
            ['ITER-ECUE-28', Question::VOLET_ECUE_ITER, 'COMPLÉMENTS ITER', 'Les corrigés et les notes des TD, TP ou contrôles continus sont rendus dans des délais raisonnables permettant de progresser avant l’examen final.', null, Question::TYPE_LIKERT, false, false],
            ['ITER-TP-01', Question::VOLET_ECUE_TP, 'TRAVAUX PRATIQUES (TP)', 'Les équipements et postes de manipulation utilisés lors des séances de TP (ordinateurs I, maquettes réseaux/télécoms IMT, bancs électroniques/automatismes EEA) sont fonctionnels et adaptés.', null, Question::TYPE_LIKERT, false, true],
            ['ITER-TP-02', Question::VOLET_ECUE_TP, 'TRAVAUX PRATIQUES (TP)', "Le nombre d'étudiants par poste ou banc d'essai en TP permet à chacun de manipuler effectivement.", null, Question::TYPE_LIKERT, false, true],
            ['ITER-TP-03', Question::VOLET_ECUE_TP, 'TRAVAUX PRATIQUES (TP)', "Les fascicules de TP, consignes de sécurité et l'accompagnement pratique en laboratoire facilitent la maîtrise des compétences techniques.", null, Question::TYPE_LIKERT, false, true],

            // --- 3 questions ouvertes facultatives CAMES (Volet A) ---
            ['CAMES-QO1', Question::VOLET_ECUE_CAMES, 'QUESTIONS OUVERTES', 'Quels sont, selon vous, les points forts de ce cours ?', 'Récapitulatif des points forts du cours cités par les étudiants', Question::TYPE_OUVERTE, false, false],
            ['CAMES-QO2', Question::VOLET_ECUE_CAMES, 'QUESTIONS OUVERTES', 'Quels sont, selon vous, les aspects de ce cours à améliorer ?', 'Synthèse des aspects du cours à améliorer', Question::TYPE_OUVERTE, false, false],
            ['CAMES-QO3', Question::VOLET_ECUE_CAMES, 'QUESTIONS OUVERTES', 'Remarques, précisions et suggestions complémentaires.', 'Remarques, précisions et suggestions complémentaires', Question::TYPE_OUVERTE, false, false],

            // --- Volet B : Organisation des cours (6 fermées + 1 ouverte) ---
            ['ITER-ORG-01', Question::VOLET_ORG, 'ORGANISATION DES COURS', "L'emploi du temps hebdomadaire de ma classe est cohérent et évite les chevauchements ou temps morts excessifs.", null, Question::TYPE_LIKERT, false, false],
            ['ITER-ORG-02', Question::VOLET_ORG, 'ORGANISATION DES COURS', 'La programmation des séances respecte une répartition équilibrée de la charge de travail tout au long du semestre.', null, Question::TYPE_LIKERT, false, false],
            ['ITER-ORG-03', Question::VOLET_ORG, 'ORGANISATION DES COURS', "Les modifications d'emploi du temps (reports, rattrapages, changements de salle) sont communiquées suffisamment à l'avance.", null, Question::TYPE_LIKERT, false, false],
            ['ITER-ORG-04', Question::VOLET_ORG, 'ORGANISATION DES COURS', 'La coordination entre les cours magistraux (CM), les travaux dirigés (TD) et les travaux pratiques (TP) est bien assurée au sein de ma filière.', null, Question::TYPE_LIKERT, false, false],
            ['ITER-ORG-05', Question::VOLET_ORG, 'ORGANISATION DES COURS', 'Le calendrier des devoirs surveillés et des examens de fin de semestre est planifié et communiqué de manière claire.', null, Question::TYPE_LIKERT, false, false],
            ['ITER-ORG-06', Question::VOLET_ORG, 'ORGANISATION DES COURS', "L'administration du département ITER et le responsable de filière sont accessibles et à l'écoute des préoccupations pédagogiques des étudiants.", null, Question::TYPE_LIKERT, false, false],
            ['ITER-ORG-QO1', Question::VOLET_ORG, 'ORGANISATION DES COURS', "Quels problèmes d'organisation avez-vous rencontrés ce semestre et quelle amélioration concrète proposez-vous ?", null, Question::TYPE_OUVERTE, false, false],

            // --- Volet B : Infrastructures pédagogiques (8 fermées + 1 ouverte) ---
            ['ITER-INF-01', Question::VOLET_INFRA, 'INFRASTRUCTURES PÉDAGOGIQUES', "La capacité d'accueil, le mobilier, l'éclairage et l'aération/climatisation des salles de cours sont adaptés à l'effectif de ma classe.", null, Question::TYPE_LIKERT, false, false],
            ['ITER-INF-02', Question::VOLET_INFRA, 'INFRASTRUCTURES PÉDAGOGIQUES', 'Les équipements de projection et supports audiovisuels (vidéoprojecteurs, tableaux, prises électriques) sont disponibles et fonctionnels en salle.', null, Question::TYPE_LIKERT, false, false],
            ['ITER-INF-03', Question::VOLET_INFRA, 'INFRASTRUCTURES PÉDAGOGIQUES', 'La couverture et la stabilité de la connexion Internet / Wi-Fi sur le campus répondent aux besoins des activités pédagogiques.', null, Question::TYPE_LIKERT, false, false],
            ['ITER-INF-04', Question::VOLET_INFRA, 'INFRASTRUCTURES PÉDAGOGIQUES', 'Les salles informatiques (nombre de postes fonctionnels, logiciels à jour, maintenance) permettent de travailler dans de bonnes conditions.', null, Question::TYPE_LIKERT, false, false],
            ['ITER-INF-05', Question::VOLET_INFRA, 'INFRASTRUCTURES PÉDAGOGIQUES', 'Les laboratoires techniques spécialisés du département ITER (I, IMT, EEA) disposent du matériel nécessaire aux apprentissages pratiques.', null, Question::TYPE_LIKERT, false, false],
            ['ITER-INF-06', Question::VOLET_INFRA, 'INFRASTRUCTURES PÉDAGOGIQUES', 'Les ressources documentaires (bibliothèque physique, ouvrages spécialisés et ressources numériques / plateforme FOAD) sont accessibles et utiles.', null, Question::TYPE_LIKERT, false, false],
            ['ITER-INF-07', Question::VOLET_INFRA, 'INFRASTRUCTURES PÉDAGOGIQUES', 'La propreté générale des salles, couloirs et installations sanitaires du campus est satisfaisante.', null, Question::TYPE_LIKERT, false, false],
            ['ITER-INF-08', Question::VOLET_INFRA, 'INFRASTRUCTURES PÉDAGOGIQUES', 'Des espaces de travail personnel ou de travail en groupe sont disponibles sur le campus en dehors des heures de cours.', null, Question::TYPE_LIKERT, false, false],
            ['ITER-INF-QO1', Question::VOLET_INFRA, 'INFRASTRUCTURES PÉDAGOGIQUES', "Quel équipement ou aménagement d'infrastructure devrait être amélioré en priorité au département ITER ?", null, Question::TYPE_OUVERTE, false, false],
        ];

        foreach ($items as $idx => [$code, $volet, $rubrique, $libelle, $libCames, $type, $inclCames, $reqTp]) {
            Question::updateOrCreate(
                ['code' => $code],
                [
                    'volet' => $volet,
                    'rubrique_cames' => $rubrique,
                    'libelle' => $libelle,
                    'libelle_synthese_cames' => $libCames,
                    'type_reponse' => $type,
                    'inclure_fiche_synthese_cames' => $inclCames,
                    'requiert_tp' => $reqTp,
                    'ordre_affichage' => $idx + 1,
                    'is_active' => true,
                ],
            );
        }
    }
}
