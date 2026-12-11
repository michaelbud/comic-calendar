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

    function activateSharing(root) {
        root.querySelectorAll('[data-cc-share-action]').forEach(function (button) {
            button.hidden = button.dataset.ccShareAction === 'native' && !navigator.share;
        });
    }

    function showCopyField(container, status, url) {
        var field = container.querySelector('[data-cc-manual-copy]');
        if (!field) {
            field = document.createElement('input');
            field.type = 'url';
            field.readOnly = true;
            field.setAttribute('aria-label', ccInteractionText.copyManually);
            field.setAttribute('data-cc-manual-copy', '');
            container.appendChild(field);
        }
        field.value = url;
        status.textContent = ccInteractionText.copyManually;
        field.focus();
        field.select();
    }

    document.addEventListener('click', function (event) {
        var button = event.target.closest('[data-cc-share-action]');
        if (!button) {
            return;
        }
        var container = button.closest('[data-cc-share-url]');
        var status = container.querySelector('[data-cc-share-feedback]');
        var url = container.dataset.ccShareUrl;

        if (button.dataset.ccShareAction === 'native' && navigator.share) {
            navigator.share({ title: container.dataset.ccShareTitle, url: url }).catch(function (error) {
                if (error.name !== 'AbortError') {
                    status.textContent = ccInteractionText.shareError;
                }
            });
        } else if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(url).then(function () {
                status.textContent = ccInteractionText.copied;
            }).catch(function () {
                showCopyField(container, status, url);
            });
        } else {
            showCopyField(container, status, url);
        }
    });

    var readerSession = null;
    var appreciationStatuses = new Map();

    function voteRequest(url, write) {
        var options = { credentials: 'same-origin', cache: 'no-store' };
        if (write) {
            options.method = 'POST';
            options.headers = { 'Content-Type': 'application/json', 'X-CC-Appreciation': '1' };
            options.body = '{}';
        }
        return fetch(url, options).then(function (response) {
            return response.json().then(function (data) {
                if (!response.ok) {
                    throw new Error(data.message || ccInteractionText.voteError);
                }
                return data;
            });
        });
    }

    function setAppreciation(container, data, message) {
        var button = container.querySelector('[data-cc-appreciate]');
        var count = container.querySelector('[data-cc-vote-count]');
        if (count && typeof data.count === 'number') {
            count.textContent = data.count.toLocaleString(document.documentElement.lang || undefined);
        }
        button.setAttribute('aria-pressed', data.voted ? 'true' : 'false');
        container.querySelector('[data-cc-vote-status]').textContent = message || '';
    }

    document.querySelectorAll('[data-cc-appreciate]').forEach(function (button) {
        var container = button.closest('[data-cc-appreciation]');
        var url = container.dataset.ccAppreciation;
        button.hidden = false;
        if (!appreciationStatuses.has(url)) {
            appreciationStatuses.set(url, voteRequest(url, false));
        }
        appreciationStatuses.get(url).then(function (data) {
            if (!button.hasAttribute('aria-busy') && button.getAttribute('aria-pressed') !== 'true') {
                setAppreciation(container, data);
            }
        }).catch(function () {
            // The rendered count remains available if the status request fails.
        });

        button.addEventListener('click', function () {
            if (button.getAttribute('aria-busy') === 'true' || button.getAttribute('aria-pressed') === 'true') {
                return;
            }
            button.setAttribute('aria-busy', 'true');
            if (!readerSession) {
                var sessionUrl = new URL(url, document.baseURI);
                sessionUrl.searchParams.set('session', '1');
                readerSession = voteRequest(sessionUrl.href, false).catch(function (error) {
                    readerSession = null;
                    throw error;
                });
            }
            readerSession.then(function () {
                return voteRequest(url, true);
            }).then(function (data) {
                document.querySelectorAll('[data-cc-appreciation]').forEach(function (sameComic) {
                    if (sameComic.dataset.ccAppreciation === url) {
                        setAppreciation(sameComic, data, sameComic === container ? ccInteractionText.thanks : '');
                    }
                });
            }).catch(function (error) {
                readerSession = null;
                container.querySelector('[data-cc-vote-status]').textContent = error.message || ccInteractionText.voteError;
            }).finally(function () {
                button.removeAttribute('aria-busy');
            });
        });
    });

    document.addEventListener('cc:content', function (event) { activateSharing(event.detail); });
    activateSharing(document);
    document.querySelectorAll('[data-cc-rotation]').forEach(refreshRotation);
}());
