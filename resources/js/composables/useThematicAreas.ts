import { usePage } from '@inertiajs/vue3';
import type { ComputedRef } from 'vue';
import { computed } from 'vue';
import type { ThematicArea } from '@/lib/siteContent';
import { thematicAreas } from '@/lib/siteContent';

/**
 * The thematic areas with any photograph an administrator has put in place
 * of the original.
 */
export function useThematicAreas(): ComputedRef<ThematicArea[]> {
    const page = usePage();

    return computed(() =>
        thematicAreas.map((area) => ({
            ...area,
            image: page.props.site.thematicImages[area.slug] ?? area.image,
        })),
    );
}
