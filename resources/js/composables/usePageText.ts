import { usePage } from '@inertiajs/vue3';
import type { PageTextItem } from '@/types';

export type UsePageTextReturn = {
    /** One line or one paragraph. */
    text: (field: string) => string;
    /** Paragraphs, or the entries of a list. */
    paragraphs: (field: string) => string[];
    /** Entries with their own fields, such as a title and description. */
    items: (field: string) => PageTextItem[];
};

/**
 * The wording of one of the website's designed pages, which administrators
 * edit under Page text. The fields are listed in config/site_pages.php.
 */
export function usePageText(key: string): UsePageTextReturn {
    const page = usePage();
    const value = (field: string): unknown => page.props.pageText[key]?.[field];

    return {
        text: (field) => (value(field) as string | undefined) ?? '',
        paragraphs: (field) => (value(field) as string[] | undefined) ?? [],
        items: (field) => (value(field) as PageTextItem[] | undefined) ?? [],
    };
}
