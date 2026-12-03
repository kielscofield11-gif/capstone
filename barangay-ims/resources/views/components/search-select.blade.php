@props([
    'name' => '',
    'label' => '',
    // Accepts either ['id' => 'Label'] or a list of ['value' => .., 'label' => .., ...extra].
    'options' => [],
    'value' => null,
    'placeholder' => 'Search…',
    'required' => false,
    'class' => '',
    'emptyText' => 'No matches found.',
])

@php
    $errorKey = str_replace(['[', ']'], ['.', ''], $name);
    $hasError = $errors->has($errorKey);
    $errorClass = $hasError
        ? 'border-red-400 ring-2 ring-red-200'
        : 'border-gray-300 focus:ring-2 focus:ring-brand-500 focus:border-brand-500';

    $normalized = collect($options)->map(function ($label, $value) {
        return is_array($label)
            ? array_merge(['value' => $value], $label)
            : ['value' => $value, 'label' => $label];
    })->values()->all();

    // JSON_HEX_* keeps a stray "</script>" inside the data from closing the block.
    $optionsJson = json_encode($normalized, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
@endphp

<div class="{{ $class }}" data-search-select data-search-select-name="{{ $name }}">
    @if($label)
        <label for="search-{{ $name }}" class="block text-sm font-medium text-gray-700 mb-1">
            {{ $label }}
            @if($required)<span class="text-red-500">*</span>@endif
        </label>
    @endif

    <div class="relative">
        <input type="text" id="search-{{ $name }}" data-search-input
            autocomplete="off" role="combobox" aria-expanded="false" aria-autocomplete="list"
            aria-controls="listbox-{{ $name }}" placeholder="{{ $placeholder }}"
            class="w-full border rounded-lg px-3 py-2.5 pr-10 text-sm transition-colors {{ $errorClass }}"
            @if($hasError) aria-invalid="true" aria-describedby="error-{{ $name }}" @endif>

        <button type="button" data-search-clear tabindex="-1" aria-label="Clear selection"
            class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600 transition-colors hidden">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>

        <ul id="listbox-{{ $name }}" role="listbox" data-search-list
            class="absolute z-20 mt-1 max-h-60 w-full overflow-auto rounded-lg border border-gray-200 bg-white py-1 text-sm shadow-lg hidden">
        </ul>
    </div>

    {{-- The submitted value. Populated only when a suggestion is picked. --}}
    <input type="hidden" name="{{ $name }}" data-search-value value="{{ $value ?? '' }}">

    <p data-search-error class="hidden text-red-500 text-xs mt-1">Please pick an entry from the list.</p>

    @if($hasError)
        <p id="error-{{ $name }}" class="text-red-500 text-xs mt-1">{{ $errors->first($errorKey) }}</p>
    @endif

    <script type="application/json" data-search-options>{!! $optionsJson !!}</script>
</div>

@once('barangay-ims-search-select')
    @push('scripts')
    <script>
        // Type-to-search replacement for <select>. Options are supplied as JSON in
        // a <script type="application/json"> block; the chosen value lands in the
        // hidden input, and a "search-select:change" event carries the full option
        // (including any extra fields such as fee/requirements) to the page scripts.
        (function () {
            function init(root) {
                const name = root.dataset.searchSelectName;
                const input = root.querySelector('[data-search-input]');
                const list = root.querySelector('[data-search-list]');
                const hidden = root.querySelector('[data-search-value]');
                const clearButton = root.querySelector('[data-search-clear]');
                const errorLine = root.querySelector('[data-search-error]');
                const options = JSON.parse(root.querySelector('script[data-search-options]').textContent);

                let matches = [];
                let activeIndex = -1;

                const labelFor = (value) => (options.find((o) => String(o.value) === String(value)) || {}).label;

                // A restored selection (old() input, or the record being edited)
                // must show its label rather than an empty box.
                if (hidden.value && !input.value) {
                    input.value = labelFor(hidden.value) || '';
                }
                clearButton.classList.toggle('hidden', !input.value);

                function open() {
                    list.classList.remove('hidden');
                    input.setAttribute('aria-expanded', 'true');
                }

                function close() {
                    list.classList.add('hidden');
                    input.setAttribute('aria-expanded', 'false');
                    input.removeAttribute('aria-activedescendant');
                    activeIndex = -1;
                }

                function render() {
                    const query = input.value.trim().toLowerCase();
                    matches = query === ''
                        ? options.slice(0, 50)
                        : options.filter((o) => o.label.toLowerCase().includes(query));

                    list.innerHTML = '';
                    if (matches.length === 0) {
                        const empty = document.createElement('li');
                        empty.className = 'px-3 py-2 text-gray-500';
                        empty.textContent = '{{ $emptyText }}';
                        list.appendChild(empty);
                        return;
                    }

                    matches.forEach((option, index) => {
                        const item = document.createElement('li');
                        item.id = `option-${name}-${index}`;
                        item.setAttribute('role', 'option');
                        item.dataset.value = option.value;
                        item.className = 'px-3 py-2 cursor-pointer text-gray-700 hover:bg-brand-50 hover:text-brand-900 aria-selected:bg-brand-50';
                        item.setAttribute('aria-selected', String(option.value === hidden.value));
                        item.textContent = option.label;
                        item.addEventListener('mousedown', (event) => event.preventDefault());
                        item.addEventListener('click', () => select(option));
                        list.appendChild(item);
                    });
                }

                function select(option) {
                    hidden.value = option.value;
                    input.value = option.label;
                    clearButton.classList.remove('hidden');
                    errorLine.classList.add('hidden');
                    input.classList.remove('border-red-400', 'ring-2', 'ring-red-200');
                    close();
                    root.dispatchEvent(new CustomEvent('search-select:change', {
                        bubbles: true,
                        detail: { name, value: option.value, option },
                    }));
                }

                function clear() {
                    hidden.value = '';
                    input.value = '';
                    clearButton.classList.add('hidden');
                    errorLine.classList.add('hidden');
                    input.focus();
                    render();
                    open();
                    root.dispatchEvent(new CustomEvent('search-select:change', {
                        bubbles: true,
                        detail: { name, value: '', option: null },
                    }));
                }

                function moveActive(step) {
                    if (list.classList.contains('hidden')) { render(); open(); }
                    if (matches.length === 0) { return; }
                    activeIndex = (activeIndex + step + matches.length) % matches.length;
                    const items = list.querySelectorAll('li[role="option"]');
                    items.forEach((item, index) => item.classList.toggle('aria-selected:bg-brand-50', index === activeIndex));
                    const active = items[activeIndex];
                    if (active) {
                        input.setAttribute('aria-activedescendant', active.id);
                        active.scrollIntoView({ block: 'nearest' });
                    }
                }

                input.addEventListener('focus', () => { render(); open(); });
                input.addEventListener('input', () => {
                    // Typing invalidates the previous selection until a new pick.
                    if (hidden.value && input.value !== labelFor(hidden.value)) {
                        hidden.value = '';
                    }
                    clearButton.classList.toggle('hidden', !input.value);
                    activeIndex = -1;
                    render();
                    open();
                });
                input.addEventListener('keydown', (event) => {
                    if (event.key === 'ArrowDown') { event.preventDefault(); moveActive(1); }
                    else if (event.key === 'ArrowUp') { event.preventDefault(); moveActive(-1); }
                    else if (event.key === 'Enter' && activeIndex >= 0) { event.preventDefault(); select(matches[activeIndex]); }
                    else if (event.key === 'Escape') { close(); }
                    else if (event.key === 'Tab') { close(); }
                });
                input.addEventListener('blur', () => window.setTimeout(close, 120));
                clearButton.addEventListener('click', clear);

                // Submitting text without a picked option would lose the field.
                const form = root.closest('form');
                form?.addEventListener('submit', (event) => {
                    if (input.value.trim() !== '' && hidden.value === '') {
                        event.preventDefault();
                        // stopPropagation keeps this blocked submit away from the
                        // layout's global handler, which would otherwise disable the
                        // submit button and leave it stuck on "Saving...".
                        event.stopPropagation();
                        errorLine.classList.remove('hidden');
                        input.classList.add('border-red-400', 'ring-2', 'ring-red-200');
                        input.focus();
                    }
                });
            }

            document.querySelectorAll('[data-search-select]').forEach(init);
        })();
    </script>
    @endpush
@endonce