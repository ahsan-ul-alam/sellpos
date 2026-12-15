import { router } from '@inertiajs/vue3';
import { reactive, watch } from 'vue';

/**
 * Keep list filters in the URL: any change reloads the page data (debounced for typing).
 */
export function useFilters<T extends Record<string, string>>(
    url: string,
    initial: T,
) {
    const filters = reactive({ ...initial }) as T;
    let timer: ReturnType<typeof setTimeout> | undefined;

    watch(
        () => ({ ...filters }),
        () => {
            clearTimeout(timer);
            timer = setTimeout(() => {
                const query = Object.fromEntries(
                    Object.entries(filters).filter(([, v]) => v !== ''),
                );

                router.get(url, query, {
                    preserveState: true,
                    preserveScroll: true,
                    replace: true,
                });
            }, 300);
        },
    );

    function reset() {
        for (const key of Object.keys(filters)) {
            (filters as Record<string, string>)[key] = '';
        }
    }

    return { filters, reset };
}
