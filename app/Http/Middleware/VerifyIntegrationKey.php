<?php

namespace App\Http\Middleware;

use App\Models\IntegrationPartner;
use Closure;
use Illuminate\Http\Request;

class VerifyIntegrationKey
{
    public function handle(Request $request, Closure $next)
    {
        $provided = trim((string) $request->header('X-Integration-Key'));

        if ($provided === '') {
            return response()->json(['message' => 'Invalid integration credentials.'], 401);
        }

        $hash = hash('sha256', $provided);
        $partner = IntegrationPartner::where('api_key_hash', $hash)->first();

        if ($partner) {
            if (!$partner->is_active) {
                return response()->json(['message' => 'Integration partner is disabled.'], 403);
            }

            $partner->forceFill(['last_connected_at' => now()])->save();
            $request->attributes->set('integration_partner', $partner);

            return $next($request);
        }

        // Keep the current PenjualanApp secret valid during migration.
        $legacySecret = (string) config('services.stock_integration.shared_secret');
        if ($legacySecret !== '' && hash_equals($legacySecret, $provided)) {
            return $next($request);
        }

        return response()->json(['message' => 'Invalid integration credentials.'], 401);
    }
}
