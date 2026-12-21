/**
 * Website builder editor types and helpers. Layout shapes mirror `App\Support\WebsiteBuilder\LayoutNormalizer`;
 * block/template definitions come from `BlockRegistry` / `TemplateRegistry`.
 */

export type BuilderFieldType =
    | 'text'
    | 'textarea'
    | 'richtext'
    | 'link'
    | 'image'
    | 'video_url'
    | 'select'
    | 'number'
    | 'boolean'
    | 'content_category'
    | 'articles'
    | 'list';

export type BuilderFieldDefinition = {
    key: string;
    label: string;
    type: BuilderFieldType;
    translatable: boolean;
    default: any;
    help?: string;
    options?: Array<{ value: string; label: string }>;
    min?: number;
    max?: number;
    fields?: BuilderFieldDefinition[];
    show_if?: { field: string; in: string[] };
};

export type BlockDefinition = {
    type: string;
    label: string;
    description: string;
    icon: string;
    fields: BuilderFieldDefinition[];
};

export type SlotDefinition = {
    key: string;
    label: string;
    positions: string[];
    required: boolean;
    fields: BuilderFieldDefinition[];
};

export type TemplateDefinition = {
    key: string;
    label: string;
    description: string;
    positions: Record<string, string>;
    settings: BuilderFieldDefinition[];
    slots: SlotDefinition[];
};

export type LayoutSection = {
    id: string;
    type: string;
    settings: Record<string, any>;
    translations: Record<string, Record<string, any>>;
    visibility: { hidden: boolean; desktop: boolean; mobile: boolean };
};

export type LayoutSlot = {
    key: string;
    position: string;
    visible: boolean;
    settings: Record<string, any>;
};

export type PageLayout = { schema_version: number; sections: LayoutSection[] };

export type TemplateLayout = {
    schema_version: number;
    settings: Record<string, any>;
    slots: LayoutSlot[];
    sections_above: LayoutSection[];
    sections_below: LayoutSection[];
};

export type EditableLayout = PageLayout | TemplateLayout;

export type SectionArea = 'sections' | 'sections_above' | 'sections_below';

export type BuilderSelection =
    | { kind: 'section'; area: SectionArea; id: string }
    | { kind: 'slot'; key: string }
    | { kind: 'template' }
    | { kind: 'global' }
    | null;

export type RecordOptions = Record<
    'content_category' | 'article',
    Array<{ value: number; label: string }>
>;

export const isTemplateLayout = (
    layout: EditableLayout,
): layout is TemplateLayout => 'slots' in layout;

export const newBuilderId = (): string =>
    Math.random().toString(36).slice(2, 12);

/**
 * Deep copy of JSON layout data. Unlike `structuredClone`, this works on Vue reactive proxies (props, refs).
 */
export const cloneLayoutData = <T>(value: T): T =>
    value === undefined ? value : (JSON.parse(JSON.stringify(value)) as T);

/** Deep copy of a block template with fresh section and list-item ids. */
export const instantiateSection = (template: LayoutSection): LayoutSection => {
    const section = cloneLayoutData(template);
    section.id = newBuilderId();

    return section;
};

/** Duplicate a section, giving it and its list items new ids (and remapping list-item translations). */
export const duplicateSection = (source: LayoutSection): LayoutSection => {
    const copy = cloneLayoutData(source);
    copy.id = newBuilderId();

    Object.entries(copy.settings).forEach(([key, value]) => {
        if (
            !Array.isArray(value) ||
            !value.every(
                (item) => item && typeof item === 'object' && 'id' in item,
            )
        ) {
            return;
        }

        value.forEach((item: { id: string }) => {
            const newId = newBuilderId();

            Object.values(copy.translations).forEach((translation) => {
                if (translation[key]?.[item.id]) {
                    translation[key][newId] = translation[key][item.id];
                    delete translation[key][item.id];
                }
            });

            item.id = newId;
        });
    });

    return copy;
};

export const sectionsIn = (
    layout: EditableLayout,
    area: SectionArea,
): LayoutSection[] =>
    isTemplateLayout(layout)
        ? area === 'sections'
            ? []
            : layout[area]
        : area === 'sections'
          ? layout.sections
          : [];

/** Whether a field should show, given its `show_if` rule against the section's plain settings. */
export const fieldVisible = (
    field: BuilderFieldDefinition,
    settings: Record<string, any>,
): boolean =>
    !field.show_if ||
    field.show_if.in.includes(String(settings[field.show_if.field] ?? ''));

/** First validation message under a path prefix. */
export const errorFor = (
    errors: Record<string, string>,
    path: string,
): string | undefined => errors[path];

export const sectionSummary = (
    section: LayoutSection,
    defaultLocale: string,
): string => {
    const text = section.translations[defaultLocale]?.heading;

    return typeof text === 'string' ? text : '';
};

const isPlainObject = (value: unknown): value is Record<string, any> =>
    typeof value === 'object' && value !== null && !Array.isArray(value);

const asObject = (value: unknown): Record<string, any> =>
    isPlainObject(value) ? value : {};

const coerceSection = (section: LayoutSection): LayoutSection => {
    section.settings = asObject(section.settings);
    section.translations = asObject(section.translations);
    Object.keys(section.translations).forEach((locale) => {
        section.translations[locale] = asObject(section.translations[locale]);
    });

    return section;
};

/**
 * Deep copy of a server layout with empty PHP arrays (`[]`) turned into objects, so keyed values set in the editor
 * survive JSON serialisation.
 */
export const editableCopy = <T extends EditableLayout>(layout: T): T => {
    const copy = cloneLayoutData(layout);

    if (isTemplateLayout(copy)) {
        copy.settings = asObject(copy.settings);
        copy.slots.forEach((slot) => {
            slot.settings = asObject(slot.settings);
        });
        copy.sections_above.forEach(coerceSection);
        copy.sections_below.forEach(coerceSection);
    } else {
        copy.sections.forEach(coerceSection);
    }

    return copy;
};

/** Flattens a locale's translatable values (list items as `list.itemId.field`) for auto-translate. */
export const flattenTranslation = (
    fields: BuilderFieldDefinition[],
    values: Record<string, any> | undefined,
): Record<string, string | null> => {
    const flat: Record<string, string | null> = {};

    fields.forEach((field) => {
        if (field.type === 'list') {
            Object.entries(asObject(values?.[field.key])).forEach(
                ([itemId, item]) => {
                    (field.fields ?? [])
                        .filter((sub) => sub.translatable)
                        .forEach((sub) => {
                            const value = asObject(item)[sub.key];
                            flat[`${field.key}.${itemId}.${sub.key}`] =
                                typeof value === 'string' ? value : null;
                        });
                },
            );

            return;
        }

        if (field.translatable) {
            const value = values?.[field.key];
            flat[field.key] = typeof value === 'string' ? value : null;
        }
    });

    return flat;
};

/** Writes auto-translated values back into a locale's translation object (inverse of `flattenTranslation`). */
export const applyFlatTranslation = (
    target: Record<string, any>,
    flat: Record<string, string | null>,
): void => {
    Object.entries(flat).forEach(([path, value]) => {
        const [key, itemId, sub] = path.split('.');

        if (itemId === undefined || sub === undefined) {
            target[key] = value ?? '';

            return;
        }

        target[key] = asObject(target[key]);
        target[key][itemId] = asObject(target[key][itemId]);
        target[key][itemId][sub] = value ?? '';
    });
};
