<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Models\OtpToken;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use App\Notifications\OtpCodeNotification;
use Exception;

class OtpService
{
    /**
     * Durée d'expiration des tokens OTP en minutes
     */
    private const TOKEN_EXPIRY_MINUTES = 10;

    /**
     * Nombre maximum de tentatives par token
     */
    private const MAX_ATTEMPTS = 3;

    /**
     * Génère et envoie un code OTP pour l'utilisateur
     *
     * @param User $user
     * @param string $type Type de token ('login', 'password_reset', etc.)
     * @return array
     * @throws Exception
     */
    public function generateAndSendOtp(User $user, string $type = 'login'): array
    {
        try {
            // Génère un nouveau token OTP
            $otpToken = OtpToken::createForUser(
                $user->id,
                $type,
                $user->email,
                self::TOKEN_EXPIRY_MINUTES
            );

            // Envoie le code par email (en production, utiliser SMS/email service)
            $this->sendOtpCode($user, $otpToken->token, $type);

            Log::info("OTP token generated for user {$user->id}", [
                'type' => $type,
                'user_id' => $user->id,
                'expires_at' => $otpToken->expires_at
            ]);

            return [
                'success' => true,
                'message' => 'Code OTP envoyé avec succès',
                'expires_in' => self::TOKEN_EXPIRY_MINUTES * 60, // secondes
                'token_id' => $otpToken->id // Pour debug, à retirer en prod
            ];

        } catch (Exception $e) {
            Log::error("Failed to generate OTP for user {$user->id}", [
                'error' => $e->getMessage(),
                'type' => $type
            ]);

            throw new Exception('Impossible de générer le code OTP. Veuillez réessayer.');
        }
    }

    /**
     * Valide un code OTP
     *
     * @param User $user
     * @param string $token
     * @param string $type
     * @return array
     * @throws Exception
     */
    public function validateOtp(User $user, string $token, string $type = 'login'): array
    {
        try {
            // Recherche le token valide
            $otpToken = OtpToken::findValidToken($token, $user->id, $type);

            if (!$otpToken) {
                // Incrémente les tentatives pour les tokens existants
                $existingTokens = OtpToken::where('user_id', $user->id)
                    ->where('type', $type)
                    ->where('used', false)
                    ->where('expires_at', '>', now())
                    ->get();

                foreach ($existingTokens as $existingToken) {
                    $existingToken->incrementAttempts();
                }

                Log::warning("Invalid OTP attempt for user {$user->id}", [
                    'type' => $type,
                    'ip' => request()->ip()
                ]);

                throw new Exception('Code OTP invalide ou expiré.');
            }

            // Marque le token comme utilisé
            $otpToken->markAsUsed();

            Log::info("OTP validated successfully for user {$user->id}", [
                'type' => $type,
                'token_id' => $otpToken->id
            ]);

            return [
                'success' => true,
                'message' => 'Code OTP validé avec succès',
                'user' => $user
            ];

        } catch (Exception $e) {
            Log::error("OTP validation failed for user {$user->id}", [
                'error' => $e->getMessage(),
                'type' => $type,
                'ip' => request()->ip()
            ]);

            throw $e;
        }
    }

    /**
     * Vérifie si un utilisateur peut recevoir un nouveau code OTP
     *
     * @param User $user
     * @param string $type
     * @return bool
     */
    public function canRequestNewOtp(User $user, string $type = 'login'): bool
    {
        $lastToken = OtpToken::where('user_id', $user->id)
            ->where('type', $type)
            ->where('created_at', '>', now()->subMinutes(1)) // Minimum 1 minute entre demandes
            ->first();

        return !$lastToken;
    }

    /**
     * Nettoie les tokens expirés (à appeler par un job programmé)
     *
     * @return int Nombre de tokens supprimés
     */
    public function cleanupExpiredTokens(): int
    {
        return OtpToken::cleanupExpiredTokens();
    }

    /**
     * Envoie le code OTP à l'utilisateur
     *
     * @param User $user
     * @param string $code
     * @param string $type
     */
    private function sendOtpCode(User $user, string $code, string $type): void
    {
        try {
            // En développement, on log le code
            if (app()->environment('local')) {
                Log::info("OTP Code for {$user->email}: {$code}");
            }

            // En production, envoyer par email/SMS
            // $user->notify(new OtpCodeNotification($code, $type));

            // Simulation d'envoi
            Log::info("OTP sent to {$user->email}", [
                'type' => $type,
                'code_length' => strlen($code)
            ]);

        } catch (Exception $e) {
            Log::error("Failed to send OTP code to user {$user->id}", [
                'error' => $e->getMessage(),
                'type' => $type
            ]);

            throw new Exception('Impossible d\'envoyer le code OTP. Veuillez contacter le support.');
        }
    }

    /**
     * Génère un code OTP sécurisé
     *
     * @return string
     */
    private function generateSecureCode(): string
    {
        return OtpToken::generateSecureToken();
    }

    /**
     * Vérifie la sécurité du code OTP (pas de patterns évidents)
     *
     * @param string $code
     * @return bool
     */
    private function isSecureCode(string $code): bool
    {
        // Évite les codes séquentiels (123456, 654321, etc.)
        if (preg_match('/^(123456|234567|345678|456789|567890|654321|765432|876543|987654|098765)$/i', $code)) {
            return false;
        }

        // Évite les codes répétés (111111, 222222, etc.)
        if (preg_match('/^(\d)\1{5}$/', $code)) {
            return false;
        }

        return true;
    }

    /**
     * Obtient les statistiques des tokens OTP pour monitoring
     *
     * @return array
     */
    public function getOtpStatistics(): array
    {
        return [
            'total_tokens' => OtpToken::count(),
            'valid_tokens' => OtpToken::valid()->count(),
            'expired_tokens' => OtpToken::expired()->count(),
            'used_tokens_today' => OtpToken::where('used', true)
                ->whereDate('updated_at', today())
                ->count(),
            'failed_attempts_today' => OtpToken::where('attempts', '>', 0)
                ->whereDate('updated_at', today())
                ->sum('attempts')
        ];
    }
}