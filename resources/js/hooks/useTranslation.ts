import { usePage } from '@inertiajs/react';
import { SharedPageProps } from '../types';

function resolveTranslation(source: Record<string, unknown>, key: string): string {
    const parts = key.split('.');
    let value: unknown = source;

    for (const part of parts) {
        if (value && typeof value === 'object' && part in (value as Record<string, unknown>)) {
            value = (value as Record<string, unknown>)[part];
        } else {
            return key;
        }
    }

    return typeof value === 'string' ? value : key;
}

export function useTranslation() {
    const { translations, activityLogTranslations, locale, direction } = usePage<SharedPageProps>().props;

    const t = (
        key: string | undefined | null,
        replace?: Record<string, string | number>,
    ): string => {
        if (!key) {
            return '';
        }

        let value: string;
        if (key.startsWith('activity_log.')) {
            value = resolveTranslation(activityLogTranslations ?? {}, key.replace(/^activity_log\./, ''));
        } else if (!key.startsWith('global.')) {
            value = key;
        } else {
            value = resolveTranslation(translations, key.replace(/^global\./, ''));
        }

        if (replace) {
            Object.entries(replace).forEach(([token, tokenValue]) => {
                value = value.replaceAll(`:${token}`, String(tokenValue));
            });
        }

        return value;
    };

    return { t, locale, direction };
}
