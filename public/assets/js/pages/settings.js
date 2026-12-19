// pages/settings.js — carga, edición y guardado de ajustes del panel.

import { api, url } from '../api.js';
import { t } from '../i18n.js';
import { toast, copyText } from '../ui.js';

export function init() {
    const root = document.getElementById('settings-root');
    if (!root) {
        return;
    }

    const form = document.getElementById('settings-form');
    const fieldset = document.getElementById('settings-fieldset');
    const saveButton = document.getElementById('settings-save');
    const alertBox = document.getElementById('settings-alert');
    const alertText = document.getElementById('settings-alert-text');
    const retryButton = document.getElementById('settings-retry');
    const apiUrlInput = document.getElementById('settings-api-url');
    const copyButton = document.getElementById('settings-copy-url');

    const siteNameInput = document.getElementById('set-site-name');
    const publicUrlInput = document.getElementById('set-public-url');
    const themeSelect = document.getElementById('set-theme-default');
    const defaultLanguageSelect = document.getElementById('set-default-language');
    const thresholdInput = document.getElementById('set-threshold');
    const retentionInput = document.getElementById('set-retention');
    const sysinfoInput = document.getElementById('set-sysinfo');

    function defaultApiUrl() {
        return url('api');
    }

    function hideAlert() {
        if (alertBox) {
            alertBox.hidden = true;
        }
    }

    function showAlert(message) {
        if (alertBox && alertText) {
            alertText.textContent = message;
            alertBox.hidden = false;
        }
    }

    function fill(settings) {
        if (siteNameInput) {
            siteNameInput.value = settings.site_name ?? '';
        }
        if (publicUrlInput) {
            publicUrlInput.value = settings.public_url ?? '';
        }
        if (themeSelect) {
            themeSelect.value = settings.theme_default === 'light' ? 'light' : 'dark';
        }
        if (defaultLanguageSelect) {
            const value = typeof settings.default_language === 'string' && settings.default_language !== ''
                ? settings.default_language
                : 'es';
            const hasOption = Array.from(defaultLanguageSelect.options).some((option) => option.value === value);
            defaultLanguageSelect.value = hasOption ? value : 'es';
        }
        if (thresholdInput) {
            thresholdInput.value = settings.online_threshold_seconds ?? '';
        }
        if (retentionInput) {
            retentionInput.value = settings.audit_retention_days ?? '';
        }
        if (sysinfoInput) {
            sysinfoInput.value = settings.sysinfo_version ?? '';
        }
    }

    async function load() {
        hideAlert();
        if (fieldset) {
            fieldset.disabled = true;
        }
        if (saveButton) {
            saveButton.disabled = true;
        }
        if (apiUrlInput) {
            apiUrlInput.value = '';
        }
        try {
            const [settings, stats] = await Promise.all([
                api.get('panel/api/settings'),
                api.get('panel/api/stats').catch(() => null),
            ]);
            if (!settings || typeof settings !== 'object') {
                throw new Error(t('err_unexpected_response'));
            }
            fill(settings);
            if (apiUrlInput) {
                apiUrlInput.value = stats && stats.api_url ? String(stats.api_url) : defaultApiUrl();
            }
            if (fieldset) {
                fieldset.disabled = false;
            }
            if (saveButton) {
                saveButton.disabled = false;
            }
        } catch (error) {
            showAlert(error && error.message ? error.message : t('set_load_error'));
            if (apiUrlInput) {
                apiUrlInput.value = defaultApiUrl();
            }
        }
    }

    form?.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!siteNameInput || !thresholdInput || !retentionInput || !sysinfoInput || !themeSelect) {
            return;
        }
        const payload = {
            site_name: siteNameInput.value.trim(),
            public_url: publicUrlInput ? publicUrlInput.value.trim() : '',
            online_threshold_seconds: Number(thresholdInput.value),
            audit_retention_days: Number(retentionInput.value),
            sysinfo_version: Number(sysinfoInput.value),
            theme_default: themeSelect.value === 'light' ? 'light' : 'dark',
            default_language: defaultLanguageSelect ? defaultLanguageSelect.value : 'es',
        };

        if (!payload.site_name) {
            toast(t('set_site_name_required'), 'warning');
            siteNameInput.focus();
            return;
        }
        if (!Number.isFinite(payload.online_threshold_seconds) || payload.online_threshold_seconds < 1) {
            toast(t('set_threshold_invalid'), 'warning');
            thresholdInput.focus();
            return;
        }
        if (!Number.isFinite(payload.audit_retention_days) || payload.audit_retention_days < 1) {
            toast(t('set_retention_invalid'), 'warning');
            retentionInput.focus();
            return;
        }
        if (!Number.isFinite(payload.sysinfo_version) || payload.sysinfo_version < 1) {
            toast(t('set_sysinfo_invalid'), 'warning');
            sysinfoInput.focus();
            return;
        }

        if (saveButton) {
            saveButton.disabled = true;
        }
        try {
            const updated = await api.put('panel/api/settings', payload);
            const merged = updated && typeof updated === 'object' ? { ...payload, ...updated } : payload;
            fill(merged);
            toast(t('toast_settings_saved'), 'success');
            try {
                const stats = await api.get('panel/api/stats');
                if (apiUrlInput && stats && stats.api_url) {
                    apiUrlInput.value = String(stats.api_url);
                }
            } catch (error) {
                // La URL de la API se actualizará en la próxima carga.
            }
        } catch (error) {
            toast(error && error.message ? error.message : t('set_save_error'), 'error');
        } finally {
            if (saveButton) {
                saveButton.disabled = false;
            }
        }
    });

    retryButton?.addEventListener('click', () => {
        load();
    });

    copyButton?.addEventListener('click', () => {
        const value = apiUrlInput ? apiUrlInput.value : '';
        copyText(value, t('toast_api_url_copied'));
    });

    load();
}
