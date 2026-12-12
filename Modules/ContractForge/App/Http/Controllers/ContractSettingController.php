<?php

namespace Modules\ContractForge\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\ContractForge\App\Http\Requests\UpdateContractSettingRequest;
use Modules\ContractForge\App\Models\ContractSetting;
use Modules\ContractForge\Services\ContractSigningService;

class ContractSettingController extends Controller
{
    public function edit(ContractSigningService $signingService)
    {
        $settings = [
            'number_format' => ContractSetting::get('number_format', 'CON-{YEAR}{MONTH}{DAY}-{COUNTER}'),
            'number_counter' => ContractSetting::get('number_counter', 1),
            'number_counter_length' => ContractSetting::get('number_counter_length', 5),
        ];

        $signing = $signingService->getConfig();
        $smsReady = $signingService->isSmsModuleReady();

        // Scheduling lives in the Workflows module; the settings page only lists it.
        $workflowService = app(\Modules\ContractForge\Services\ContractWorkflowService::class);
        $workflowsAvailable = class_exists(\Modules\Workflows\Entities\Workflow::class);
        $workflows = $workflowsAvailable ? $workflowService->workflows() : collect();

        return view('contractforge::user.settings.edit', compact(
            'settings',
            'signing',
            'smsReady',
            'workflows',
            'workflowsAvailable'
        ));
    }

    public function update(UpdateContractSettingRequest $request)
    {
        $validated = $request->validated();

        ContractSetting::set('number_format', $validated['number_format']);
        ContractSetting::set('number_counter', (int) $validated['number_counter']);
        ContractSetting::set('number_counter_length', (int) $validated['number_counter_length']);

        ContractSetting::set('signing_steps_order', array_values($validated['signing_steps_order']));

        ContractSetting::set('signing_checkbox_enabled', $request->boolean('signing_checkbox_enabled') ? '1' : '0');
        ContractSetting::set('signing_checkbox_required', $request->boolean('signing_checkbox_required') ? '1' : '0');
        ContractSetting::set('signing_checkbox_text', $validated['signing_checkbox_text']);
        ContractSetting::set('signing_require_scroll', $request->boolean('signing_require_scroll') ? '1' : '0');

        ContractSetting::set('signing_hand_enabled', $request->boolean('signing_hand_enabled') ? '1' : '0');
        ContractSetting::set('signing_hand_required', $request->boolean('signing_hand_required') ? '1' : '0');
        ContractSetting::set('signing_hand_embed_in_pdf', $request->boolean('signing_hand_embed_in_pdf') ? '1' : '0');

        ContractSetting::set('signing_otp_enabled', $request->boolean('signing_otp_enabled') ? '1' : '0');
        ContractSetting::set('signing_otp_required', $request->boolean('signing_otp_required') ? '1' : '0');
        ContractSetting::set('signing_otp_pattern_id', trim((string) ($validated['signing_otp_pattern_id'] ?? '')));
        ContractSetting::set('signing_otp_message_template', $validated['signing_otp_message_template']);
        ContractSetting::set('signing_otp_length', (int) $validated['signing_otp_length']);
        ContractSetting::set('signing_otp_ttl', (int) $validated['signing_otp_ttl']);
        ContractSetting::set('signing_otp_cooldown', (int) $validated['signing_otp_cooldown']);
        ContractSetting::set('signing_otp_max_resends', (int) $validated['signing_otp_max_resends']);
        ContractSetting::set('signing_otp_max_attempts', (int) $validated['signing_otp_max_attempts']);

        return back()->with('success', 'تنظیمات قراردادها و فرآیند امضای الکترونیکی با موفقیت به‌روزرسانی شد.');
    }
}
