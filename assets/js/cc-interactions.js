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

    var copyFeedbackTimers = new WeakMap();

    function showCopyField(container, status, url) {
        var field = container.querySelector('[data-cc-manual-copy]');
        if (!field) {
            field = document.createElement('input');
            field.type = 'url';
            field.readOnly = true;
            field.setAttribute('aria-label', ccInteractionText.copyManually);
            field.setAttribute('data-cc-manual-copy', '');
            status.parentElement.appendChild(field);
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
        window.clearTimeout(copyFeedbackTimers.get(container));

        if (button.dataset.ccShareAction === 'native' && navigator.share) {
            navigator.share({ title: container.dataset.ccShareTitle, url: url }).catch(function (error) {
                if (error.name !== 'AbortError') {
                    status.textContent = ccInteractionText.shareError;
                }
            });
        } else if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(url).then(function () {
                status.textContent = ccInteractionText.copied;
                if (container.classList.contains('cc-copy-link')) {
                    window.clearTimeout(copyFeedbackTimers.get(container));
                    var field = container.querySelector('[data-cc-manual-copy]');
                    if (field) {
                        field.remove();
                    }
                    copyFeedbackTimers.set(container, window.setTimeout(function () {
                        status.textContent = '';
                    }, 3000));
                }
            }).catch(function () {
                showCopyField(container, status, url);
            });
        } else {
            showCopyField(container, status, url);
        }
    });

    var readerSession = null;
    var appreciationGroups = new Map();

    function voteRequest(url, reaction) {
        var options = { credentials: 'same-origin', cache: 'no-store' };
        if (reaction !== undefined) {
            options.method = 'POST';
            options.headers = { 'Content-Type': 'application/json', 'X-CC-Appreciation': '1' };
            options.body = JSON.stringify({ reaction: reaction });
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
        var reaction = data.reaction === undefined && data.voted ? 'laugh' : data.reaction;
        var counts = data.counts || { laugh: data.count };
        container.querySelectorAll('[data-cc-vote-count]').forEach(function (count) {
            var total = counts[count.dataset.ccVoteCount || 'laugh'];
            if (typeof total === 'number') {
                count.textContent = total.toLocaleString(document.documentElement.lang || undefined);
            }
        });
        container.querySelectorAll('[data-cc-appreciate]').forEach(function (button) {
            button.setAttribute('aria-pressed', String((button.dataset.ccAppreciate || 'laugh') === reaction));
        });
        container.querySelector('[data-cc-vote-status]').textContent = message || '';
    }

    document.querySelectorAll('[data-cc-appreciation]').forEach(function (container) {
        var url = container.dataset.ccAppreciation;
        if (!appreciationGroups.has(url)) {
            appreciationGroups.set(url, []);
        }
        appreciationGroups.get(url).push(container);
    });

    appreciationGroups.forEach(function (containers, url) {
        var pending = false;
        var status = voteRequest(url).then(function (data) {
            containers.forEach(function (container) {
                setAppreciation(container, data);
            });
        }).catch(function () {
            // The rendered count remains available if the status request fails.
        });

        containers.forEach(function (container) {
            var buttons = container.querySelector('.cc-reaction-buttons');
            if (buttons) {
                buttons.hidden = false;
            }
            container.querySelectorAll('[data-cc-appreciate]').forEach(function (button) {
                button.hidden = false;
                button.disabled = false;
            });

            container.addEventListener('click', function (event) {
                var button = event.target.closest('[data-cc-appreciate]');
                if (!button || pending) {
                    return;
                }
                pending = true;
                button.setAttribute('aria-busy', 'true');
                if (!readerSession) {
                    var sessionUrl = new URL(url, document.baseURI);
                    sessionUrl.searchParams.set('session', '1');
                    readerSession = voteRequest(sessionUrl.href);
                }
                Promise.all([status, readerSession]).then(function () {
                    var selected = button.getAttribute('aria-pressed') === 'true';
                    return voteRequest(url, selected ? null : (button.dataset.ccAppreciate || 'laugh'));
                }).then(function (data) {
                    containers.forEach(function (sameComic) {
                        var message = data.reaction ? ccInteractionText.thanks : ccInteractionText.voteRemoved;
                        setAppreciation(sameComic, data, sameComic === container ? message : '');
                    });
                }).catch(function (error) {
                    readerSession = null;
                    container.querySelector('[data-cc-vote-status]').textContent = error.message || ccInteractionText.voteError;
                }).finally(function () {
                    pending = false;
                    button.removeAttribute('aria-busy');
                });
            });
        });
    });

    document.addEventListener('cc:content', function (event) { activateSharing(event.detail); });
    activateSharing(document);
    document.querySelectorAll('[data-cc-rotation]').forEach(refreshRotation);
}());
