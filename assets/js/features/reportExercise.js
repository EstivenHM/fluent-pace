(function () {
    'use strict';

    var engine = window.FluentPaceEngine;
    if (!engine || !engine.hooks) {
        return;
    }

    function resolveBaseUrl(payload) {
        if (typeof window.BASE_URL === 'string' && window.BASE_URL !== '') {
            return window.BASE_URL.replace(/\/+$/, '');
        }
        if (payload && typeof payload.dashboardUrl === 'string' && payload.dashboardUrl.indexOf('/dashboard') !== -1) {
            return payload.dashboardUrl.replace(/\/dashboard\/?$/, '');
        }
        if (payload && typeof payload.completeUrl === 'string' && payload.completeUrl.indexOf('/api/') !== -1) {
            return payload.completeUrl.replace(/\/api\/.*$/, '');
        }
        return '';
    }

    function resolveLessonSlug(data) {
        if (data.exercise && typeof data.exercise._lesson_slug === 'string' && data.exercise._lesson_slug.trim() !== '') {
            return data.exercise._lesson_slug.trim();
        }
        if (data.payload && typeof data.payload.slug === 'string' && data.payload.slug.trim() !== '') {
            return data.payload.slug.trim();
        }
        return '';
    }

    engine.hooks.on('exerciseRendered', function (data) {
        if (!data || typeof data !== 'object' || !data.container) {
            return;
        }

        var container = data.container;
        if (container.querySelector('[data-report-exercise]')) {
            return;
        }

        var slug = resolveLessonSlug(data);
        var key = typeof data.key === 'string' ? data.key.trim() : '';
        var baseUrl = resolveBaseUrl(data.payload);

        var url = baseUrl
            + '/feedback?lesson=' + encodeURIComponent(slug)
            + '&exercise=' + encodeURIComponent(key)
            + '&category=content_error';

        var wrap = document.createElement('div');
        wrap.setAttribute('data-report-exercise', '1');
        wrap.style.marginTop = '0.85rem';
        wrap.style.textAlign = 'right';

        var link = document.createElement('a');
        link.href = url;
        link.target = '_blank';
        link.rel = 'noopener';
        link.textContent = 'Reportar ejercicio';
        link.style.fontSize = '0.82rem';
        link.style.color = 'var(--fp-muted)';
        link.style.textDecoration = 'underline';
        link.style.textUnderlineOffset = '2px';

        wrap.appendChild(link);
        container.appendChild(wrap);
    });
})();
