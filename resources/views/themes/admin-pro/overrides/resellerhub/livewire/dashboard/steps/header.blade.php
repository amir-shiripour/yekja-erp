{{--
    Top row of a step: its name, then skip and the step's own buttons. Stays under the page's top bar while the step scrolls,
    so it must be a direct child of the box that holds the whole step (inside the <form>, for the submit button).
    Phones: only the name stays on top; links go under the text (order-1), skip + submit to the bottom (order-last),
    so that box must be a flex column.
    $c = the step (see onboarding-widget), $actions = other buttons [label, icon (path), solid, attributes, href?, external?, tone?, full?]
    (full = full width on phones).
    $submit = Livewire method that saves, or true for a form that posts by itself ($saving = Alpine flag, true while saving).
    The submit button is on once $filled (JS: every required field has a value) and no field has a mistake ($invalid = extra JS check).
    After a declined answer ($declined, or errors after a submit) it stays off until $state (JS) changes.
    Phones always show it, with a small arrow beside the name while it is on; wider screens show it once $filled.
    An error the server sent (data-invalid around the field, tour-error on its text) hides while the field holds a value;
    in a data-required one it comes back when the field is emptied.
--}}
@php
    $svg = fn (string $d) => new \Illuminate\Support\HtmlString('<svg class="size-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="' . $d . '"/></svg>');
    $size = 'h-10 sm:h-8 justify-center';
    $links = array_filter($actions ?? [], fn ($a) => array_key_exists('href', $a));
    $mains = array_filter($actions ?? [], fn ($a) => !array_key_exists('href', $a));
    if (!empty($submit)) {
        $blocked = "waiting || wrong || !({$filled}) || ({$invalid})" . (!empty($saving) ? " || {$saving}" : '') . (!$c['open'] ? ' || true' : '');
    }
