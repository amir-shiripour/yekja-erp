<?php

declare(strict_types=1);

namespace Modules\ResellerHub\Tests\Unit;

use Illuminate\Support\Facades\File;
use Modules\ResellerHub\Tests\TestCase;

/**
 * UI regression guards for the "Add new KYC stage" modal in both the module
 * view and the active admin-pro theme override.
 */
class KycStageModalViewTest extends TestCase
{
    /**
     * @return array<string, string>
     */
    private function views(): array
    {
        return [
            'module' => module_path('ResellerHub', 'resources/views/user/settings/tabs/tab-kyc.blade.php'),
            'theme override' => resource_path('views/themes/admin-pro/overrides/resellerhub/user/settings/tabs/tab-kyc.blade.php'),
        ];
    }

    public function test_stage_modal_has_no_colour_picker_or_stage_number_input(): void
    {
        foreach ($this->views() as $label => $path) {
            $this->assertFileExists($path);
            $blade = File::get($path);

            $this->assertStringNotContainsString('رنگ نشان', $blade, "[{$label}] The stage badge colour field must be completely removed.");
            $this->assertStringNotContainsString('name="color"', $blade, "[{$label}] No colour input may be submitted.");
            $this->assertStringNotContainsString('form.color', $blade, "[{$label}] Colour state must be removed from the modal.");
            $this->assertStringNotContainsString('name="level"', $blade, "[{$label}] The stage number input must be removed from the modal.");
            $this->assertStringNotContainsString('شماره مرحله', $blade, "[{$label}] The stage number input label must be removed.");
        }
    }

    public function test_stage_modal_uses_auto_numbering_and_contract_as_selectable_option(): void
    {
        foreach ($this->views() as $label => $path) {
            $blade = File::get($path);

            $this->assertStringContainsString('nextLevelForReseller', $blade, "[{$label}] The next stage number must be computed server-side.");
            $this->assertStringNotContainsString('searchable-select', $blade, "[{$label}] The separate contract dropdown must be removed.");
            $this->assertStringContainsString('name="required_contract_template_id"', $blade, "[{$label}] The selected contract must still be submitted.");
            $this->assertStringContainsString('toggleContract', $blade, "[{$label}] Contract must be selectable like a field/document.");
            $this->assertStringContainsString('قرارداد', $blade, "[{$label}] The contract option must be visible in the requirements grid.");
            $this->assertStringContainsString('ساخت قرارداد', $blade, "[{$label}] A direct create-contract action must be visible when no KYC template exists.");
            $this->assertStringContainsString('user.contracts.templates.create', $blade, "[{$label}] The create-contract action must open the contract template builder.");
            $this->assertStringContainsString('isFieldLocked', $blade, "[{$label}] Fields already assigned to another stage must be locked.");
            $this->assertStringContainsString('isCapabilityLocked', $blade, "[{$label}] Capabilities already assigned to another stage must be locked.");
            $this->assertStringContainsString('capabilityTiersByKey', $blade, "[{$label}] The capability-to-stage map is required for lock badges.");
            $this->assertStringContainsString('fieldTierById', $blade, "[{$label}] The field-to-stage map is required for lock badges.");
            $this->assertStringContainsString('contractTierByTemplateId', $blade, "[{$label}] The contract-to-stage map is required for contract stage info.");
            $this->assertStringNotContainsString('isContractLocked', $blade, "[{$label}] KYC contracts must stay selectable in every stage.");
            $this->assertStringNotContainsString('<th class="px-4 py-3 text-center">مرحله</th>', $blade, "[{$label}] The extra «مرحله» column must be removed from the fields table.");
        }
    }
}
