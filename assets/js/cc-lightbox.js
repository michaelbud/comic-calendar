(function () {
    'use strict';

    var dialog = null;
    var frame = null;
    var artwork = null;
    var metadata = null;
    var permalink = null;
    var share = null;
    var previous = null;
    var next = null;
    var close = null;
    var feedback = null;
    var opener = null;
    var items = [];
    var index = 0;
    var current = null;
    var loading = false;
    var openCount = 0;
    var overflow = '';
    var touch = null;

    function element(tag, className, text) {
        var node = document.createElement(tag);
        node.className = className;
        if (text) {
            node.textContent = text;
        }
        return node;
    }

    function button(className, label, symbol, action) {
        var node = element('button', className, symbol);
        node.type = 'button';
        node.setAttribute('aria-label', label);
        node.addEventListener('click', action);
        return node;
    }

    function read(trigger) {
        try {
            return JSON.parse(trigger.dataset.ccLightbox);
        } catch (_error) {
            return null;
        }
    }

    function closeLightbox() {
        if (!dialog) {
            return;
        }
        dialog.remove();
        dialog = null;
        document.body.classList.remove('cc-lightbox-open');
        document.body.style.overflow = overflow;
        document.removeEventListener('keydown', onKeydown);
        document.removeEventListener('focusin', trapFocus);
        if (opener && opener.isConnected) {
            opener.focus();
        }
        opener = null;
    }

    function updateMetadata(data) {
        metadata.replaceChildren();
        if (data.title) {
            metadata.appendChild(element('strong', 'cc-lightbox-title', data.title));
        }
        if (data.date) {
            metadata.appendChild(element('span', 'cc-lightbox-date', data.date));
        }
        if (data.star) {
            metadata.appendChild(element('span', 'cc-lightbox-star', '★ ' + data.star));
        }
        permalink.href = data.permalink;
        share.innerHTML = data.sharing || '';
        document.dispatchEvent(new CustomEvent('cc:content', { detail: share }));
    }

    function display(data) {
        current = data;
        artwork.src = data.image;
        artwork.alt = data.alt;
        updateMetadata(data);
        var chronological = items.length === 1;
        previous.disabled = chronological ? !data.previous : index === 0;
        next.disabled = chronological ? !data.next : index === items.length - 1;
        feedback.textContent = data.title || data.alt;
        if (!dialog.contains(document.activeElement) || document.activeElement.disabled) {
            close.focus();
        }
    }

    function navigate(direction) {
        if (!dialog || loading || (direction < 0 ? previous.disabled : next.disabled)) {
            return;
        }
        if (items.length > 1) {
            index += direction;
            display(items[index]);
            return;
        }

        var target = direction < 0 ? current.previous : current.next;
        var generation = openCount;
        loading = true;
        frame.setAttribute('aria-busy', 'true');
        fetch(target, { credentials: 'same-origin', cache: 'no-store' })
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('Artwork request failed');
                }
                return response.json();
            })
            .then(function (data) {
                if (dialog && generation === openCount) {
                    display(data);
                }
            })
            .catch(function () {
                if (dialog && generation === openCount) {
                    feedback.textContent = ccLightboxText.error;
                }
            })
            .finally(function () {
                if (dialog && generation === openCount) {
                    loading = false;
                    frame.removeAttribute('aria-busy');
                }
            });
    }

    function trapFocus(event) {
        if (dialog && !dialog.contains(event.target)) {
            close.focus();
        }
    }

    function onKeydown(event) {
        if (event.key === 'Escape') {
            event.preventDefault();
            closeLightbox();
        } else if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
            if (event.target.matches('input, textarea')) {
                return;
            }
            event.preventDefault();
            navigate(event.key === 'ArrowLeft' ? -1 : 1);
        } else if (event.key === 'Tab') {
            var controls = dialog.querySelectorAll('button:not([disabled]):not([hidden]), a[href], input:not([hidden])');
            var first = controls[0];
            var last = controls[controls.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    }

    function setupTouch() {
        artwork.addEventListener('touchstart', function (event) {
            if (event.touches.length === 1) {
                touch = { x: event.touches[0].clientX, y: event.touches[0].clientY };
            }
        }, { passive: true });
        artwork.addEventListener('touchend', function (event) {
            if (touch && event.changedTouches.length === 1) {
                var dx = event.changedTouches[0].clientX - touch.x;
                var dy = event.changedTouches[0].clientY - touch.y;
                if (Math.abs(dx) > 45 && Math.abs(dx) > Math.abs(dy) * 1.4) {
                    navigate(dx > 0 ? -1 : 1);
                }
            }
            touch = null;
        }, { passive: true });
        artwork.addEventListener('touchcancel', function () { touch = null; }, { passive: true });
    }

    function open(trigger, data) {
        closeLightbox();
        opener = trigger;
        overflow = document.body.style.overflow;
        loading = false;
        touch = null;
        openCount += 1;

        var group = trigger.closest('[data-cc-lightbox-group]');
        var triggers = group ? Array.from(group.querySelectorAll('[data-cc-lightbox]')).filter(read) : [trigger];
        items = triggers.map(read);
        index = triggers.indexOf(trigger);

        dialog = element('div', 'cc-lightbox-overlay');
        dialog.setAttribute('role', 'dialog');
        dialog.setAttribute('aria-modal', 'true');
        dialog.setAttribute('aria-label', ccLightboxText.dialog);

        frame = element('div', 'cc-lightbox-frame');
        var toolbar = element('div', 'cc-lightbox-toolbar');
        close = button('cc-lightbox-close', ccLightboxText.close, '×', closeLightbox);
        toolbar.appendChild(close);

        artwork = element('img', 'cc-lightbox-artwork');
        artwork.draggable = false;
        setupTouch();

        var footer = element('div', 'cc-lightbox-footer');
        previous = button('cc-lightbox-step', ccLightboxText.previous, '←', function () { navigate(-1); });
        next = button('cc-lightbox-step', ccLightboxText.next, '→', function () { navigate(1); });
        var info = element('div', 'cc-lightbox-info');
        metadata = element('div', 'cc-lightbox-metadata');
        permalink = element('a', 'cc-lightbox-permalink', ccLightboxText.view);
        share = element('div', 'cc-lightbox-share');
        info.append(metadata, permalink, share);
        footer.append(previous, info, next);

        feedback = element('span', 'cc-visually-hidden');
        feedback.setAttribute('role', 'status');
        frame.append(toolbar, artwork, footer, feedback);
        dialog.appendChild(frame);
        dialog.addEventListener('click', function (event) {
            if (event.target === dialog) {
                closeLightbox();
            }
        });
        document.body.appendChild(dialog);
        document.body.classList.add('cc-lightbox-open');
        document.body.style.overflow = 'hidden';
        document.addEventListener('keydown', onKeydown);
        document.addEventListener('focusin', trapFocus);
        display(data);
        close.focus();
    }

    document.addEventListener('click', function (event) {
        if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
            return;
        }
        var trigger = event.target.closest('a[data-cc-lightbox]');
        var data = trigger && read(trigger);
        if (data && data.image) {
            event.preventDefault();
            open(trigger, data);
        }
    });
}());
