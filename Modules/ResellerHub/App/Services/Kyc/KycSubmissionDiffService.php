<?php

declare(strict_types=1);

namespace Modules\ResellerHub\App\Services\Kyc;

use App\Models\CustomUserField;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Modules\ResellerHub\App\Models\ResellerKycSubmission;

/**
 * Builds a reviewer-facing, field-by-field comparison between a KYC submission
 * and an earlier submission of the SAME tenant.
 *
 * All lookups are explicitly scoped by tenant_id (and authorized through the
 * review gate) so a reviewer can never be tricked into reading another
 * tenant's KYC data through the `compare_with` query parameter.
 */
final class KycSubmissionDiffService
{
    /** @var array<string, true>|null Resolved once per request. */
    private ?array $identityFields = null;

    /**
     * Earlier submissions of the same tenant, newest first.
     * Only metadata is selected: payloads are loaded for the chosen comparison
     * target only, keeping the dropdown cheap even for long histories.
     *
     * @return Collection<int, ResellerKycSubmission>
     */
    public function history(ResellerKycSubmission $submission, int $limit = 12): Collection
    {
        /** @var Collection<int, ResellerKycSubmission> $history */

        $history = ResellerKycSubmission::query()
            ->select([
                'id', 'tenant_id', 'reseller_id', 'user_id', 'tier', 'status',
                'reviewed_at', 'rejection_reason', 'created_at',
            ])
            ->where('tenant_id', (int)$submission->tenant_id)
            ->where('id', '<', (int)$submission->id)
            ->latest('id')
            ->limit(max(1, min(25, $limit)))
            ->get();

        return $history;
    }

    /**
     * Resolve the submission to compare against.
     *
     * Default: the newest earlier submission of the SAME tier (that is the
     * rejected/replaced application a reviewer usually cares about), falling
     * back to the newest earlier submission of any tier.
     * A reviewer may explicitly pick another entry; invalid ids are ignored.
     */
    public function resolvePrevious(
        ResellerKycSubmission $submission,
        Collection            $history,
        ?int                  $requestedId,
    ): ?ResellerKycSubmission
    {
        if ($requestedId !== null && $requestedId > 0) {
            $picked = $history->firstWhere('id', $requestedId);
            if ($picked) {
                // Defense in depth: never compare across tenants/resellers.
                Gate::authorize('review', $picked);

                return $this->loadFull($picked);
            }
        }

        $default = $history->firstWhere('tier', (int)$submission->tier) ?? $history->first();
        if (!$default) {
            return null;
        }

        Gate::authorize('review', $default);

        return $this->loadFull($default);
    }

    private function loadFull(ResellerKycSubmission $submission): ResellerKycSubmission
    {
        /** @var ResellerKycSubmission $full */
        $full = ResellerKycSubmission::query()
            ->whereKey($submission->id)
            ->where('tenant_id', (int)$submission->tenant_id)
            ->with('user:id,name')
            ->firstOrFail();

        return $full;
    }

