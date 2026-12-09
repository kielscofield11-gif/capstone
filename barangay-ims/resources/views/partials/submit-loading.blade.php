{{-- Disable the submit button while its form submits. The defaultPrevented
     guard matters: inline onsubmit="return confirm(...)" handlers run at the
     target before this bubble-phase listener, and cancelling the confirm
     must not leave the button stuck disabled on "Saving...". --}}
<script>
    document.addEventListener('submit', function(e) {
        if (e.defaultPrevented) return;
        const form = e.target;
        const btn = form.querySelector('[type="submit"]');
        if (btn && !btn.dataset.noLoading && !btn.dataset.modalTrigger) {
            btn.disabled = true;
            const origText = btn.innerHTML;
            btn.dataset.origText = origText;
            const loadingText = btn.dataset.loadingText || 'Saving...';
            btn.innerHTML = '<svg class="animate-spin -ml-1 mr-2 h-4 w-4 inline-block" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg> ' + loadingText;
        }
    });
</script>
