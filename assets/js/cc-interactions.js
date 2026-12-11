(function () {
    'use strict';

    function refreshRotation(element) {
        var expires = Number(element.dataset.ccExpires);
        var delay = expires ? (expires * 1000) - Date.now() : 0;
        if (delay > 0) {
            window.setTimeout(function () { refreshRotation(element); }, Math.min(delay + 200, 2147483647));
            return;
        }

        fetch(element.dataset.ccRotation, { credentials: 'same-origin', cache: 'no-store' })
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('Rotation request failed');
                }
                return response.json();
            })
            .then(function (result) {
                if (element.contains(document.activeElement)) {
                    element.addEventListener('focusout', function () {
                        window.setTimeout(function () { refreshRotation(element); }, 0);
                    }, { once: true });
                    return;
                }
                element.innerHTML = result.html;
                if (result.expires > Math.floor(Date.now() / 1000)) {
                    element.dataset.ccExpires = String(result.expires);
                    refreshRotation(element);
                }
            })
            .catch(function () {
                // The server-rendered selection remains usable when the request fails.
            });
    }

    document.querySelectorAll('[data-cc-rotation]').forEach(refreshRotation);
}());
