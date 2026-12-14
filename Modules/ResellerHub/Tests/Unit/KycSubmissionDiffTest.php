<?php

declare(strict_types=1);

namespace Modules\ResellerHub\Tests\Unit;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Modules\ResellerHub\App\Enums\KycSubmissionStatus;
use Modules\ResellerHub\App\Models\ResellerKycSubmission;
use Modules\ResellerHub\App\Services\Kyc\KycSubmissionDiffService;
use Modules\ResellerHub\Tests\TestCase;
use Modules\ResellerHub\Tests\Unit\Concerns\UsesIsolatedDatabase;

class KycSubmissionDiffTest extends TestCase
{
    use UsesIsolatedDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bootIsolatedDatabase();
        $this->createUsersTable();
        $this->createPermissionTables();
        $this->createFieldsTable();
        $this->createSubmissionsTable();

        // These tests exercise the service/DB logic, not the role middleware.
        Auth::setUser(new User(['id' => 99, 'name' => 'بررسنده']));
        Gate::before(fn () => true);
    }

    protected function tearDown(): void
    {
        \Illuminate\Support\Facades\Facade::clearResolvedInstance('gate');
        Auth::forgetUser();
        $this->shutdownIsolatedDatabase();
        parent::tearDown();
    }

    private function createSubmissionsTable(): void
    {
        Schema::create('reseller_kyc_submissions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('reseller_id')->nullable();
            $table->unsignedBigInteger('user_id');
            $table->unsignedTinyInteger('tier');
            $table->string('status', 20)->default('pending');
            $table->json('payload')->nullable();
            $table->json('documents')->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
    }

    private function createFieldsTable(): void
    {
        Schema::create('custom_user_fields', function (Blueprint $table): void {
            $table->id();
            $table->string('entity_type')->default('sub_account');
            $table->string('field_name');
            $table->string('label')->nullable();
            $table->string('field_type')->nullable();
            $table->string('category_group')->nullable();
            $table->json('meta')->nullable();
            $table->unsignedTinyInteger('kyc_tier')->nullable();
            $table->timestamps();
        });
    }

    private function makeSubmission(array $attributes): ResellerKycSubmission
    {
        return ResellerKycSubmission::create(array_merge([
            'tenant_id' => 1,
            'reseller_id' => 5,
            'user_id' => 7,
            'tier' => 1,
            'status' => KycSubmissionStatus::Pending->value,
        ], $attributes));
    }

    public function test_it_reports_changed_added_and_removed_fields_with_persian_labels(): void
    {
        $old = $this->makeSubmission([
            'payload' => [
                'national_id' => '1234567890',
                'father_name' => 'علی',
            ],
        ]);
        $new = $this->makeSubmission([
            'payload' => [
                // Persian digits + separators: a genuinely different national code.
                'national_id' => '۱۲۳۴-۵۶۷ ۸۹۱',
                'email' => 'user@example.com',
            ],
        ]);

        $result = app(KycSubmissionDiffService::class)->compare($new, $old, [
            'national_id' => 'کد ملی',
            'father_name' => 'نام پدر',
            'email' => 'ایمیل',
        ]);

        $rows = collect($result['fields'])->keyBy('key');
        $this->assertSame('changed', $rows['national_id']['type']);
        $this->assertSame('1234567890', $rows['national_id']['old']);
        $this->assertSame('۱۲۳۴-۵۶۷ ۸۹۱', $rows['national_id']['new']);
        $this->assertSame('added', $rows['email']['type']);
        $this->assertSame('removed', $rows['father_name']['type']);
        $this->assertSame('کد ملی', $rows['national_id']['label']);
        $this->assertTrue($result['hasChanges']);
        $this->assertSame(1, $result['summary']['changed']);
        $this->assertSame(1, $result['summary']['added']);
        $this->assertSame(1, $result['summary']['removed']);
    }

    public function test_formatting_only_differences_are_not_reported_as_changes(): void
    {
        $old = $this->makeSubmission(['payload' => ['national_id' => '001-234 5678', 'mobile' => '09123456789']]);
        $new = $this->makeSubmission(['payload' => ['national_id' => '۰۰۱۲۳۴۵۶۷۸', 'mobile' => '۰۹۱۲ ۳۴۵ ۶۷۸۹']]);

        $result = app(KycSubmissionDiffService::class)->compare($new, $old);

        $this->assertSame('same', collect($result['fields'])->firstWhere('key', 'national_id')['type']);
        $this->assertSame('same', collect($result['fields'])->firstWhere('key', 'mobile')['type']);
        $this->assertFalse($result['hasChanges']);
    }

    public function test_replaced_document_is_detected_by_hash_and_identical_one_is_not(): void
    {
        $old = $this->makeSubmission([
            'payload' => ['national_id' => '1234567890'],
            'documents' => [
                ['field' => 'national_card', 'original_name' => 'old.jpg', 'mime' => 'image/jpeg', 'size' => 1000, 'sha256' => 'aaa'],
            ],
        ]);
        $new = $this->makeSubmission([
            'payload' => ['national_id' => '1234567890'],
            'documents' => [
                ['field' => 'national_card', 'original_name' => 'new.jpg', 'mime' => 'image/jpeg', 'size' => 2000, 'sha256' => 'bbb'],
                ['field' => 'selfie_video', 'original_name' => 'video.mp4', 'mime' => 'video/mp4', 'size' => 3000, 'sha256' => 'ccc'],
            ],
        ]);

        $result = app(KycSubmissionDiffService::class)->compare($new, $old, [
            'national_card' => 'کارت ملی',
            'selfie_video' => 'ویدیو سلفی',
        ]);
        $docs = collect($result['documents'])->keyBy('label');

        $this->assertSame('changed', $docs['کارت ملی']['type']);
        $this->assertSame('added', $docs['ویدیو سلفی']['type']);
        $this->assertSame(2, $result['summary']['documents']);
        $this->assertStringNotContainsString('storage/', json_encode($result['documents']));

        $same = $this->makeSubmission([
            'payload' => ['national_id' => '1234567890'],
            'documents' => [
                ['field' => 'national_card', 'original_name' => 'old.jpg', 'mime' => 'image/jpeg', 'size' => 1000, 'sha256' => 'aaa'],
            ],
        ]);
        $identical = app(KycSubmissionDiffService::class)->compare($same, $old);
        $this->assertSame('same', $identical['documents'][0]['type']);
        $this->assertSame(0, $identical['summary']['documents']);
    }

    public function test_identity_semantics_and_labels_come_from_field_definitions(): void
    {
        \App\Models\CustomUserField::create([
            'entity_type' => 'sub_account',
            'field_name' => 'reseller_defined_id',
            'label' => 'شناسه تعریف‌شده توسط نماینده',
            'category_group' => 'general',
            'meta' => ['normalize_as' => 'identity'],
        ]);
        \App\Models\CustomUserField::create([
            'entity_type' => 'sub_account',
            'field_name' => 'category_identity',
            'label' => 'شناسه هویتی',
            'category_group' => \App\Models\CustomUserField::CATEGORY_IDENTITY,
        ]);

        $old = $this->makeSubmission([
            'payload' => [
                'reseller_defined_id' => '001-234 5678',
                'category_identity' => 'AAAA-BB',
            ],
        ]);
        $new = $this->makeSubmission([
            'payload' => [
                'reseller_defined_id' => '۰۰۱۲۳۴۵۶۷۸',
                'category_identity' => 'AAAABB',
            ],
        ]);

        $result = app(KycSubmissionDiffService::class)->compare($new, $old, [
            'reseller_defined_id' => 'شناسه تعریف‌شده توسط نماینده',
            'category_identity' => 'شناسه هویتی',
        ]);

        $this->assertSame('same', collect($result['fields'])->firstWhere('key', 'reseller_defined_id')['type']);
        $this->assertSame('same', collect($result['fields'])->firstWhere('key', 'category_identity')['type']);
        $this->assertFalse($result['hasChanges']);
        $this->assertSame(
            'شناسه تعریف‌شده توسط نماینده',
            collect($result['fields'])->firstWhere('key', 'reseller_defined_id')['label']
        );

        // A field deleted from the definition still gets a Persian label via the
        // framework attribute translations, not a hardcoded map in the service.
        $deleted = $this->makeSubmission(['payload' => ['national_id' => '123']]);
        $after = $this->makeSubmission(['payload' => ['national_id' => '456']]);
        $translated = app(KycSubmissionDiffService::class)->compare($after, $deleted);
        $this->assertSame('کد ملی', $translated['fields'][0]['label']);
    }

    public function test_history_and_comparison_target_never_cross_tenant_boundaries(): void
    {
        $foreign = $this->makeSubmission([
            'tenant_id' => 2,
            'reseller_id' => 99,
            'payload' => ['national_id' => '9999999999', 'secret' => 'foreign'],
        ]);
        $older = $this->makeSubmission(['payload' => ['national_id' => '1111111111']]);
        $newer = $this->makeSubmission(['payload' => ['national_id' => '2222222222']]);
        $current = $this->makeSubmission(['payload' => ['national_id' => '3333333333']]);

        $service = app(KycSubmissionDiffService::class);
        $history = $service->history($current);

        $this->assertTrue($history->contains('id', $older->id));
        $this->assertTrue($history->contains('id', $newer->id));
        $this->assertFalse($history->contains('id', $foreign->id));

        // Default = latest earlier submission of the SAME tier.
        $this->assertSame($newer->id, $service->resolvePrevious($current, $history, null)->id);

        // A forged id from another tenant falls back instead of leaking data.
        $this->assertSame($newer->id, $service->resolvePrevious($current, $history, (int) $foreign->id)->id);

        // An explicitly chosen, in-tenant submission is respected.
        $this->assertSame($older->id, $service->resolvePrevious($current, $history, (int) $older->id)->id);
    }
}
