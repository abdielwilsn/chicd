import { usePage } from '@inertiajs/vue3';
import type { ComputedRef } from 'vue';
import { computed } from 'vue';
import type { Programme } from '@/lib/siteContent';
import { programmes } from '@/lib/siteContent';
import type { FlagshipProgrammeText } from '@/types';

export type FlagshipProgramme = Programme & FlagshipProgrammeText;

/**
 * The flagship programmes with their names and summaries, which
 * administrators edit under Page text.
 */
export function useFlagshipProgrammes(): ComputedRef<FlagshipProgramme[]> {
    const page = usePage();

    return computed(() =>
        programmes.map((programme, index) => ({
            ...programme,
            ...page.props.site.flagshipProgrammes[index],
        })),
    );
}
