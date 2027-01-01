<?php

declare(strict_types=1);

namespace App\Services;

use App\DataTransferObjects\ImportReport;
use App\Models\Affectation;
use App\Models\AnneeAcademique;
use App\Models\Classe;
use App\Models\Departement;
use App\Models\Ecue;
use App\Models\Enseignant;
use App\Models\Filiere;
use App\Models\Salle;
use App\Models\Ue;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

/**
 * Importation transactionnelle null-safe des 4 gabarits CSV/XLSX Scolarité (Q8).
 * Zéro import d'étudiants : les effectifs sont saisis par campagne (campagne_classes).
 */
class ScolariteImportService
{
    public const TYPE_ENSEIGNANTS = 'enseignants';

    public const TYPE_MAQUETTES = 'maquettes';

    public const TYPE_AFFECTATIONS = 'affectations';

    public const TYPE_CLASSES_SALLES = 'classes_salles';

    public const TYPES = [
        self::TYPE_ENSEIGNANTS => '1. Enseignants ITER',
        self::TYPE_MAQUETTES => '2. Maquettes UE / ECUE',
        self::TYPE_AFFECTATIONS => '3. Affectations Classe × ECUE × Enseignant',
        self::TYPE_CLASSES_SALLES => '4. Classes & Salles Campus',
    ];

    /**
     * @var array<string, list<string>>
     */
    private const HEADERS = [
        self::TYPE_ENSEIGNANTS => [
            'matricule_interne',
            'civilite',
            'nom',
            'prenoms',
            'nom_affiche_edt',
            'statut',
            'grade_cames',
            'cts_cames',
            'fonction_actuelle',
        ],
        self::TYPE_MAQUETTES => [
            'annee_academique',
            'niveau',
            'semestre',
            'filiere_code',
            'code_ue',
            'intitule_ue',
            'code_ecue',
            'intitule_ecue',
            'credits_cect',
            'vh_cm',
            'vh_td',
            'vh_tp',
            'has_tp',
            'source_donnee',
        ],
        self::TYPE_AFFECTATIONS => [
            'annee_academique',
            'semestre',
            'classe_code',
            'filiere_code',
            'code_ecue',
            'matricule_interne_enseignant',
            'salle_principale',
            'creneau_edt',
        ],
        self::TYPE_CLASSES_SALLES => [
            'type_entite',
            'code',
            'intitule',
            'niveau',
            'filiere_code',
            'batiment_ou_zone',
        ],
    ];

    public function __construct(
        private readonly AuditLoggerService $auditLogger,
    ) {}

    /**
     * @return list<string>
     */
    public function expectedHeaders(string $type): array
    {
        if (! isset(self::HEADERS[$type])) {
            throw new InvalidArgumentException("Type d'import inconnu : {$type}");
        }

        return self::HEADERS[$type];
    }

    public function importFile(string $type, string $filePath, ?string $originalExtension = null, ?User $actor = null, bool $writeAudit = true): ImportReport
    {
        $expected = $this->expectedHeaders($type);
        $ext = strtolower($originalExtension ?? pathinfo($filePath, PATHINFO_EXTENSION));

        $rows = match ($ext) {
            'xlsx' => $this->readXlsxRows($filePath),
            'csv', 'txt' => $this->readCsvRows($filePath),
            default => throw new InvalidArgumentException("Format non pris en charge (.{$ext}). Utilisez .csv ou .xlsx."),
        };

        if ($rows === []) {
            return new ImportReport($type, 0, 0, [], ['Le fichier est vide.']);
        }

        $headerRow = array_map(fn (mixed $h): string => $this->normalizeHeader((string) $h), array_shift($rows));
        $missing = array_diff($expected, $headerRow);
        if ($missing !== []) {
            return new ImportReport(
                $type,
                0,
                0,
                [],
                ['En-têtes manquants : '.implode(', ', $missing).'. Utilisez le gabarit officiel téléchargeable.'],
            );
        }

        $mappedRows = [];
        foreach ($rows as $idx => $raw) {
            $lineNumber = $idx + 2;
            $assoc = [];
            $allEmpty = true;
            foreach ($headerRow as $colIdx => $colName) {
                $val = isset($raw[$colIdx]) ? trim((string) $raw[$colIdx]) : '';
                if ($val !== '') {
                    $allEmpty = false;
                }
                $assoc[$colName] = $val;
            }
            if (! $allEmpty) {
                $mappedRows[$lineNumber] = $assoc;
            }
        }

        $report = DB::transaction(function () use ($type, $mappedRows): ImportReport {
            return match ($type) {
                self::TYPE_ENSEIGNANTS => $this->importEnseignants($mappedRows),
                self::TYPE_MAQUETTES => $this->importMaquettes($mappedRows),
                self::TYPE_AFFECTATIONS => $this->importAffectations($mappedRows),
                self::TYPE_CLASSES_SALLES => $this->importClassesSalles($mappedRows),
            };
        });

        if ($writeAudit) {
            $this->auditLogger->log(
                action: 'import_scolarite',
                user: $actor,
                cibleType: $type,
                cibleId: null,
                details: [
                    'created' => $report->created,
                    'updated' => $report->updated,
                    'warnings_count' => count($report->warnings),
                    'errors_count' => count($report->errors),
                ],
            );
        }

        return $report;
    }

