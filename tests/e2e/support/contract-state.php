<?php

/**
 * Returns the latest contract of a tenant as JSON for E2E assertions.
 * Usage: php contract-state.php <tenant_id>
 */

require __DIR__ . '/../../../vendor/autoload.php';

$app = require_once __DIR__ . '/../../../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

$tenantId = (int) ($argv[1] ?? 0);

$contract = DB::table('contracts')
    ->where('tenant_id', $tenantId)
    ->orderByDesc('id')
    ->first();

if (! $contract) {
    echo json_encode(['contract' => null], JSON_UNESCAPED_UNICODE);
    exit(0);
}

$meta = json_decode((string) ($contract->meta ?? 'null'), true);

$logs = DB::table('contract_signature_logs')
    ->where('contract_id', $contract->id)
    ->orderBy('id')
    ->pluck('event_type')
    ->all();

$otpVerified = DB::table('contract_signature_otps')
    ->where('contract_id', $contract->id)
    ->whereNotNull('verified_at')
    ->exists();

$submission = DB::table('reseller_kyc_submissions')
    ->where('tenant_id', $tenantId)
    ->where('tier', 3)
    ->orderByDesc('id')
    ->first();

echo json_encode([
    'contract' => [
        'id' => (int) $contract->id,
        'contract_number' => $contract->contract_number,
        'status' => $contract->status,
        'template_id' => (int) $contract->template_id,
        'signed_at' => $contract->signed_at,
        'tenant_id' => (int) $contract->tenant_id,
        'user_id' => (int) $contract->user_id,
        'meta' => $meta,
        'has_signature_file' => ! empty($meta['signature_path']) && \Illuminate\Support\Facades\Storage::disk('local')->exists((string) $meta['signature_path']),
    ],
    'logs' => $logs,
    'otp_verified' => $otpVerified,
    'submission' => $submission ? [
        'id' => (int) $submission->id,
        'tier' => (int) $submission->tier,
        'status' => $submission->status,
        'contract_id' => $submission->contract_id !== null ? (int) $submission->contract_id : null,
    ] : null,
], JSON_UNESCAPED_UNICODE);