@endphp
<div class="contents sm:flex sm:flex-wrap sm:items-center sm:justify-between sm:gap-3 sm:-mx-6 sm:px-6 sm:py-3.5 sm:min-h-16 sm:sticky sm:top-20 sm:z-10 sm:border-b sm:border-gray-100 dark:sm:border-gray-700/60 sm:bg-white dark:sm:bg-gray-800"
     @if(!empty($submit)) x-data="{
         declined: @js(!empty($declined)), tick: 0, now: null, base: null, off: null,
         get form() { return this.$root.closest('form'); },
         get changed() { return this.now !== (this.base ?? this.now); },
         get waiting() { return this.declined && !this.changed; },
         get wrong() { this.tick; return [...this.form.elements].some(e => e.willValidate && !e.validity.valid && (e.value || e.matches(':user-invalid'))); },
         formValues() { return [...new FormData(this.form)].map(([k, v]) => [k, v instanceof File ? v.name + v.size : v]); },
         formFilled() { return [...this.form.querySelectorAll('[required]')].every(e => e.type === 'checkbox' ? e.checked : String(e.value).trim() !== ''); },
         settle(then) { this.tick++; this.$nextTick(() => { this.base = this.now; then?.(); }); },
         recheck(e) {
             const box = e.target.closest('[data-invalid]'), value = e.target.type === 'checkbox' ? e.target.checked : (e.target.value ?? e.detail);
             box?.toggleAttribute('data-fixed', !!String(value || '').trim() || !box.hasAttribute('data-required'));
         },
         init() {
             ['input', 'change', 'file-upload-removed', 'file-upload-cleared'].forEach(name => this.form.addEventListener(name, () => setTimeout(() => this.tick++)));
             ['input', 'change'].forEach(name => this.form.addEventListener(name, e => this.recheck(e)));
             this.form.addEventListener('invalid', () => setTimeout(() => this.settle(() => this.declined = true)), true);
             {{-- the fields settle their own starting values first --}}
             setTimeout(() => this.settle(), 50);
             this.off = Livewire.hook('commit', ({ component, commit, succeed }) => {
                 if (component.id !== this.$wire.$id || !commit.calls.some(c => c.method.startsWith('save'))) return;
                 succeed(() => setTimeout(() => this.settle(() => this.declined = !!this.form?.querySelector('[data-invalid]'))));
             });
         },
         destroy() { this.off?.(); }
     }" @endif>
    <div class="flex items-center justify-between gap-2 min-w-0 sm:flex-1 max-sm:-mx-4 max-sm:px-4 max-sm:py-2.5 max-sm:min-h-14 max-sm:sticky max-sm:top-20 max-sm:z-10 max-sm:border-b max-sm:border-gray-100 dark:max-sm:border-gray-700/60 max-sm:bg-white dark:max-sm:bg-gray-800">
        @include('resellerhub::livewire.dashboard.steps.title')
        @if(!empty($submit))
            {{-- phones: a shortcut to the submit button at the bottom, while that one is on --}}
            <x-ui.link-button tone="gray" :arrow="false" wire:ignore.self x-init="$el.type = 'submit'" x-show="!({{ $blocked }})" x-cloak data-no-spinner
                              aria-label="ثبت و ادامه" title="ثبت و ادامه" class="sm:hidden size-8 px-0! py-0! justify-center">{{ $svg('M15 19l-7-7 7-7') }}</x-ui.link-button>
        @elseif($mains && $c['open'])
            @php($main = reset($mains))
            <x-ui.link-button tone="gray" :arrow="false" :attributes="new \Illuminate\View\ComponentAttributeBag(($main['attributes'] ?? []) + ['aria-label' => $main['label'], 'title' => $main['label']])"
                              class="sm:hidden size-8 px-0! py-0! justify-center">{{ $svg('M15 19l-7-7 7-7') }}</x-ui.link-button>
        @endif
    </div>
    @if($c['skip'] || !empty($submit) || !empty($actions))
        <div class="flex items-center gap-2 max-sm:contents">
            @foreach($links as $a)
                <x-ui.link-button :href="$a['href']" :variant="$a['solid'] ? 'solid' : 'light'" :tone="$a['tone'] ?? 'indigo'" :arrow="false"
                                  :disabled="!$c['open']" :target="!empty($a['external']) ? '_blank' : null" :rel="!empty($a['external']) ? 'noopener noreferrer' : null"
                                  class="{{ $size }} max-sm:order-1 {{ !empty($a['full']) ? 'max-sm:w-full' : 'max-sm:self-start' }} sm:order-2"><span class="inline-flex items-center gap-1.5">{{ $svg($a['icon']) }}{{ $a['label'] }}</span></x-ui.link-button>
            @endforeach
            @if($c['skip'] || $mains || !empty($submit))
                <div class="contents max-sm:flex max-sm:order-last max-sm:items-center max-sm:gap-2">
                    @if($c['skip'])
                        <x-ui.link-button tone="gray" :arrow="false" :wire:click="'skipStep(\'' . $c['slug'] . '\')'" data-prevent-double-click
                                          class="{{ $size }} max-sm:flex-1 sm:order-1"><span class="inline-flex items-center gap-1.5">{{ $svg('M11 19l-7-7 7-7m8 14l-7-7 7-7') }}رد کردن</span></x-ui.link-button>
                    @endif
                    @foreach($mains as $a)
                        <x-ui.link-button :variant="$a['solid'] ? 'solid' : 'light'" :arrow="false" :disabled="!$c['open']"
                                          :attributes="new \Illuminate\View\ComponentAttributeBag($a['attributes'] ?? [])"
                                          class="{{ $size }} max-sm:flex-1 sm:order-3"><span class="inline-flex items-center gap-1.5">{{ $svg($a['icon']) }}{{ $a['label'] }}</span></x-ui.link-button>
                    @endforeach
                    @if(!empty($submit))
                        {{-- wire:ignore.self: a server render would put type="button" and the starting classes back --}}
                        <x-ui.link-button variant="solid" wire:ignore.self x-init="$el.type = 'submit'" x-effect="now = JSON.stringify({{ $state }})"
                                          x-bind:disabled="{{ $blocked }}" x-bind:class="{ 'sm:hidden': !(declined || ({{ $filled }})) }"
                                          class="{{ $size }} px-4! sm:hidden max-sm:flex-1 sm:order-3">
                            @if(is_string($submit))
                                <span wire:loading.remove wire:target="{{ $submit }}">ثبت و ادامه</span><span wire:loading wire:target="{{ $submit }}">در حال ثبت...</span>
                            @elseif(!empty($saving))
                                <span x-text="{{ $saving }} ? 'در حال ثبت...' : 'ثبت و ادامه'">ثبت و ادامه</span>
                            @else
                                ثبت و ادامه
                            @endif
                        </x-ui.link-button>
                    @endif
                </div>
            @endif
        </div>
    @endif
</div>
