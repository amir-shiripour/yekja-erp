<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantManager;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Modules\ContractForge\App\Livewire\UserContractsPanel;
use Modules\ContractForge\App\Models\Contract;
use Modules\ContractForge\App\Models\ContractRule;
use Modules\ContractForge\App\Models\ContractTemplate;
use Modules\ResellerHub\App\Models\Reseller;
use Modules\ResellerHub\App\Models\ResellerSubAccount;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * End-to-end HTTP + Livewire coverage for contracts issued manually or by
 * automatic rules (group) for several reseller sub-accounts:
 *  - each sub-account's own workspace user sees its contract,
 *  - signs with all three methods (checkbox + hand signature + OTP),
 *  - opens the PDF in a new tab (link target=_blank + real PDF response),
 *  - prints the contract (print page + window.print()).
 *
 * Run against the migrated test DB: DB_DATABASE=crm_testing_cf.
 */
class SubAccountContractAccessAndSigningHttpTest extends TestCase
{
    use DatabaseTransactions;

    private function makeUser(string $name, ?int $tenantId = null, ?string $mobile = null): User
    {
        return User::create([
            'name' => $name,
            'email' => 'sub-http-' . uniqid() . '@example.test',
            'mobile' => $mobile ?? ('09' . random_int(100000000, 999999999)),
            'password' => Hash::make('Secret123456!'),
            'tenant_id' => $tenantId,
        ]);
    }

    private function makeRole(string $name, string $displayName): Role
    {
        return Role::firstOrCreate(
            ['name' => $name, 'guard_name' => 'web'],
            ['display_name' => $displayName]
        );
    }

