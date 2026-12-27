<?php

/**
 * Reads the latest contract-signing OTP code for local E2E runs.
 *
 * Production no longer stores the plaintext OTP in sms_messages; in local /
 * testing environments ContractSigningService caches a short-lived preview
 * value for E2E automation. Usage: php read-contract-otp.php <contract_id>
 */

require __DIR__ . '/../../../vendor/autoload.php';

$app = require_once __DIR__ . '/../../../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

$contractId = (int) ($argv[1] ?? 0);

$cached = Cache::get("contract-signing-otp-preview:{$contractId}");
if (is_string($cached) && preg_match('/^\d{4,8}$/', $cached)) {
    echo $cached;
    exit(0);
}

// Legacy fallback: older messages may still contain the plaintext code.
$row = DB::table('sms_messages')
    ->where('type', 'otp')
    ->where('related_id', $contractId)
    ->where('related_type', 'like', '%Contract%')
    ->orderByDesc('id')
    ->first();

if (! $row) {
    fwrite(STDERR, "No OTP SMS found for contract {$contractId}\n");
    exit(1);
}

if (! preg_match('/(\d{4,8})\s*$/u', (string) $row->message, $m)) {
    fwrite(STDERR, "Could not extract OTP code from SMS #{$row->id} (OTP is redacted and no local preview cache exists).\n");
    exit(1);
}

echo $m[1];