    public function generateTemplateXlsx(string $type, string $outputPath): string
    {
        $headers = $this->expectedHeaders($type);
        $sample = match ($type) {
            self::TYPE_ENSEIGNANTS => ['ENS-EXEMPLE', 'M.', 'NOM', '', 'M. NOM', 'permanent', 'MA', 'STI', 'Enseignant-chercheur'],
            self::TYPE_MAQUETTES => ['2026-2027', 'L3', 'S5', 'I', 'STII53', 'Bases, Frameworks et Pratique Logicielle', 'STII531', 'Base et Frameworks', '3', '18', '6', '16', '1', 'EDT 2026-2027'],
            self::TYPE_AFFECTATIONS => ['2026-2027', 'S5', 'L3-INFO', 'I', 'STII531', 'ENS-002', 'SALLE B13', 'Samedi 14h-17h'],
            self::TYPE_CLASSES_SALLES => ['classe', 'L3-INFO', 'Licence 3 ITER — Filière Informatique (I)', 'L3', 'I', 'Campus Marcory Zone 4C'],
        };

        $writer = new XlsxWriter;
        $writer->openToFile($outputPath);
        $writer->addRow(Row::fromValues($headers));
        $writer->addRow(Row::fromValues($sample));
        $writer->close();

        return $outputPath;
    }

    /**
     * @param  array<int, array<string, string>>  $rows
     */
    private function importEnseignants(array $rows): ImportReport
    {
        $created = 0;
        $updated = 0;
        $warnings = [];
        $errors = [];

        foreach ($rows as $line => $r) {
            $mat = strtoupper($r['matricule_interne'] ?? '');
            $nom = $r['nom'] ?? '';
            if ($mat === '' || $nom === '') {
                $errors[] = "Ligne {$line} : matricule_interne et nom sont obligatoires.";

                continue;
            }

            $statut = strtolower($r['statut'] ?? 'vacataire');
            if (! in_array($statut, [Enseignant::STATUT_PERMANENT, Enseignant::STATUT_VACATAIRE, Enseignant::STATUT_ASSOCIE], true)) {
                $errors[] = "Ligne {$line} ({$mat}) : statut invalide « {$statut} ».";

                continue;
            }

            $prenoms = ($r['prenoms'] ?? '') !== '' ? $r['prenoms'] : null;
            $civilite = ($r['civilite'] ?? '') !== '' ? $r['civilite'] : 'M.';
            $nomAffiche = ($r['nom_affiche_edt'] ?? '') !== ''
                ? $r['nom_affiche_edt']
                : trim($civilite.' '.$nom.($prenoms ? ' '.$prenoms : ''));

            if ($prenoms === null) {
                $warnings[] = "Ligne {$line} ({$mat}) : prénoms non renseignés (toléré selon EDT officiel).";
            }

            $model = Enseignant::updateOrCreate(
                ['matricule_interne' => $mat],
                [
                    'civilite' => $civilite,
                    'nom' => $nom,
                    'prenoms' => $prenoms,
                    'nom_affiche_edt' => $nomAffiche,
                    'statut' => $statut,
                    'grade_cames' => ($r['grade_cames'] ?? '') !== '' ? $r['grade_cames'] : null,
                    'cts_cames' => ($r['cts_cames'] ?? '') !== '' ? $r['cts_cames'] : null,
                    'fonction_actuelle' => ($r['fonction_actuelle'] ?? '') !== '' ? $r['fonction_actuelle'] : null,
                ],
            );

            $model->wasRecentlyCreated ? $created++ : $updated++;
        }

        return new ImportReport(self::TYPE_ENSEIGNANTS, $created, $updated, $warnings, $errors);
    }

