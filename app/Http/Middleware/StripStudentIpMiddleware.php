<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\JetonEvaluation;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Protection globale HTTP & ARTCI (Loi n° 2013-450) :
 * - Enregistré en middleware global précoce (avant StartSession et sur 404).
 * - Sur /evaluer*, neutralise IP réelle, en-têtes proxy et User-Agent.
 * - Pose les en-têtes HTTP de sécurité sur toutes les réponses.
 */
class StripStudentIpMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $isEvaluer = $request->is('evaluer', 'evaluer/*');

        if ($isEvaluer) {
            // Seau réseau pseudonymisé à clé horaire tournante HKDF (zéro IP brute transmise ou stockée ;
            // protégé contre une éventuelle double exécution après écrasement de REMOTE_ADDR).
            if (! $request->attributes->has('ephemeral_rl_bucket')) {
                $hourlyKey = hash_hkdf('sha256', JetonEvaluation::resolveTokenPepper(), 32, 'utt-ephemeral-rl-'.now()->format('Y-m-d-H'));
                $netBucket = substr(hash_hmac('sha256', (string) $request->server->get('REMOTE_ADDR', '0.0.0.0'), $hourlyKey), 0, 16);
                $request->attributes->set('ephemeral_rl_bucket', $netBucket);
            }

            $request->server->set('REMOTE_ADDR', '0.0.0.0');
            foreach ([
                'HTTP_USER_AGENT',
                'HTTP_X_FORWARDED_FOR',
                'HTTP_X_REAL_IP',
                'HTTP_CLIENT_IP',
                'HTTP_FORWARDED',
                'HTTP_CF_CONNECTING_IP',
                'HTTP_TRUE_CLIENT_IP',
                'HTTP_X_ORIGINATING_IP',
                'HTTP_X_CLUSTER_CLIENT_IP',
            ] as $serverKey) {
                $request->server->remove($serverKey);
            }

            foreach ([
                'User-Agent',
                'X-Forwarded-For',
                'X-Real-IP',
                'Client-IP',
                'Forwarded',
                'CF-Connecting-IP',
                'True-Client-IP',
                'X-Originating-IP',
                'X-Cluster-Client-IP',
            ] as $headerKey) {
                $request->headers->remove($headerKey);
            }
        }

        $response = $next($request);
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', $isEvaluer ? 'no-referrer' : 'same-origin');
        $response->headers->set(
            'Content-Security-Policy',
            "default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'self'"
        );

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        if ($isEvaluer) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
