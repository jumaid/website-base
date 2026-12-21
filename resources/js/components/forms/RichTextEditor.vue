<script setup lang="ts">
import {
    Bold,
    Heading2,
    Heading3,
    Italic,
    Link2,
    Link2Off,
    List,
    ListOrdered,
    Minus,
    Quote,
    Redo2,
    Strikethrough,
    Underline,
    Undo2,
} from '@lucide/vue';
import StarterKit from '@tiptap/starter-kit';
import { EditorContent, useEditor } from '@tiptap/vue-3';
import type { Component } from 'vue';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';

/**
 * Shared rich-text editor (Tiptap). Emits HTML; the server sanitises it with `App\Support\RichText`.
 */
const props = withDefaults(
    defineProps<{
        id?: string;
        minHeightClass?: string;
        /** RTL content (e.g. Dhivehi). */
        rtl?: boolean;
    }>(),
    {
        id: undefined,
        minHeightClass: 'min-h-40',
        rtl: false,
    },
);

const model = defineModel<string | null>({ default: '' });

const editor = useEditor({
    content: model.value ?? '',
    extensions: [
        StarterKit.configure({
            heading: { levels: [2, 3, 4] },
            code: false,
            codeBlock: false,
            link: {
                openOnClick: false,
                autolink: true,
                defaultProtocol: 'https',
                HTMLAttributes: { rel: 'noopener noreferrer' },
            },
        }),
    ],
    editorProps: {
        attributes: {
            class: 'rich-text max-w-none px-3 py-2 text-sm focus:outline-none',
        },
    },
    onUpdate: ({ editor: instance }) => {
        model.value = instance.isEmpty ? '' : instance.getHTML();
    },
});

watch(model, (value) => {
    const instance = editor.value;

    if (!instance) {
        return;
    }

    const next = value ?? '';
    const current = instance.isEmpty ? '' : instance.getHTML();

    if (next !== current) {
        instance.commands.setContent(next, { emitUpdate: false });
    }
});

onBeforeUnmount(() => editor.value?.destroy());

const linkEditorOpen = ref(false);
const linkUrl = ref('');

const openLinkEditor = () => {
    linkUrl.value = editor.value?.getAttributes('link').href ?? '';
    linkEditorOpen.value = true;
};

const applyLink = () => {
    const chain = editor.value?.chain().focus().extendMarkRange('link');

    if (!chain) {
        return;
    }

    if (linkUrl.value.trim() === '') {
        chain.unsetLink().run();
    } else {
        chain.setLink({ href: linkUrl.value.trim() }).run();
    }

    linkEditorOpen.value = false;
};

type ToolbarAction = {
    key: string;
    label: string;
    icon: Component;
    isActive?: () => boolean;
    run: () => void;
};

const toolbar = computed<ToolbarAction[][]>(() => {
    const instance = editor.value;

    if (!instance) {
        return [];
    }

    const chain = () => instance.chain().focus();

    return [
        [
            {
                key: 'bold',
                label: 'Bold',
                icon: Bold,
                isActive: () => instance.isActive('bold'),
                run: () => chain().toggleBold().run(),
            },
            {
                key: 'italic',
                label: 'Italic',
                icon: Italic,
                isActive: () => instance.isActive('italic'),
                run: () => chain().toggleItalic().run(),
            },
            {
                key: 'underline',
                label: 'Underline',
                icon: Underline,
                isActive: () => instance.isActive('underline'),
                run: () => chain().toggleUnderline().run(),
            },
            {
                key: 'strike',
                label: 'Strikethrough',
                icon: Strikethrough,
                isActive: () => instance.isActive('strike'),
                run: () => chain().toggleStrike().run(),
            },
        ],
        [
            {
                key: 'h2',
                label: 'Heading',
                icon: Heading2,
                isActive: () => instance.isActive('heading', { level: 2 }),
                run: () => chain().toggleHeading({ level: 2 }).run(),
            },
            {
                key: 'h3',
                label: 'Subheading',
                icon: Heading3,
                isActive: () => instance.isActive('heading', { level: 3 }),
                run: () => chain().toggleHeading({ level: 3 }).run(),
            },
            {
                key: 'bullet',
                label: 'Bulleted list',
                icon: List,
                isActive: () => instance.isActive('bulletList'),
                run: () => chain().toggleBulletList().run(),
            },
            {
                key: 'ordered',
                label: 'Numbered list',
                icon: ListOrdered,
                isActive: () => instance.isActive('orderedList'),
                run: () => chain().toggleOrderedList().run(),
            },
            {
                key: 'quote',
                label: 'Quote',
                icon: Quote,
                isActive: () => instance.isActive('blockquote'),
                run: () => chain().toggleBlockquote().run(),
            },
            {
                key: 'rule',
                label: 'Divider',
                icon: Minus,
                run: () => chain().setHorizontalRule().run(),
            },
        ],
        [
            {
                key: 'link',
                label: 'Link',
                icon: Link2,
                isActive: () => instance.isActive('link'),
                run: openLinkEditor,
            },
            {
                key: 'unlink',
                label: 'Remove link',
                icon: Link2Off,
                run: () => chain().unsetLink().run(),
            },
        ],
        [
            {
                key: 'undo',
                label: 'Undo',
                icon: Undo2,
                run: () => chain().undo().run(),
            },
            {
                key: 'redo',
                label: 'Redo',
                icon: Redo2,
                run: () => chain().redo().run(),
            },
        ],
    ];
});
</script>

<template>
    <div
        class="rounded-md border bg-background focus-within:ring-1 focus-within:ring-ring"
    >
        <div class="flex flex-wrap items-center gap-1 border-b p-1">
            <template v-for="(group, groupIndex) in toolbar" :key="groupIndex">
                <span
                    v-if="groupIndex > 0"
                    class="mx-1 h-5 w-px bg-border"
                    aria-hidden="true"
                />
                <Button
                    v-for="action in group"
                    :key="action.key"
                    type="button"
                    variant="ghost"
                    size="icon-sm"
                    :title="action.label"
                    :aria-label="action.label"
                    :aria-pressed="action.isActive?.() ?? undefined"
                    :class="cn(action.isActive?.() && 'bg-accent')"
                    @click="action.run"
                >
                    <component :is="action.icon" class="size-4" />
                </Button>
            </template>
        </div>

        <div
            v-if="linkEditorOpen"
            class="flex items-center gap-2 border-b bg-muted/40 p-2"
        >
            <Input
                v-model="linkUrl"
                v-focus
                placeholder="https://…"
                class="h-8"
                @keydown.enter.prevent="applyLink"
                @keydown.esc.prevent="linkEditorOpen = false"
            />
            <Button type="button" size="sm" @click="applyLink">Apply</Button>
            <Button
                type="button"
                size="sm"
                variant="ghost"
                @click="linkEditorOpen = false"
            >
                Cancel
            </Button>
        </div>

        <EditorContent
            :id="id"
            :editor="editor"
            :dir="props.rtl ? 'rtl' : undefined"
            :class="cn(minHeightClass, 'cursor-text')"
            @click="editor?.commands.focus()"
        />
    </div>
</template>