    /**
     * @param  array<int, array<string, string>>  $rows
     */
    private function importMaquettes(array $rows): ImportReport
    {
        $created = 0;
        $updated = 0;
        $warnings = [];
        $errors = [];
        $touchedUeIds = [];

        $filieres = Filiere::all()->keyBy('code');

        foreach ($rows as $line => $r) {
            $niveau = strtoupper($r['niveau'] ?? '');
            $semestre = strtoupper($r['semestre'] ?? '');
            $filiereCode = strtoupper($r['filiere_code'] ?? '');
            $codeUe = strtoupper($r['code_ue'] ?? '');
            $intituleUe = $r['intitule_ue'] ?? '';
            $codeEcue = strtoupper($r['code_ecue'] ?? '');
            $intituleEcue = $r['intitule_ecue'] ?? '';

            if ($codeUe === '' || $codeEcue === '' || $intituleEcue === '') {
                $errors[] = "Ligne {$line} : code_ue, code_ecue et intitule_ecue sont obligatoires.";

                continue;
            }

            if (! in_array($niveau, ['L1', 'L2', 'L3'], true)) {
                $errors[] = "Ligne {$line} ({$codeEcue}) : niveau invalide « {$niveau} » (attendu L1, L2 ou L3).";

                continue;
            }

            // Règle Q3 : en L1, tronc commun obligatoire sans filière spécialisée
            $rawCodes = array_values(array_unique(array_filter(array_map(
                'trim',
                preg_split('/[\/|;]+/', $filiereCode) ?: [],
            ))));

            if ($niveau === 'L1') {
                if ($rawCodes !== ['TC_L1']) {
                    $warnings[] = "Ligne {$line} ({$codeEcue}) : filiere_code forcé de « {$filiereCode} » vers « TC_L1 » (règle Q3).";
                }
                $resolvedCodes = ['TC_L1'];
            } elseif ($niveau === 'L2') {
                if ($rawCodes === []) {
                    $errors[] = "Ligne {$line} ({$codeEcue}) : filiere_code obligatoire en L2 (TC, I, IMT ou EEA).";

                    continue;
                }
                if (in_array('TC_L1', $rawCodes, true)) {
                    $errors[] = "Ligne {$line} ({$codeEcue}) : TC_L1 est réservé à la Licence 1 (L1). En L2, utilisez TC (Tronc commun L2) ou une filière (I, IMT, EEA).";

                    continue;
                }
                if (in_array('TC', $rawCodes, true)) {
                    if (count($rawCodes) > 1) {
                        $errors[] = "Ligne {$line} ({$codeEcue}) : ne mélangez pas TC avec une filière spécialisée en L2.";

                        continue;
                    }
                    $resolvedCodes = ['TC'];
                } else {
                    $invalid = array_diff($rawCodes, Ue::SPECIALITE_CODES);
                    if ($invalid !== []) {
                        $errors[] = "Ligne {$line} ({$codeEcue}) : filière(s) invalide(s) en L2 « ".implode('/', $invalid).' » (attendu TC, I, IMT ou EEA).';

                        continue;
                    }
                    $resolvedCodes = array_values(array_filter(
                        Ue::SPECIALITE_CODES,
                        fn (string $code): bool => in_array($code, $rawCodes, true),
                    ));
                }
            } else {
                // Licence 3 : aucun cours de Tronc commun (TC / TC_L1 interdits)
                if ($rawCodes === [] || in_array('TC', $rawCodes, true) || in_array('TC_L1', $rawCodes, true)) {
                    $errors[] = "Ligne {$line} ({$codeEcue}) : en Licence 3 (L3), il n’y a plus de Tronc commun (TC). Indiquez la ou les filières concernées : I, IMT ou EEA (ex. I ou I/IMT/EEA).";

                    continue;
                }
                $invalid = array_diff($rawCodes, Ue::SPECIALITE_CODES);
                if ($invalid !== []) {
                    $errors[] = "Ligne {$line} ({$codeEcue}) : filière(s) invalide(s) en L3 « ".implode('/', $invalid).' » (attendu I, IMT ou EEA).';

                    continue;
                }
                $resolvedCodes = array_values(array_filter(
                    Ue::SPECIALITE_CODES,
                    fn (string $code): bool => in_array($code, $rawCodes, true),
                ));
            }

            $primaryFiliere = $filieres->get($resolvedCodes[0]);
            if (! $primaryFiliere) {
                $errors[] = "Ligne {$line} ({$codeEcue}) : filière introuvable « {$resolvedCodes[0]} ».";

                continue;
            }

            $ue = Ue::updateOrCreate(
                ['code' => $codeUe],
                [
                    'filiere_id' => $primaryFiliere->id,
                    'filieres_cibles' => $resolvedCodes,
                    'intitule' => $intituleUe !== '' ? $intituleUe : $codeUe,
                    'niveau' => $niveau,
                    'semestre' => $semestre !== '' ? $semestre : 'S1',
                ],
            );
            $touchedUeIds[$ue->id] = $ue->id;

            $vhCm = (int) ($r['vh_cm'] ?? 0);
            $vhTd = (int) ($r['vh_td'] ?? 0);
            $vhTp = (int) ($r['vh_tp'] ?? 0);
            $credits = ($r['credits_cect'] ?? '') !== '' ? (int) $r['credits_cect'] : null;

            $rawHasTp = trim($r['has_tp'] ?? '');
            if ($rawHasTp === '0' || $rawHasTp === '1') {
                $hasTp = $rawHasTp === '1';
            } else {
                $hasTp = $vhTp > 0;
            }

            $ecue = Ecue::updateOrCreate(
                ['code' => $codeEcue],
                [
                    'ue_id' => $ue->id,
                    'intitule' => $intituleEcue,
                    'credits_cect' => $credits,
                    'vh_cm' => $vhCm,
                    'vh_td' => $vhTd,
                    'vh_tp' => $vhTp,
                    'has_tp' => $hasTp,
                    'source_donnee' => ($r['source_donnee'] ?? '') !== '' ? $r['source_donnee'] : null,
                ],
            );

            $ecue->wasRecentlyCreated ? $created++ : $updated++;
        }

        // Recalculer credits_cect de chaque UE touchée comme somme des ECUE rattachés
        if ($touchedUeIds !== []) {
            foreach (Ue::whereIn('id', array_values($touchedUeIds))->with('ecues')->get() as $ue) {
                $sum = $ue->ecues->sum(fn (Ecue $e): int => (int) ($e->credits_cect ?? 0));
                if ($sum > 0) {
                    $ue->update(['credits_cect' => $sum]);
                }
            }
        }

        return new ImportReport(self::TYPE_MAQUETTES, $created, $updated, $warnings, $errors);
    }