    /**
     * @param array<string, string> $fieldLabels
     *
     * @return array{
     *     previous: array<string, mixed>|null,
     *     fields: list<array<string, mixed>>,
     *     documents: list<array<string, mixed>>,
     *     summary: array<string, int>,
     *     hasChanges: bool,
     * }
     */
    public function compare(
        ResellerKycSubmission  $current,
        ?ResellerKycSubmission $previous,
        array                  $fieldLabels = [],
    ): array
    {
        $labels = $fieldLabels;
        $oldPayload = is_array($previous?->payload) ? $previous->payload : [];
        $newPayload = is_array($current->payload) ? $current->payload : [];

        $fields = [];
        $count = ['changed' => 0, 'added' => 0, 'removed' => 0, 'same' => 0];

        // Current order first (the order the tenant filled the form in), then
        // fields that existed only in the older submission.
        $keys = array_values(array_unique(array_merge(array_keys($newPayload), array_keys($oldPayload))));

        foreach ($keys as $key) {
            $key = (string)$key;
            $hasOld = array_key_exists($key, $oldPayload);
            $hasNew = array_key_exists($key, $newPayload);

            if (!$hasOld && !$hasNew) {
                continue;
            }

            $oldValue = $hasOld ? $oldPayload[$key] : null;
            $newValue = $hasNew ? $newPayload[$key] : null;

            $type = !$hasOld ? 'added'
                : (!$hasNew ? 'removed'
                    : ($this->normalize($key, $oldValue) === $this->normalize($key, $newValue) ? 'same' : 'changed'));

            $count[$type]++;
            $fields[] = [
                'key' => $key,
                'label' => CustomUserField::resolveLabel($key, $labels[$key] ?? null),
                'type' => $type,
                'old' => $hasOld ? $this->display($oldValue) : null,
                'new' => $hasNew ? $this->display($newValue) : null,
            ];
        }

        // A different submitter is material information for a reviewer.
        if ($previous && (int)$previous->user_id !== (int)$current->user_id) {
            $count['changed']++;
            $fields[] = [
                'key' => '__submitter',
                'label' => 'ارسال‌کننده',
                'type' => 'changed',
                'old' => (string)($previous->user?->name ?? '#' . $previous->user_id),
                'new' => (string)($current->user?->name ?? '#' . $current->user_id),
            ];
        }

        [$documents, $documentChanges] = $this->compareDocuments($labels, $previous, $current);

        return [
            'previous' => $previous ? [
                'id' => (int)$previous->id,
                'tier' => (int)$previous->tier,
                'status' => $previous->statusEnum()->value,
                'status_label' => $previous->statusEnum()->label(),
                'created_at' => $previous->created_at,
                'reviewed_at' => $previous->reviewed_at,
                'rejection_reason' => $previous->rejection_reason,
                'submitter' => (string)($previous->user?->name ?? '—'),
                'url' => route('reseller.kyc.show', $previous->id),
            ] : null,
            'fields' => $fields,
            'documents' => $documents,
            'summary' => $count + ['documents' => $documentChanges],
            'hasChanges' => ($count['changed'] + $count['added'] + $count['removed'] + $documentChanges) > 0,
        ];
    }

    /**
     * @param array<string, string> $labels
     *
     * @return array{0: list<array<string, mixed>>, 1: int}
     */
    private function compareDocuments(
        array                  $labels,
        ?ResellerKycSubmission $previous,
        ResellerKycSubmission  $current,
    ): array
    {
        $oldDocs = is_array($previous?->documents) ? $previous->documents : [];
        $newDocs = is_array($current->documents) ? $current->documents : [];

        $oldByField = [];
        foreach ($oldDocs as $index => $doc) {
            if (!is_array($doc)) {
                continue;
            }
            $field = (string)($doc['field'] ?? ('#' . ($index + 1)));
            $oldByField[$field] = $this->documentMeta($previous, $doc, (int)$index);
        }

        $newByField = [];
        foreach ($newDocs as $index => $doc) {
            if (!is_array($doc)) {
                continue;
            }
            $field = (string)($doc['field'] ?? ('#' . ($index + 1)));
            $newByField[$field] = $this->documentMeta($current, $doc, (int)$index);
        }

        $fields = array_values(array_unique(array_merge(array_keys($newByField), array_keys($oldByField))));
        $rows = [];
        $changes = 0;

        foreach ($fields as $field) {
            $old = $oldByField[$field] ?? null;
            $new = $newByField[$field] ?? null;

            $type = !$old ? 'added' : (!$new ? 'removed' : ($this->sameDocument($old, $new) ? 'same' : 'changed'));
            if ($type !== 'same') {
                $changes++;
            }

            $rows[] = [
                'label' => CustomUserField::resolveLabel($field, $labels[$field] ?? null),
                'type' => $type,
                'old' => $old,
                'new' => $new,
            ];
        }

        return [$rows, $changes];
    }

