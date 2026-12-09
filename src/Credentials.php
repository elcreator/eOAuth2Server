<?php

declare(strict_types=1);

namespace EvolutionCMS\eOpenAuthServer;

use Illuminate\Support\Facades\DB;

final class Credentials
{
    private const TABLE = 'eoas_credentials';

    public function code(array $grant, string $redirect, string $challenge): string
    {
        return $this->persist('code', $grant + [
            'family' => bin2hex(random_bytes(32)),
            'redirect_uri' => $redirect,
            'challenge' => $challenge,
        ], 300);
    }

    public function exchange(string $kind, string $secret, string $client, ?string $resource, ?string $redirect, ?string $verifier): array
    {
        $result = DB::transaction(function () use ($kind, $secret, $client, $resource, $redirect, $verifier): ?array {
            $digest = hash('sha256', $secret);
            $row = $this->lockFamilyFor($digest);
            if (!$row || $row->kind !== $kind || !hash_equals($row->client_id, $client)) {
                return null;
            }
            if (($kind === 'code' && $resource === null) || ($resource !== null && $resource !== $row->resource)) {
                throw new OAuthError('invalid_target');
            }
            if ($kind === 'code' && ($row->redirect_uri !== $redirect || !self::verifies($row->challenge, $verifier))) {
                return null;
            }
            if ($row->revoked_at !== null || $row->expires_at <= time()) {
                return null;
            }
            if ($row->used_at !== null) {
                $this->revokeFamily($row->family);

                return null;
            }

            $claimed = DB::table(self::TABLE)->where('digest', $digest)->whereNull('used_at')->whereNull('revoked_at')
                ->update(['used_at' => time()]);
            if ($claimed !== 1) {
                $this->revokeFamily($row->family);

                return null;
            }

            $grant = (array)$row;
            $grant = array_intersect_key($grant, array_flip(['family', 'client_id', 'user_id', 'resource', 'scopes']));

            return [
                'token_type' => 'Bearer',
                'access_token' => $this->persist('access', $grant, 3600),
                'expires_in' => 3600,
                'refresh_token' => $this->persist('refresh', $grant, 2592000),
                'scope' => $grant['scopes'],
            ];
        }, 3);

        return $result ?? throw new OAuthError('invalid_grant');
    }

    public function access(string $secret, string $resource): ?object
    {
        return DB::table(self::TABLE)->where('digest', hash('sha256', $secret))->where('kind', 'access')
            ->where('resource', $resource)->whereNull('revoked_at')->where('expires_at', '>', time())->first();
    }

    public function revoke(string $secret, string $client): void
    {
        DB::transaction(function () use ($secret, $client): void {
            $row = $this->lockFamilyFor(hash('sha256', $secret));
            if ($row && hash_equals($row->client_id, $client)) {
                if ($row->kind === 'refresh') {
                    $this->revokeFamily($row->family);
                } elseif ($row->kind === 'access') {
                    DB::table(self::TABLE)->where('digest', $row->digest)->whereNull('revoked_at')->update(['revoked_at' => time()]);
                }
            }
        }, 3);
    }

    public static function verifies(string $challenge, ?string $verifier): bool
    {
        return $verifier !== null && preg_match('~^[A-Za-z0-9._\~-]{43,128}$~D', $verifier)
            && hash_equals($challenge, rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='));
    }

    private function revokeFamily(string $family): void
    {
        DB::table(self::TABLE)->where('family', $family)->whereNull('revoked_at')->update(['revoked_at' => time()]);
    }

    private function lockFamilyFor(string $digest): ?object
    {
        $family = DB::table(self::TABLE)->where('digest', $digest)->value('family');
        if ($family === null) {
            return null;
        }

        // Refresh and revocation serialize on the original code row.
        $root = DB::table(self::TABLE)->where('family', $family)->where('kind', 'code')->lockForUpdate()->first();

        return $root === null ? null : DB::table(self::TABLE)->where('digest', $digest)->lockForUpdate()->first();
    }

    private function persist(string $kind, array $values, int $ttl): string
    {
        $secret = 'eoas_' . bin2hex(random_bytes(32));
        DB::table(self::TABLE)->insert($values + [
            'digest' => hash('sha256', $secret),
            'kind' => $kind,
            'expires_at' => time() + $ttl,
        ]);

        return $secret;
    }
}