    /**
     * @param  array<int, array<string, string>>  $rows
     */
    private function importAffectations(array $rows): ImportReport
    {
        $created = 0;
        $updated = 0;
        $warnings = [];
        $errors = [];

        $annees = AnneeAcademique::all()->keyBy('libelle');
        $classes = Classe::with('filiere')->get()->keyBy(fn (Classe $c): string => $c->annee_academique_id.':'.strtoupper($c->code));
        $filieres = Filiere::all()->keyBy('code');
        $ecues = Ecue::with('ue.filiere')->get()->keyBy('code');
        $enseignants = Enseignant::all()->keyBy('matricule_interne');
        $salles = Salle::all()->keyBy('code');

        foreach ($rows as $line => $r) {
            $anneeLib = $r['annee_academique'] ?? '';
            $semestre = strtoupper($r['semestre'] ?? '');
            $classeCode = strtoupper($r['classe_code'] ?? '');
            $filiereCode = strtoupper($r['filiere_code'] ?? '');
            $codeEcue = strtoupper($r['code_ecue'] ?? '');
            $matEns = strtoupper($r['matricule_interne_enseignant'] ?? '');
            $salleCode = strtoupper($r['salle_principale'] ?? '');
            $creneau = ($r['creneau_edt'] ?? '') !== '' ? $r['creneau_edt'] : null;

            $annee = $annees->get($anneeLib);
            if (! $annee) {
                $errors[] = "Ligne {$line} ({$codeEcue}) : année académique introuvable « {$anneeLib} ».";

                continue;
            }

            $classe = $classes->get($annee->id.':'.$classeCode);
            if (! $classe) {
                $errors[] = "Ligne {$line} ({$codeEcue}) : classe introuvable « {$classeCode} ».";

                continue;
            }

            $ecue = $ecues->get($codeEcue);
            if (! $ecue) {
                $errors[] = "Ligne {$line} : ECUE introuvable « {$codeEcue} ».";

                continue;
            }

            if (! $ecue->ue->acceptsClasse($classe)) {
                $cibles = implode('/', $ecue->ue->filiereCodes());
                $errors[] = "Ligne {$line} ({$classeCode} / {$codeEcue}) : incompatibilité niveau/filière entre la classe {$classe->code} ({$classe->niveau} · {$classe->filiere?->code}) et l’UE {$ecue->ue->code} ({$ecue->ue->niveau} · {$cibles}).";

                continue;
            }

            $classeFiliereCode = strtoupper((string) ($classe->filiere?->code ?? ''));

            if ($classe->niveau === 'L3' && in_array($filiereCode, ['TC', 'TC_L1'], true)) {
                $errors[] = "Ligne {$line} ({$classeCode} / {$codeEcue}) : en Licence 3 (L3), il n’y a plus de Tronc commun ({$filiereCode}). Utilisez la filière de la classe ({$classeFiliereCode}).";

                continue;
            }

            if ($classe->niveau === 'L2' && $filiereCode === 'TC_L1') {
                $errors[] = "Ligne {$line} ({$classeCode} / {$codeEcue}) : TC_L1 est réservé à la Licence 1 (L1).";

                continue;
            }

            if ($classe->niveau !== 'L1' && $filiereCode !== '' && $filiereCode !== $classeFiliereCode) {
                $isValidL2Tc = $classe->niveau === 'L2' && $filiereCode === 'TC' && $ecue->ue->isTroncCommunL2();
                if (! $isValidL2Tc) {
                    $errors[] = "Ligne {$line} ({$classeCode} / {$codeEcue}) : filiere_code « {$filiereCode} » incohérent avec la classe {$classe->code} ({$classeFiliereCode}).";

                    continue;
                }
            }

            // L'affectation porte toujours la filière de la classe (TC_L1 en L1, I/IMT/EEA en L2 et L3)
            $filiere = $classe->filiere;

            $enseignantId = null;
            if ($matEns !== '') {
                $ens = $enseignants->get($matEns);
                if (! $ens) {
                    $errors[] = "Ligne {$line} ({$codeEcue}) : enseignant introuvable « {$matEns} ».";

                    continue;
                }
                $enseignantId = $ens->id;
            } else {
                $warnings[] = "Ligne {$line} ({$classeCode} / {$codeEcue}) : aucun enseignant désigné (affectation importée avec enseignant_id = NULL, synthèse CAMES bloquée).";
            }

            $salleId = null;
            if ($salleCode !== '') {
                $salle = $salles->get($salleCode);
                if (! $salle) {
                    $warnings[] = "Ligne {$line} ({$classeCode} / {$codeEcue}) : salle « {$salleCode} » inconnue, importée à NULL.";
                } else {
                    $salleId = $salle->id;
                }
            }

            $aff = Affectation::updateOrCreate(
                [
                    'annee_academique_id' => $annee->id,
                    'classe_id' => $classe->id,
                    'ecue_id' => $ecue->id,
                    'semestre' => $semestre !== '' ? $semestre : 'S1',
                ],
                [
                    'filiere_id' => $filiere->id,
                    'enseignant_id' => $enseignantId,
                    'salle_id' => $salleId,
                    'creneau_edt' => $creneau,
                ],
            );

            $aff->wasRecentlyCreated ? $created++ : $updated++;
        }

        return new ImportReport(self::TYPE_AFFECTATIONS, $created, $updated, $warnings, $errors);
    }

