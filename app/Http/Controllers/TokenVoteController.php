<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Affectation;
use App\Models\AnneeAcademique;
use App\Models\Campagne;
use App\Models\EmargementJeton;
use App\Models\Question;
use App\Services\AnonymizationVoteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Interface minimale 100 % anonyme /evaluer (jetons jetables de campagne).
 * Zéro IP, zéro User-Agent, zéro compte, zéro audit_logs.
 */
class TokenVoteController extends Controller
{
    private const SESSION_KEY = 'iter_eval_token_code';

    public function __construct(
        private readonly AnonymizationVoteService $voteService,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        if ($request->session()->has(self::SESSION_KEY)) {
            return redirect()->route('evaluer.tableau');
        }

        $anneeCourante = Schema::hasTable('annees_academiques')
            ? (AnneeAcademique::courante()->value('libelle') ?? '2026–2027')
            : '2026–2027';
        if (Schema::hasTable('campagnes')) {
            Campagne::cloturerCampagnesExpirees();
        }
        $campagnesOuvertesCount = Schema::hasTable('campagnes')
            ? Campagne::where('statut', Campagne::STATUT_OUVERTE)->count()
            : 0;

        // Le code QR est transmis via fragment #code= (lu côté client, jamais en query string GET)
        return view('evaluer.index', [
            'prefillCode' => '',
            'anneeCourante' => $anneeCourante,
            'campagnesOuvertesCount' => $campagnesOuvertesCount,
        ]);
    }