    /**
     * Only non-sensitive metadata is exposed; raw storage paths and hashes
     * never reach the view. Links still go through the authorized route.
     *
     * @param array<string, mixed> $doc
     *
     * @return array<string, mixed>
     */
    private function documentMeta(?ResellerKycSubmission $submission, array $doc, int $index): array
    {
        return [
            'name' => basename((string)($doc['original_name'] ?? 'فایل پیوست')),
            'mime' => (string)($doc['mime'] ?? ''),
            'size' => $this->humanSize((int)($doc['size'] ?? 0)),
            'sha256' => (string)($doc['sha256'] ?? ''),
            'url' => $submission
                ? route('reseller.kyc.document', [$submission->id, $index])
                : null,
        ];
    }

    /** @param array<string, mixed> $old
     * @param array<string, mixed> $new
     */
    private function sameDocument(array $old, array $new): bool
    {
        if ($old['sha256'] !== '' && $new['sha256'] !== '') {
            return hash_equals((string)$old['sha256'], (string)$new['sha256']);
        }

        return $old['size'] === $new['size'] && $old['mime'] === $new['mime'] && $old['name'] === $new['name'];
    }

    private function humanSize(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 1) . ' MB';
        }
        if ($bytes >= 1024) {
            return round($bytes / 1024, 1) . ' KB';
        }

        return $bytes . ' B';
    }

    /** Normalize for comparison only — the original value is what gets shown. */
    private function normalize(string $key, mixed $value): mixed
    {
        if (is_array($value)) {
            return array_map(fn($item) => $this->normalizeScalar($key, $item), array_values($value));
        }

        return $this->normalizeScalar($key, $value);
    }

    /**
     * Identity semantics come from the field definitions, not from literals in
     * this service. Explicit per-field metadata wins; the config list is only
     * a convention-based fallback for legacy fields without metadata.
     *
     * @return array<string, true>
     */
    private function identityFields(): array
    {
        if ($this->identityFields !== null) {
            return $this->identityFields;
        }

        $identity = [];
        foreach ((array)config('resellerhub.kyc_comparison.identity_field_names', []) as $name) {
            $identity[(string)$name] = true;
        }

        if (config('resellerhub.kyc_comparison.use_field_metadata', true)) {
            try {
                $fields = CustomUserField::withoutGlobalScopes()
                    ->forSubAccounts()
                    ->get(['field_name', 'category_group', 'meta']);

                foreach ($fields as $field) {
                    $meta = is_array($field->meta) ? $field->meta : [];
                    $explicit = ($meta['normalize_as'] ?? null) === 'identity'
                        || ($meta['identity'] ?? false) === true
                        || !empty($meta['normalize_digits']);

                    if ($explicit || $field->category_group === CustomUserField::CATEGORY_IDENTITY) {
                        $identity[(string)$field->field_name] = true;
                    }
                }
            } catch (\Throwable $e) {
                // Field metadata is optional; fall back to config conventions.
                Log::warning('[KYC diff] field metadata unavailable: ' . $e->getMessage());
            }
        }

        return $this->identityFields = $identity;
    }

    private function normalizeScalar(string $key, mixed $value): string
    {
        $value = trim((string)($value ?? ''));
        $value = strtr($value, [
            '۰' => '0', '٠' => '0', '۱' => '1', '١' => '1', '۲' => '2', '٢' => '2',
            '۳' => '3', '٣' => '3', '۴' => '4', '٤' => '4', '۵' => '5', '٥' => '5',
            '۶' => '6', '٦' => '6', '۷' => '7', '٧' => '7', '۸' => '8', '٨' => '8',
            '۹' => '9', '٩' => '9',
        ]);

        if (isset($this->identityFields()[$key])) {
            return (string)preg_replace('/[\s\-_]/u', '', $value);
        }

        return (string)preg_replace('/\s+/u', ' ', $value);
    }

    private function display(mixed $value): string
    {
        if (is_array($value)) {
            return implode('، ', array_map(
                fn($item) => is_array($item)
                    ? implode('، ', array_map('strval', $item))
                    : trim((string)$item),
                array_values($value),
            ));
        }

        return trim((string)($value ?? ''));
    }
}