    private function givePermissions(User $user, array $permissions): void
    {
        foreach ($permissions as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $user->givePermissionTo($permissions);
    }

    private function prepareSmsForOtp(): void
    {
        foreach ([
            ['slug' => 'sms', 'name' => 'Sms'],
            ['slug' => 'resellerhub', 'name' => 'ResellerHub'],
            ['slug' => 'contractforge', 'name' => 'ContractForge'],
        ] as $module) {
            DB::table('modules')->updateOrInsert(
                ['slug' => $module['slug']],
                [
                    'name' => $module['name'],
                    'version' => '1.0.0',
                    'active' => 1,
                    'installed' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        DB::table('sms_gateway_settings')->updateOrInsert(
            ['tenant_id' => null, 'user_id' => null],
            [
                'driver' => 'null',
                'sender' => null,
                'config' => json_encode(['debug' => true]),
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }

    private function makeTemplate(string $entityType = 'sub_account'): ContractTemplate
    {
        return ContractTemplate::create([
            'name' => 'قالب قرارداد HTTP ' . $entityType,
            'entity_type' => $entityType,
            'purpose' => 'general',
            'tenant_id' => null,
            'reseller_id' => null,
            'is_active' => true,
            'blocks' => [
                ['type' => 'header', 'title' => 'قرارداد زیرمجموعه {sub_account_name}', 'align' => 'center'],
                ['type' => 'text', 'content' => 'نام زیرمجموعه: {sub_account_name} / موبایل: {sub_account_mobile}', 'align' => 'justify'],
            ],
            'signing_config' => [
                'steps_order' => ['checkbox', 'hand_signature', 'otp'],
                'checkbox_enabled' => true,
                'checkbox_required' => true,
                'checkbox_text' => 'کلیه مفاد این قرارداد را مطالعه کرده و می‌پذیرم.',
                'require_scroll' => false,
                'hand_enabled' => true,
                'hand_required' => true,
                'hand_embed_in_pdf' => true,
                'otp_enabled' => true,
                'otp_required' => true,
                'otp_length' => 5,
                'otp_ttl' => 5,
                'otp_cooldown' => 15,
                'otp_max_resends' => 5,
                'otp_max_attempts' => 5,
            ],
        ]);
    }

    private function makeResellerOwner(): array
    {
        $owner = $this->makeUser('نماینده تست قرارداد');
        $owner->assignRole($this->makeRole('reseller', 'نماینده فروش'));
        $this->givePermissions($owner, [
            'contractforge.view',
            'contractforge.manage',
            'resellerhub.view',
            'resellerhub.sub-accounts.create',
            'resellerhub.sub-accounts.view',
            'resellerhub.sub-accounts.edit',
            'resellerhub.sub-accounts.toggle-status',
        ]);

        $resellerId = DB::table('resellers')->insertGetId([
            'user_id' => $owner->id,
            'company_name' => 'نمایندگی تست ' . uniqid(),
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return ['owner' => $owner, 'reseller' => Reseller::query()->findOrFail($resellerId)];
    }

    private function createSubAccountViaHttp(User $owner, string $name, string $mobile): ResellerSubAccount
    {
        $this->actingAs($owner)
            ->post(route('reseller.sub-accounts.store'), [
                'name' => $name,
                'mobile' => $mobile,
                'company_name' => 'شرکت ' . $name,
            ])
            ->assertRedirect(route('reseller.sub-accounts.index'));

        return ResellerSubAccount::query()->where('mobile', $mobile)->firstOrFail();
    }

    private function linkWorkspaceToSubAccount(
        ResellerSubAccount $subAccount,
        Reseller $reseller,
        string $name,
        string $mobile
    ): array {
        $tenantId = DB::table('tenants')->insertGetId([
            'reseller_id' => $reseller->id,
            'sub_account_id' => $subAccount->id,
            'name' => $name,
            'subdomain' => 'cf-sub-' . uniqid(),
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('tenant_modules')->insert([
            'tenant_id' => $tenantId,
            'module_slug' => 'contractforge',
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $tenantUser = $this->makeUser($name . ' کاربر', $tenantId, $mobile);
        $tenantUser->assignRole($this->makeRole('admin', 'مدیر'));
        // The workspace user can open the contract list / show pages.
        $this->givePermissions($tenantUser, ['contractforge.view']);

        $subAccount->update([
            'tenant_id' => $tenantId,
            'user_id' => $tenantUser->id,
        ]);

        return [Tenant::query()->findOrFail($tenantId), $tenantUser, $subAccount->fresh()];
    }

    private function signatureDataUrl(): string
    {
        $img = imagecreatetruecolor(220, 70);
        $white = imagecolorallocate($img, 255, 255, 255);
        $black = imagecolorallocate($img, 15, 15, 70);
        imagefilledrectangle($img, 0, 0, 219, 69, $white);
        imagefilledrectangle($img, 25, 25, 195, 40, $black);

        ob_start();
        imagepng($img);
        $png = ob_get_clean();
        imagedestroy($img);

        return 'data:image/png;base64,' . base64_encode($png);
    }

    private function signContractViaLivewire(User $tenantUser, Tenant $tenant, Contract $contract): void
    {
        app(TenantManager::class)->setTenant($tenant);
        $this->actingAs($tenantUser);

        $component = Livewire::test(UserContractsPanel::class);
        $component->assertSee($contract->contract_number);

        $component->call('openContract', $contract->id)
            ->assertSet('viewingContractId', $contract->id)
            ->set('agreeTerms', true)
            ->set('scrolledToBottom', true)
            ->call('completeCheckboxStep')
            ->assertSet('checkboxCompleted', true)
            ->call('submitHandSignature', $this->signatureDataUrl())
            ->assertSet('handSignatureCompleted', true)
            ->call('sendOtpStep')
            ->assertSet('otpSent', true);

        $otp = Cache::get("contract-signing-otp-preview:{$contract->id}");
        $this->assertMatchesRegularExpression('/^\d{5}$/', (string) $otp, 'کد OTP باید در محیط تست تولید شود.');

        $component->set('otpCode', (string) $otp)
            ->call('verifyOtpStep');

        $this->assertStringContainsString(
            'با موفقیت',
            (string) $component->get('successMessage'),
            'امضای کامل قرارداد باید موفق باشد. خطا: ' . (string) $component->get('errorMessage')
        );
    }

    private function assertLinkOpensInNewTab(string $html, string $url, string $label): void
    {
        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
        libxml_clear_errors();

        $xpath = new \DOMXPath($dom);
        $links = $xpath->query('//a[@href="' . $url . '"]');

        $this->assertGreaterThan(0, $links->length, "لینک {$label} باید در صفحه وجود داشته باشد.");

        foreach ($links as $link) {
            $this->assertSame('_blank', $link->getAttribute('target'), "لینک {$label} باید در تب جدید باز شود.");
        }
    }

    public function test_manual_and_rule_issued_contracts_for_multiple_sub_accounts_are_visible_signable_pdf_and_print_for_each_workspace_user(): void
    {
        Storage::fake('local');
        app(TenantManager::class)->setTenant(null);
        $this->prepareSmsForOtp();

        $ctx = $this->makeResellerOwner();
        $owner = $ctx['owner'];
        $reseller = $ctx['reseller'];
        $template = $this->makeTemplate();

        // ---------- 1) Group manual issuance for two sub-accounts in one HTTP request ----------
        $manualSubs = [
            $this->createSubAccountViaHttp($owner, 'زیرمجموعه دستی اول', '09121000001'),
            $this->createSubAccountViaHttp($owner, 'زیرمجموعه دستی دوم', '09121000002'),
        ];

        // The manual modal is rendered for the reseller with multi-select support.
        $indexBefore = $this->actingAs($owner)->get(route('user.contracts.index'));
        $indexBefore->assertOk();
        $indexBefore->assertSee('name="entity_ids[]"', false);
        $indexBefore->assertSee('multiple: true', false);
        $indexBefore->assertSee('زیرمجموعه‌ها (چندانتخابی)');
        $indexBefore->assertSee('data-filter-sheet', false);
        $indexBefore->assertDontSee('manualSelectedUser');
        $indexBefore->assertSee('کاربران (چندانتخابی)');
        $indexBefore->assertSee('یک یا چند کاربر انتخاب کنید');
        $indexBefore->assertSee('راهنمای صدور قرارداد دستی');
        $indexBefore->assertSee('selection-changed', false);
        $indexBefore->assertSee('manual-reset', false);
        $indexBefore->assertDontSee('برای زیرمجموعه می‌توانید چند مورد را با هم انتخاب کنید.');
        $indexBefore->assertDontSee('برای هر انتخاب، نام یا موبایل را جستجو کنید');

        $manualResponse = $this->actingAs($owner)
            ->post(route('user.contracts.generate_manual'), [
                'template_id' => $template->id,
                'entity_type' => 'sub_account',
                'entity_ids' => [$manualSubs[0]->id, $manualSubs[1]->id],
                'initial_status' => 'active',
            ]);
        $manualResponse->assertRedirect(route('user.contracts.index'));
        $this->assertFalse(session()->has('error'), 'خطای صدور دستی گروهی: ' . (string) session('error'));
        $this->assertFalse(session()->has('errors'), 'خطای اعتبارسنجی: ' . json_encode(session('errors')?->all()));

        $manualContracts = [];
        foreach ($manualSubs as $sub) {
            $contract = Contract::withoutGlobalScopes()
                ->where('template_id', $template->id)
                ->where('contractable_type', ResellerSubAccount::class)
                ->where('contractable_id', $sub->id)
                ->first();

            $this->assertNotNull($contract, 'صدور دستی گروهی از مسیر HTTP باید برای هر زیرمجموعه قرارداد بسازد.');
            // Issued before the workspace link exists: tenant_id is still null.
            $this->assertNull($contract->tenant_id);
            $this->assertSame((int) $owner->id, (int) $contract->user_id);
            $manualContracts[] = $contract;
        }

        $this->assertNotSame($manualContracts[0]->contract_number, $manualContracts[1]->contract_number);
        $this->assertSame(2, Contract::withoutGlobalScopes()->where('template_id', $template->id)->count());

        // Both issued contracts are visible to the reseller on the index page.
        $indexAfter = $this->actingAs($owner)->get(route('user.contracts.index'));
        $indexAfter->assertOk();
        $indexAfter->assertSee($manualSubs[0]->name);
        $indexAfter->assertSee($manualSubs[1]->name);

        // ---------- 2) Group / automatic rule issuance for two more sub-accounts ----------
        $rule = ContractRule::create([
            'name' => 'قانون خودکار گروهی زیرمجموعه ' . uniqid(),
            'template_id' => $template->id,
            'entity_type' => 'sub_account',
            'trigger_event' => 'created',
            'trigger_statuses' => [],
            'conditions' => null,
            'priority' => 0,
            'is_active' => true,
            'auto_create' => true,
            'prevent_duplicate' => true,
        ]);

        $ruleSubs = [
            $this->createSubAccountViaHttp($owner, 'زیرمجموعه گروهی اول', '09121000003'),
            $this->createSubAccountViaHttp($owner, 'زیرمجموعه گروهی دوم', '09121000004'),
        ];

        $ruleContracts = [];
        foreach ($ruleSubs as $sub) {
            $contract = Contract::withoutGlobalScopes()
                ->where('rule_id', $rule->id)
                ->where('contractable_type', ResellerSubAccount::class)
                ->where('contractable_id', $sub->id)
                ->first();

            $this->assertNotNull($contract, 'قانون خودکار باید برای هر زیرمجموعه قرارداد گروهی بسازد.');
            $this->assertNull($contract->tenant_id);
            $ruleContracts[] = $contract;
        }

        // ---------- 3) Link each sub-account to its own workspace tenant + admin user ----------
        $cases = [];
        foreach ([
            'manual' => [$manualSubs, $manualContracts],
            'rule' => [$ruleSubs, $ruleContracts],
        ] as $kind => [$subs, $contracts]) {
            foreach ($subs as $index => $sub) {
                $mobile = $sub->mobile;
                [$tenant, $tenantUser, $freshSub] = $this->linkWorkspaceToSubAccount(
                    $sub,
                    $reseller,
                    'سامانه ' . $sub->name,
                    $mobile
                );

                $cases[] = [
                    'kind' => $kind,
                    'sub' => $freshSub,
                    'tenant' => $tenant,
                    'user' => $tenantUser,
                    'contract' => $contracts[$index],
                ];
            }
        }

        // ---------- 4) Every sub-account workspace user: see, sign, PDF (new tab), print ----------
        foreach ($cases as $case) {
            /** @var ResellerSubAccount $sub */
            $sub = $case['sub'];
            /** @var Tenant $tenant */
            $tenant = $case['tenant'];
            /** @var User $tenantUser */
            $tenantUser = $case['user'];
            /** @var Contract $contract */
            $contract = $case['contract'];
            $contract->refresh();

            app(TenantManager::class)->setTenant($tenant);
            $this->actingAs($tenantUser);

            // Contracts list shows the contract for the sub-account's own user.
            $indexResponse = $this->get(route('user.contracts.index'));
            $indexResponse->assertOk();
            $indexResponse->assertSee($sub->name);

            $printUrl = route('user.contracts.print', $contract->id);
            $pdfUrl = route('user.contracts.pdf', $contract->id);
            $this->assertLinkOpensInNewTab($indexResponse->getContent(), $pdfUrl, 'PDF');
            $this->assertLinkOpensInNewTab($indexResponse->getContent(), $printUrl, 'چاپ');

            // Show page is accessible and has PDF / print links in new tabs.
            $showResponse = $this->get(route('user.contracts.show', $contract->id));
            $showResponse->assertOk();
            $showResponse->assertSee($sub->name);
            $this->assertLinkOpensInNewTab($showResponse->getContent(), $pdfUrl, 'PDF');
            $this->assertLinkOpensInNewTab($showResponse->getContent(), $printUrl, 'چاپ');
            $showResponse->assertSee('مطالعه و امضا');

            // Full signing: checkbox + hand signature + OTP.
            $this->signContractViaLivewire($tenantUser, $tenant, $contract);

            $contract->refresh();
            $this->assertSame('signed', $contract->status, "قرارداد {$case['kind']} باید امضا شده باشد.");
            $this->assertNotNull($contract->signed_at);
            $this->assertSame(['checkbox', 'hand_signature', 'otp'], $contract->meta['methods_completed'] ?? null);
            $this->assertSame((int) $tenantUser->id, (int) ($contract->meta['signed_by_user_id'] ?? 0));
            $this->assertTrue((bool) ($contract->meta['otp_verified'] ?? false));
            $this->assertTrue((bool) ($contract->meta['checkbox_accepted'] ?? false));
            $this->assertNotEmpty($contract->meta['signature_path'] ?? null);
            $this->assertTrue(Storage::disk('local')->exists((string) $contract->meta['signature_path']));

            $events = DB::table('contract_signature_logs')
                ->where('contract_id', $contract->id)
                ->orderBy('id')
                ->pluck('event_type')
                ->all();
            foreach (['modal_opened', 'checkbox_accepted', 'hand_signature_saved', 'otp_sent', 'otp_verified', 'contract_signed'] as $event) {
                $this->assertContains($event, $events, "رویداد {$event} باید در لاگ امضا ثبت شود.");
            }

            // Signed show page still accessible.
            $this->get(route('user.contracts.show', $contract->id))
                ->assertOk()
                ->assertSee($sub->name)
                ->assertSee('امضا شده');

            // Real PDF generation via Browsershot (opens inline in a new tab).
            $pdfResponse = $this->get($pdfUrl);
            $pdfResponse->assertOk();
            $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('content-type'));
            $pdfBody = $pdfResponse->getContent();
            $this->assertStringStartsWith('%PDF-', $pdfBody, 'خروجی PDF باید فایل معتبر باشد.');
            $this->assertGreaterThan(1000, strlen($pdfBody));

            // Print page works and prints automatically; signed certificate is embedded.
            $printResponse = $this->get($printUrl);
            $printResponse->assertOk();
            $printContent = $printResponse->getContent();
            $this->assertStringContainsString($sub->name, $printContent);
            $this->assertStringContainsString('window.print()', $printContent);
            $this->assertStringContainsString($tenantUser->name, $printContent);
            $this->assertStringContainsString('گواهی امضای الکترونیکی', $printContent);

            app(TenantManager::class)->setTenant(null);
        }

        $this->assertCount(4, $cases);
        $this->assertSame(4, Contract::withoutGlobalScopes()->whereIn('id', collect($cases)->pluck('contract.id'))->where('status', 'signed')->count());
    }

    public function test_group_manual_issuance_rejects_foreign_or_empty_selection_atomically_and_keeps_single_compatibility(): void
    {
        app(TenantManager::class)->setTenant(null);
        $this->prepareSmsForOtp();

        $ctx1 = $this->makeResellerOwner();
        $owner = $ctx1['owner'];
        $ctx2 = $this->makeResellerOwner();
        $otherOwner = $ctx2['owner'];
        $template = $this->makeTemplate();

        $own1 = $this->createSubAccountViaHttp($owner, 'زیرمجموعه خودی یک', '09122000001');
        $own2 = $this->createSubAccountViaHttp($owner, 'زیرمجموعه خودی دو', '09122000002');
        $foreign = $this->createSubAccountViaHttp($otherOwner, 'زیرمجموعه نمایندگی دیگر', '09122000003');

        // Empty selection -> validation error, no contract.
        $this->actingAs($owner)
            ->post(route('user.contracts.generate_manual'), [
                'template_id' => $template->id,
                'entity_type' => 'sub_account',
                'entity_ids' => [],
                'initial_status' => 'active',
            ])
            ->assertSessionHasErrors('entity_ids');

        $this->assertSame(0, Contract::withoutGlobalScopes()->where('template_id', $template->id)->count());

        // A foreign sub-account in the group rejects the whole request; no partial issue.
        $this->actingAs($owner)
            ->post(route('user.contracts.generate_manual'), [
                'template_id' => $template->id,
                'entity_type' => 'sub_account',
                'entity_ids' => [$own1->id, $foreign->id],
                'initial_status' => 'active',
            ])
            ->assertSessionHas('error');

        $this->assertSame(0, Contract::withoutGlobalScopes()->where('template_id', $template->id)->count());

        // Selecting one sub-account through entity_ids redirects to its contract page.
        $singleResponse = $this->actingAs($owner)
            ->post(route('user.contracts.generate_manual'), [
                'template_id' => $template->id,
                'entity_type' => 'sub_account',
                'entity_ids' => [$own1->id],
                'initial_status' => 'active',
            ]);

        $singleContract = Contract::withoutGlobalScopes()
            ->where('contractable_type', ResellerSubAccount::class)
            ->where('contractable_id', $own1->id)
            ->firstOrFail();
        $singleResponse->assertRedirect(route('user.contracts.show', $singleContract->id));

        // Legacy single entity_id payload still works for sub-account issuance.
        $legacyResponse = $this->actingAs($owner)
            ->post(route('user.contracts.generate_manual'), [
                'template_id' => $template->id,
                'entity_type' => 'sub_account',
                'entity_id' => $own2->id,
                'initial_status' => 'active',
            ]);

        $legacyContract = Contract::withoutGlobalScopes()
            ->where('contractable_type', ResellerSubAccount::class)
            ->where('contractable_id', $own2->id)
            ->firstOrFail();
        $legacyResponse->assertRedirect(route('user.contracts.show', $legacyContract->id));

        $this->assertSame(2, Contract::withoutGlobalScopes()->where('template_id', $template->id)->count());
        $this->assertSame(0, Contract::withoutGlobalScopes()
            ->where('contractable_type', ResellerSubAccount::class)
            ->where('contractable_id', $foreign->id)
            ->count());

        // User search endpoint supports scroll paging (page/per_page/has_more) for remote-select.
        $tenantId = DB::table('tenants')->insertGetId([
            'reseller_id' => $ctx1['reseller']->id,
            'name' => 'سامانه کاربران تست',
            'subdomain' => 'cf-users-' . uniqid(),
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $tenantUsers = [
            $this->makeUser('کاربر الف', $tenantId, '09123000001'),
            $this->makeUser('کاربر ب', $tenantId, '09123000002'),
            $this->makeUser('کاربر ج', $tenantId, '09123000003'),
        ];

        $firstPage = $this->actingAs($owner)
            ->getJson(route('user.contracts.users.search', ['page' => 1, 'per_page' => 2]));
        $firstPage->assertOk()->assertJsonPath('has_more', true);
        $firstIds = collect($firstPage->json('data'))->pluck('id')->all();
        $this->assertCount(2, $firstIds);

        $secondPage = $this->actingAs($owner)
            ->getJson(route('user.contracts.users.search', ['page' => 2, 'per_page' => 2]));
        $secondPage->assertOk()->assertJsonPath('has_more', false);
        $secondIds = collect($secondPage->json('data'))->pluck('id')->all();
        $this->assertCount(2, $secondIds);
        $this->assertCount(4, array_unique(array_merge($firstIds, $secondIds)));

        // Empty q returns the first page (loads on open), and q filters by name/mobile/email.
        $allUsers = $this->actingAs($owner)
            ->getJson(route('user.contracts.users.search', ['q' => '', 'per_page' => 20]));
        $allUsers->assertOk()->assertJsonPath('has_more', false)->assertJsonCount(4, 'data');

        $searchByName = $this->actingAs($owner)
            ->getJson(route('user.contracts.users.search', ['q' => 'کاربر الف']));
        $searchByName->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', (int) $tenantUsers[0]->id);

        // Group manual issuance for several system users in one HTTP request.
        $userTemplate = $this->makeTemplate('user');
        $groupUserResponse = $this->actingAs($owner)
            ->post(route('user.contracts.generate_manual'), [
                'template_id' => $userTemplate->id,
                'entity_type' => 'user',
                'entity_ids' => [$tenantUsers[1]->id, $tenantUsers[2]->id],
                'initial_status' => 'active',
            ]);
        $groupUserResponse->assertRedirect(route('user.contracts.index'));
        $this->assertFalse(session()->has('error'), 'خطای صدور گروهی کاربران: ' . (string) session('error'));
        $this->assertFalse(session()->has('errors'), 'خطای اعتبارسنجی کاربران: ' . json_encode(session('errors')?->all()));

        $groupedUserContracts = Contract::withoutGlobalScopes()
            ->where('template_id', $userTemplate->id)
            ->where('contractable_type', User::class)
            ->whereIn('contractable_id', [$tenantUsers[1]->id, $tenantUsers[2]->id])
            ->get();
        $this->assertCount(2, $groupedUserContracts);
        $this->assertNotSame(
            $groupedUserContracts[0]->contract_number,
            $groupedUserContracts[1]->contract_number
        );

        // Empty user selection is rejected.
        $this->actingAs($owner)
            ->post(route('user.contracts.generate_manual'), [
                'template_id' => $userTemplate->id,
                'entity_type' => 'user',
                'entity_ids' => [],
                'initial_status' => 'active',
            ])
            ->assertSessionHasErrors('entity_ids');

        // A foreign user in the group rejects the whole request atomically.
        $userTemplateAtomic = $this->makeTemplate('user');
        $outsider = $this->makeUser('کاربر خارج از دسترس', null);
        $this->actingAs($owner)
            ->post(route('user.contracts.generate_manual'), [
                'template_id' => $userTemplateAtomic->id,
                'entity_type' => 'user',
                'entity_ids' => [$tenantUsers[0]->id, $outsider->id],
                'initial_status' => 'active',
            ])
            ->assertSessionHas('error');
        $this->assertSame(0, Contract::withoutGlobalScopes()->where('template_id', $userTemplateAtomic->id)->count());

        // Existing single-user manual issuance path still works through HTTP.
        $userResponse = $this->actingAs($owner)
            ->post(route('user.contracts.generate_manual'), [
                'template_id' => $userTemplate->id,
                'entity_type' => 'user',
                'entity_id' => $tenantUsers[0]->id,
                'initial_status' => 'active',
            ]);

        $userContract = Contract::withoutGlobalScopes()
            ->where('template_id', $userTemplate->id)
            ->where('contractable_type', User::class)
            ->where('contractable_id', $tenantUsers[0]->id)
            ->firstOrFail();
        $userResponse->assertRedirect(route('user.contracts.show', $userContract->id));

        // Sub-account search endpoint also supports scroll paging for remote-select.
        $own3 = $this->createSubAccountViaHttp($owner, 'زیرمجموعه خودی سه', '09122000004');

        $subPage1 = $this->actingAs($owner)
            ->getJson(route('user.contracts.sub_accounts.search', ['page' => 1, 'per_page' => 2]));
        $subPage1->assertOk()->assertJsonPath('has_more', true);
        $subPage1Ids = collect($subPage1->json('data'))->pluck('id')->map(fn ($id) => (int) $id)->all();
        $this->assertCount(2, $subPage1Ids);

        $subPage2 = $this->actingAs($owner)
            ->getJson(route('user.contracts.sub_accounts.search', ['page' => 2, 'per_page' => 2]));
        $subPage2->assertOk()->assertJsonPath('has_more', false);
        $subPage2Ids = collect($subPage2->json('data'))->pluck('id')->map(fn ($id) => (int) $id)->all();
        $this->assertCount(1, $subPage2Ids);

        $allSubIds = array_merge($subPage1Ids, $subPage2Ids);
        $this->assertCount(3, array_unique($allSubIds));
        $this->assertContains((int) $own1->id, $allSubIds);
        $this->assertContains((int) $own2->id, $allSubIds);
        $this->assertContains((int) $own3->id, $allSubIds);
        $this->assertNotContains((int) $foreign->id, $allSubIds);

        $subSearch = $this->actingAs($owner)
            ->getJson(route('user.contracts.sub_accounts.search', ['q' => 'خودی سه']));
        $subSearch->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', (int) $own3->id);
    }
}
