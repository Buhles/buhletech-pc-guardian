import './bootstrap';
import { initConfirmations } from './confirm';
import { initLiveRegions } from './live';

initConfirmations();
initLiveRegions();

// A thin bar at the top while the next page loads; Windows queries can take a few seconds.
document.addEventListener('click', (event) => {
    const link = event.target.closest('a[href]');
    if (link && link.origin === window.location.origin && !link.hasAttribute('download') && !event.ctrlKey && !event.metaKey) {
        document.getElementById('page-loading')?.classList.remove('hidden');
    }
});
window.addEventListener('pageshow', () => document.getElementById('page-loading')?.classList.add('hidden'));
