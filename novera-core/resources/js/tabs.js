export function resolveTabIndex(currentIndex, count, key, isRtl) {
    if (count <= 0) {
        return null;
    }

    if (key === 'Home') {
        return 0;
    }

    if (key === 'End') {
        return count - 1;
    }

    if (key === 'ArrowRight') {
        const step = isRtl ? -1 : 1;
        return (currentIndex + step + count) % count;
    }

    if (key === 'ArrowLeft') {
        const step = isRtl ? 1 : -1;
        return (currentIndex + step + count) % count;
    }

    return null;
}

function isRtlWidget(widget, root) {
    const dirEl = typeof widget.closest === 'function' ? widget.closest('[dir]') : null;
    const rawDir = dirEl?.getAttribute('dir') ?? root?.documentElement?.getAttribute?.('dir') ?? '';
    if (rawDir !== '') {
        return rawDir.toLowerCase() === 'rtl';
    }
    return false;
}

export function initTabs(root = document) {
    if (!root || typeof root.querySelectorAll !== 'function') {
        return;
    }

    const widgets = Array.from(root.querySelectorAll('[data-nv-tabs]'));
    for (const widget of widgets) {
        if (widget.getAttribute('data-nv-tabs-ready') === 'true') {
            continue;
        }
        widget.setAttribute('data-nv-tabs-ready', 'true');

        const tabs = Array.from(widget.querySelectorAll('[role="tab"]')).filter(
            (tab) => typeof tab.closest !== 'function' || tab.closest('[data-nv-tabs]') === widget,
        );
        const panels = Array.from(widget.querySelectorAll('[role="tabpanel"]')).filter(
            (panel) => typeof panel.closest !== 'function' || panel.closest('[data-nv-tabs]') === widget,
        );

        if (tabs.length === 0) {
            continue;
        }

        const activate = (targetIndex, moveFocus = false) => {
            const activeTab = tabs[targetIndex];
            if (!activeTab) {
                return;
            }
            const activePanelId = activeTab.getAttribute('aria-controls');

            tabs.forEach((tab, idx) => {
                const selected = idx === targetIndex;
                tab.setAttribute('aria-selected', selected ? 'true' : 'false');
                tab.setAttribute('tabindex', selected ? '0' : '-1');
            });

            panels.forEach((panel, idx) => {
                const panelId = panel.getAttribute('id');
                const shouldShow = activePanelId ? panelId === activePanelId : idx === targetIndex;
                if (shouldShow) {
                    panel.removeAttribute('hidden');
                } else {
                    panel.setAttribute('hidden', '');
                }
            });

            if (moveFocus && typeof activeTab.focus === 'function') {
                activeTab.focus();
            }
        };

        tabs.forEach((tab, idx) => {
            tab.addEventListener('click', () => {
                activate(idx, false);
            });

            tab.addEventListener('keydown', (event) => {
                const nextIdx = resolveTabIndex(idx, tabs.length, event.key, isRtlWidget(widget, root));
                if (nextIdx === null) {
                    return;
                }
                event.preventDefault();
                activate(nextIdx, true);
            });
        });
    }
}
