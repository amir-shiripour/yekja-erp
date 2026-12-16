{{-- Closing half of the reusable "Settings / Automation" tab wrapper. --}}
    </div>

    <div x-show="automationTab === 'automation'" x-cloak>
        <livewire:workflows.module-panel :module="$module" />
    </div>
</div>
