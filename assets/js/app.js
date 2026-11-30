(function () {
    'use strict';

    function getCsrfToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') || '' : '';
    }

    async function apiRequest(url, method, payload) {
        var headers = {
            'Accept': 'application/json',
            'X-CSRF-Token': getCsrfToken()
        };

        var options = {
            method: method,
            credentials: 'same-origin',
            headers: headers
        };

        if (payload !== undefined && payload !== null) {
            headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify(payload);
        }

        var response = await fetch(url, options);
        var data = null;

        try {
            data = await response.json();
        } catch (err) {
            data = { ok: false, error: 'Respuesta inválida del servidor.' };
        }

        if (!response.ok) {
            var message = (data && data.error) ? data.error : 'Error HTTP ' + response.status;
            var error = new Error(message);
            error.status = response.status;
            error.payload = data;
            throw error;
        }

        return data;
    }

    function initMobileNav() {
        var toggle = document.querySelector('[data-nav-toggle]');
        var menu = document.querySelector('[data-nav-menu]');
        if (!toggle || !menu) {
            return;
        }

        toggle.addEventListener('click', function () {
            var isOpen = menu.classList.toggle('is-open');
            toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
    }

    window.FluentPace = {
        getCsrfToken: getCsrfToken,
        apiRequest: apiRequest,
        apiPost: function (url, payload) {
            return apiRequest(url, 'POST', payload);
        },
        apiDelete: function (url, payload) {
            return apiRequest(url, 'DELETE', payload);
        }
    };

    document.addEventListener('DOMContentLoaded', initMobileNav);
})();