    /**
     * @param  array<int, array<string, string>>  $rows
     */
    private function importClassesSalles(array $rows): ImportReport
    {
        $created = 0;
        $updated = 0;
        $warnings = [];
        $errors = [];

        $anneeCourante = AnneeAcademique::courante()->first()
            ?? AnneeAcademique::query()->orderByDesc('libelle')->first();
        if (! $anneeCourante) {
            return new ImportReport(self::TYPE_CLASSES_SALLES, 0, 0, [], ['Aucune année académique configurée.']);
        }

        $departementIter = Departement::where('code', 'ITER')->first();
        $filieres = Filiere::all()->keyBy('code');

        foreach ($rows as $line => $r) {
            $typeEntite = strtolower($r['type_entite'] ?? '');
            $code = strtoupper($r['code'] ?? '');
            $intitule = $r['intitule'] ?? '';
            $zone = ($r['batiment_ou_zone'] ?? '') !== '' ? $r['batiment_ou_zone'] : null;

            if ($code === '' || $intitule === '') {
                $errors[] = "Ligne {$line} : code et intitule sont obligatoires.";

                continue;
            }

            if ($typeEntite === 'salle') {
                $salle = Salle::updateOrCreate(
                    ['code' => $code],
                    [
                        'intitule' => $intitule,
                        'batiment_ou_zone' => $zone,
                    ],
                );
                $salle->wasRecentlyCreated ? $created++ : $updated++;

                continue;
            }

            if ($typeEntite === 'classe') {
                $niveau = strtoupper($r['niveau'] ?? '');
                $filiereCode = $niveau === 'L1' ? 'TC_L1' : strtoupper($r['filiere_code'] ?? '');
                if (in_array($niveau, ['L2', 'L3'], true) && in_array($filiereCode, ['TC_L1', 'TC'], true)) {
                    $errors[] = "Ligne {$line} ({$code}) : en {$niveau}, une classe doit être rattachée à une filière de spécialité (I, IMT ou EEA) et non à {$filiereCode}.";

                    continue;
                }
                $filiere = $filieres->get($filiereCode);
                if (! $filiere) {
                    $errors[] = "Ligne {$line} ({$code}) : filière « {$filiereCode} » introuvable.";

                    continue;
                }

                $classe = Classe::updateOrCreate(
                    [
                        'annee_academique_id' => $anneeCourante->id,
                        'code' => $code,
                    ],
                    [
                        'filiere_id' => $filiere->id,
                        'intitule' => $intitule,
                        'niveau' => $niveau !== '' ? $niveau : 'L1',
                        'batiment_ou_zone' => $zone,
                    ],
                );
                $classe->wasRecentlyCreated ? $created++ : $updated++;

                continue;
            }

            $errors[] = "Ligne {$line} ({$code}) : type_entite invalide « {$typeEntite} » (attendu classe ou salle).";
        }

        return new ImportReport(self::TYPE_CLASSES_SALLES, $created, $updated, $warnings, $errors);
    }

