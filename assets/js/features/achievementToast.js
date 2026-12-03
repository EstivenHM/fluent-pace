(function () {
    'use strict';

    if (!window.FluentPaceEngine || !window.FluentPaceEngine.hooks) {
        return;
    }

    function removeExistingBanner(summaryEl) {
        if (!summaryEl) {
            return;
        }
        var existing = summaryEl.querySelector('[data-achievements-banner]');
        if (existing && existing.parentNode) {
            existing.parentNode.removeChild(existing);
        }
    }

    function buildAchievementItem(item) {
        var card = document.createElement('div');
        card.style.display = 'flex';
        card.style.alignItems = 'center';
        card.style.gap = '0.75rem';
        card.style.padding = '0.75rem 0.9rem';
        card.style.borderRadius = 'var(--fp-radius, 0.75rem)';
        card.style.backgroundColor = 'var(--fp-surface, #ffffff)';
        card.style.border = '1px solid var(--fp-border, #e2e8f0)';
        card.style.textAlign = 'left';

        var icon = document.createElement('span');
        icon.setAttribute('aria-hidden', 'true');
        icon.style.fontSize = '1.65rem';
        icon.style.lineHeight = '1';
        icon.style.flexShrink = '0';
        icon.textContent = item && typeof item.icon === 'string' && item.icon !== '' ? item.icon : '🏆';

        var copy = document.createElement('div');
        copy.style.minWidth = '0';

        var title = document.createElement('strong');
        title.style.display = 'block';
        title.style.color = 'var(--fp-text, #0f172a)';
        title.style.fontSize = '0.98rem';
        title.textContent = item && typeof item.title === 'string' ? item.title : 'Logro desbloqueado';

        copy.appendChild(title);

        if (item && typeof item.description === 'string' && item.description !== '') {
            var desc = document.createElement('span');
            desc.style.display = 'block';
            desc.style.color = 'var(--fp-text-muted, #475569)';
            desc.style.fontSize = '0.86rem';
            desc.textContent = item.description;
            copy.appendChild(desc);
        }

        card.appendChild(icon);
        card.appendChild(copy);
        return card;
    }

    function renderAchievementsBanner(unlocked) {
        var summaryEl = document.querySelector('[data-lesson-summary]');
        if (!summaryEl) {
            return;
        }

        removeExistingBanner(summaryEl);

        var banner = document.createElement('div');
        banner.setAttribute('data-achievements-banner', '');
        banner.setAttribute('role', 'status');
        banner.setAttribute('aria-live', 'polite');
        banner.style.marginTop = '1.25rem';
        banner.style.padding = '1rem';
        banner.style.borderRadius = 'var(--fp-radius, 0.75rem)';
        banner.style.backgroundColor = 'var(--fp-streak-soft, #fef3c7)';
        banner.style.border = '1px solid var(--fp-streak, #d97706)';

        var heading = document.createElement('p');
        heading.style.margin = '0 0 0.75rem';
        heading.style.fontWeight = '700';
        heading.style.color = 'var(--fp-text, #0f172a)';
        heading.style.fontSize = '0.95rem';
        heading.textContent = unlocked.length === 1
            ? '¡Nuevo logro desbloqueado!'
            : '¡' + unlocked.length + ' nuevos logros desbloqueados!';
        banner.appendChild(heading);

        var list = document.createElement('div');
        list.style.display = 'grid';
        list.style.gap = '0.6rem';

        for (var i = 0; i < unlocked.length; i += 1) {
            list.appendChild(buildAchievementItem(unlocked[i]));
        }

        banner.appendChild(list);

        var actionsRow = summaryEl.querySelector('.fp-actions');
        if (actionsRow && actionsRow.parentNode === summaryEl) {
            summaryEl.insertBefore(banner, actionsRow);
        } else {
            summaryEl.appendChild(banner);
        }
    }

    window.FluentPaceEngine.hooks.on('lessonStarted', function () {
        var summaryEl = document.querySelector('[data-lesson-summary]');
        removeExistingBanner(summaryEl);
    });

    window.FluentPaceEngine.hooks.on('lessonFinished', function (data) {
        var unlocked = data
            && data.response
            && data.response.extras
            && data.response.extras.achievements
            && Array.isArray(data.response.extras.achievements.unlocked)
            ? data.response.extras.achievements.unlocked
            : [];

        if (unlocked.length === 0) {
            return;
        }

        renderAchievementsBanner(unlocked);
    });
})();
