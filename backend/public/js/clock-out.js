/**
 * Earthbred POS - Universal Clock Out Handler
 * Ensures Clock Out is ALWAYS 100% functional on every page across Cashier & Manager sides.
 */
document.addEventListener('DOMContentLoaded', () => {
    const getBaseUrl = function() {
        const pathname = window.location.pathname;
        const idx = pathname.toLowerCase().indexOf('/backend/public');
        return idx !== -1 ? pathname.substring(0, idx + '/backend/public'.length) : '';
    };

    function handleClockOut(e) {
        if (e) e.preventDefault();

        window.PosDialog.confirm({
                title: 'Clock Out',
                message: 'Are you sure you want to end your active shift and clock out?',
                icon: 'fa-power-off',
                iconType: 'clockout',
                confirmText: 'Clock Out',
                cancelText: 'Stay Logged In',
                confirmType: 'confirm-danger'
            }).then(confirmed => {
                if (confirmed) performLogout();
            });
    }

    function performLogout() {
        try {
            localStorage.removeItem('earthbred_cart');
            localStorage.removeItem('userRole');
            localStorage.removeItem('userName');
        } catch(e) {}
        window.location.href = getBaseUrl() + '/login';
    }

    // Synchronize active account user name across all sidebars and headers
    function syncUserProfileName() {
        const savedName = localStorage.getItem('userName');
        if (savedName) {
            document.querySelectorAll('.user-name, .mgr-user-name, #sidebarUserName, #cashierSidebarUserName').forEach(el => {
                el.textContent = savedName;
            });
        }
        const savedRole = localStorage.getItem('userRole');
        if (savedRole) {
            document.querySelectorAll('.user-id, .mgr-user-role').forEach(el => {
                const roleCapitalized = savedRole.charAt(0).toUpperCase() + savedRole.slice(1);
                if (el.textContent.includes('Staff') || el.textContent.includes('Owner') || el.textContent.includes('Manager')) {
                    el.textContent = roleCapitalized;
                }
            });
        }
    }
    syncUserProfileName();

    // Attach listener to any clock out buttons/elements on the current page
    const selectors = ['.clock-out', '.mgr-clock-out', '#clockOutBtn', '#sidebarClockOut', '[data-action="clock-out"]'];
    selectors.forEach(selector => {
        document.querySelectorAll(selector).forEach(btn => {
            btn.style.cursor = 'pointer';
            btn.addEventListener('click', handleClockOut);
        });
    });
});