    public function verifier(Request $request): RedirectResponse|JsonResponse
    {
        try {
            $validated = $request->validate([
                'code' => ['required', 'string', 'min:6', 'max:20'],
            ], [
                'code.required' => 'Veuillez saisir le code inscrit sur votre coupon.',
                'code.min' => 'Le code saisi est trop court. Un coupon ITER comporte 8 caractères (ex. ABCD-2345).',
                'code.max' => 'Le code saisi est trop long. Vérifiez les caractères de votre coupon.',
            ]);

            $this->voteService->verifierJeton($validated['code']);
            $request->session()->put(self::SESSION_KEY, $validated['code']);
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $firstMessage = (string) ($errors['code'][0] ?? collect($errors)->flatten()->first() ?? 'Code de coupon invalide.');
            $title = $this->resolveCouponErrorTitle($firstMessage);

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'title' => $title,
                    'message' => $firstMessage,
                    'errors' => $errors,
                ], 422);
            }

            return redirect()->route('evaluer.index')
                ->withErrors($errors)
                ->withInput($request->only('code'))
                ->with('coupon_error_title', $title);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'redirect' => route('evaluer.tableau'),
            ]);
        }

        return redirect()->route('evaluer.tableau');
    }

    public function tableau(Request $request): View|RedirectResponse
    {
        $status = $this->resolveStatusOrRedirect($request);
        if ($status instanceof RedirectResponse) {
            return $status;
        }

        return view('evaluer.tableau', [
            'status' => $status,
        ]);
    }

    public function showEcueForm(Request $request, Affectation $affectation): View|RedirectResponse
    {
        $status = $this->resolveStatusOrRedirect($request);
        if ($status instanceof RedirectResponse) {
            return $status;
        }

        $entry = $status['affectations']->first(fn (array $item): bool => $item['affectation']->id === $affectation->id);

        if ($entry === null) {
            return redirect()->route('evaluer.tableau')
                ->withErrors(['code' => 'Cet enseignement ne fait pas partie des cours ouverts pour votre classe.']);
        }

        if ($entry['deja_evalue']) {
            return redirect()->route('evaluer.tableau')
                ->with('info', 'Cet enseignement a déjà été évalué avec ce coupon.');
        }

        if (! empty($entry['quota_atteint'])) {
            return redirect()->route('evaluer.tableau')
                ->with('info', 'L’effectif maximal de réponses attendu pour votre classe est déjà atteint sur cet enseignement.');
        }

        $affectation->loadMissing(['ecue.ue', 'enseignant', 'salle', 'classe']);
        $questions = Question::voletEcue($affectation->ecue->requiertBlocTp())->get();

        return view('evaluer.formulaire', [
            'typeVolet' => EmargementJeton::VOLET_ECUE,
            'campagne' => $status['campagne'],
            'classe' => $status['classe'],
            'affectation' => $affectation,
            'questionsLikert' => $questions->where('type_reponse', Question::TYPE_LIKERT)->values(),
            'questionsOuvertes' => $questions->where('type_reponse', Question::TYPE_OUVERTE)->values(),
            'submitUrl' => route('evaluer.ecue.submit', $affectation),
            'storageKey' => "utt_iter_draft_{$status['campagne']->id}_ecue_{$affectation->id}",
        ]);
    }

    public function submitEcue(Request $request, Affectation $affectation): RedirectResponse
    {
        $code = (string) $request->session()->get(self::SESSION_KEY, '');
        if ($code === '') {
            return redirect()->route('evaluer.index');
        }

        try {
            $validated = $request->validate([
                'q' => ['nullable', 'array'],
                'q.*' => ['nullable', 'string', 'in:1,2,3,4,na'],
                't' => ['nullable', 'array'],
                't.*' => ['nullable', 'string', 'max:2000'],
                'duration_seconds' => ['nullable', 'integer', 'min:0', 'max:86400'],
            ]);

            $result = $this->voteService->soumettreVote(
                rawCode: $code,
                typeVolet: EmargementJeton::VOLET_ECUE,
                affectationId: $affectation->id,
                reponsesNumeriques: $validated['q'] ?? [],
                reponsesTextes: $validated['t'] ?? [],
                durationSeconds: (int) ($validated['duration_seconds'] ?? 60),
            );
        } catch (ValidationException $e) {
            if (array_key_exists('code', $e->errors())) {
                $request->session()->forget(self::SESSION_KEY);
                $msg = (string) ($e->errors()['code'][0] ?? '');

                return redirect()->route('evaluer.index')
                    ->withErrors($e->errors())
                    ->with('coupon_error_title', $this->resolveCouponErrorTitle($msg));
            }

            if (array_key_exists('quota', $e->errors())) {
                return redirect()->route('evaluer.tableau')->withErrors($e->errors());
            }

            return redirect()->route('evaluer.ecue.form', $affectation)
                ->withErrors($e->errors())
                ->withInput();
        }

        $purgeKey = "utt_iter_draft_{$result['campagne_id']}_ecue_{$affectation->id}";

        if ($result['jeton_epuise']) {
            $request->session()->forget(self::SESSION_KEY);

            return redirect()->route('evaluer.merci')
                ->with('purge_storage_key', $purgeKey)
                ->with('jeton_epuise', true);
        }

        return redirect()->route('evaluer.tableau')
            ->with('success', 'Merci : votre évaluation anonyme a été enregistrée.')
            ->with('purge_storage_key', $purgeKey);
    }

    public function showSemestrielForm(Request $request): View|RedirectResponse
    {
        $status = $this->resolveStatusOrRedirect($request);
        if ($status instanceof RedirectResponse) {
            return $status;
        }

        if (! $status['volet_semestriel_ouvert']) {
            return redirect()->route('evaluer.tableau')
                ->withErrors(['code' => 'Le volet Organisation & Infrastructures n’est pas activé pour cette campagne.']);
        }

        if ($status['volet_semestriel_evalue']) {
            return redirect()->route('evaluer.tableau')
                ->with('info', 'Le volet Organisation & Infrastructures a déjà été soumis avec ce coupon.');
        }

        if (! empty($status['volet_semestriel_quota_atteint'])) {
            return redirect()->route('evaluer.tableau')
                ->with('info', 'L’effectif maximal de réponses attendu pour votre classe est déjà atteint sur ce volet.');
        }

        $questions = Question::voletSemestriel()->get();

        return view('evaluer.formulaire', [
            'typeVolet' => EmargementJeton::VOLET_SEMESTRIEL,
            'campagne' => $status['campagne'],
            'classe' => $status['classe'],
            'affectation' => null,
            'questionsLikert' => $questions->where('type_reponse', Question::TYPE_LIKERT)->values(),
            'questionsOuvertes' => $questions->where('type_reponse', Question::TYPE_OUVERTE)->values(),
            'submitUrl' => route('evaluer.semestriel.submit'),
            'storageKey' => "utt_iter_draft_{$status['campagne']->id}_semestriel",
        ]);
    }

    public function submitSemestriel(Request $request): RedirectResponse
    {
        $code = (string) $request->session()->get(self::SESSION_KEY, '');
        if ($code === '') {
            return redirect()->route('evaluer.index');
        }

        try {
            $validated = $request->validate([
                'q' => ['nullable', 'array'],
                'q.*' => ['nullable', 'string', 'in:1,2,3,4,na'],
                't' => ['nullable', 'array'],
                't.*' => ['nullable', 'string', 'max:2000'],
                'duration_seconds' => ['nullable', 'integer', 'min:0', 'max:86400'],
            ]);

            $result = $this->voteService->soumettreVote(
                rawCode: $code,
                typeVolet: EmargementJeton::VOLET_SEMESTRIEL,
                affectationId: null,
                reponsesNumeriques: $validated['q'] ?? [],
                reponsesTextes: $validated['t'] ?? [],
                durationSeconds: (int) ($validated['duration_seconds'] ?? 60),
            );
        } catch (ValidationException $e) {
            if (array_key_exists('code', $e->errors())) {
                $request->session()->forget(self::SESSION_KEY);
                $msg = (string) ($e->errors()['code'][0] ?? '');

                return redirect()->route('evaluer.index')
                    ->withErrors($e->errors())
                    ->with('coupon_error_title', $this->resolveCouponErrorTitle($msg));
            }

            if (array_key_exists('quota', $e->errors())) {
                return redirect()->route('evaluer.tableau')->withErrors($e->errors());
            }

            return redirect()->route('evaluer.semestriel.form')
                ->withErrors($e->errors())
                ->withInput();
        }

        $purgeKey = "utt_iter_draft_{$result['campagne_id']}_semestriel";

        if ($result['jeton_epuise']) {
            $request->session()->forget(self::SESSION_KEY);

            return redirect()->route('evaluer.merci')
                ->with('purge_storage_key', $purgeKey)
                ->with('jeton_epuise', true);
        }

        return redirect()->route('evaluer.tableau')
            ->with('success', 'Merci : votre retour Organisation & Infrastructures a été enregistré.')
            ->with('purge_storage_key', $purgeKey);
    }

    public function merci(): View
    {
        return view('evaluer.merci');
    }

    public function quitter(Request $request): RedirectResponse
    {
        $request->session()->forget(self::SESSION_KEY);

        return redirect()->route('evaluer.index');
    }

    public function charte(Request $request): View
    {
        return view('evaluer.charte', [
            'hasActiveToken' => $request->session()->has(self::SESSION_KEY),
        ]);
    }

    private function resolveCouponErrorTitle(string $message): string
    {
        $lower = mb_strtolower($message);

        if (str_contains($lower, 'quota') || str_contains($lower, 'effectif')) {
            return 'Effectif de la classe atteint';
        }

        if (str_contains($lower, 'épuisé') || str_contains($lower, 'utilisé')) {
            return 'Coupon déjà utilisé';
        }

        if (str_contains($lower, 'clôturée') || str_contains($lower, 'pas encore ouverte')) {
            return 'Campagne fermée ou non ouverte';
        }

        if (str_contains($lower, 'n’existe pas') || str_contains($lower, 'introuvable') || str_contains($lower, 'aucune campagne')) {
            return 'Coupon introuvable';
        }

        if (str_contains($lower, 'dépasse') || str_contains($lower, 'trop long')) {
            return 'Code de coupon trop long';
        }

        return 'Code de coupon incomplet';
    }

    /**
     * @return array<string, mixed>|RedirectResponse
     */
    private function resolveStatusOrRedirect(Request $request): array|RedirectResponse
    {
        $code = (string) $request->session()->get(self::SESSION_KEY, '');
        if ($code === '') {
            return redirect()->route('evaluer.index');
        }

        try {
            return $this->voteService->verifierJeton($code);
        } catch (ValidationException $e) {
            $request->session()->forget(self::SESSION_KEY);
            $msg = (string) ($e->errors()['code'][0] ?? '');

            return redirect()->route('evaluer.index')
                ->withErrors($e->errors())
                ->with('coupon_error_title', $this->resolveCouponErrorTitle($msg));
        }
    }
}
