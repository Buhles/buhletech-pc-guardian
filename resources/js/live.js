/**
 * Elements with data-live-url load their HTML from that URL.
 * With data-live-interval (seconds) they reload on that interval, measured from the end of the
 * previous load so slow Windows queries never pile up. Polling stops when the loaded HTML
 * contains an element with data-live-stop, or when the tab is hidden (it resumes when visible).
 */
export function initLiveRegions() {
    document.querySelectorAll('[data-live-url]').forEach((element) => {
        const interval = Number(element.dataset.liveInterval || 0) * 1000;
        let timer = null;
        let loading = false;
        let stopped = false;

        const load = async () => {
            timer = null;
            loading = true;
            try {
                const response = await fetch(element.dataset.liveUrl, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' },
                });
                element.innerHTML = await response.text();
            } catch {
                element.insertAdjacentHTML('afterbegin', '<p class="mb-4 text-sm text-amber-400">Could not reach PC Guardian. Is it still running?</p>');
            }

            loading = false;
            stopped = element.querySelector('[data-live-stop]') !== null;
            schedule();
        };

        const schedule = () => {
            if (interval > 0 && !stopped && !loading && !document.hidden && timer === null) {
                timer = setTimeout(load, interval);
            }
        };

        document.addEventListener('visibilitychange', () => {
            if (document.hidden && timer !== null) {
                clearTimeout(timer);
                timer = null;
            } else {
                schedule();
            }
        });

        load();
    });
}