    private function normalizeHeader(string $header): string
    {
        $clean = preg_replace('/^\xEF\xBB\xBF/', '', $header) ?? $header;

        return strtolower(trim($clean));
    }

    /**
     * @return list<list<mixed>>
     */
    private function readCsvRows(string $filePath): array
    {
        $handle = fopen($filePath, 'rb');
        if ($handle === false) {
            throw new InvalidArgumentException('Impossible d’ouvrir le fichier CSV.');
        }

        $firstLine = fgets($handle);
        if ($firstLine === false) {
            fclose($handle);

            return [];
        }

        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
        rewind($handle);

        $rows = [];
        while (($data = fgetcsv($handle, 0, $delimiter, '"', '\\')) !== false) {
            $rows[] = $data;
        }
        fclose($handle);

        return $rows;
    }

    private const MAX_XLSX_ROWS = 5000;

    private const MAX_XLSX_UNCOMPRESSED_BYTES = 20 * 1024 * 1024;

    /**
     * @return list<list<mixed>>
     */
    private function readXlsxRows(string $filePath): array
    {
        // Protection zip-bomb (CWE-409) avant décompression OpenSpout
        $zip = new \ZipArchive;
        if ($zip->open($filePath) !== true) {
            throw new InvalidArgumentException('Archive .xlsx invalide ou corrompue.');
        }

        $totalSize = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            if ($stat !== false) {
                $totalSize += (int) $stat['size'];
                if ($totalSize > self::MAX_XLSX_UNCOMPRESSED_BYTES) {
                    $zip->close();
                    throw new InvalidArgumentException('Fichier .xlsx trop volumineux après décompression (limite : 20 Mo).');
                }
            }
        }
        $zip->close();

        $reader = new XlsxReader;
        $reader->open($filePath);
        $rows = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                if (count($rows) >= self::MAX_XLSX_ROWS) {
                    $reader->close();
                    throw new InvalidArgumentException('Nombre maximal de lignes dépassé (limite : 5 000 lignes).');
                }
                $rows[] = $row->toArray();
            }
            break;
        }
        $reader->close();

        return $rows;
    }
}
