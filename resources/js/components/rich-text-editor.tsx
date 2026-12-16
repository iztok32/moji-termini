import { EditorContent, useEditor, useEditorState } from '@tiptap/react';
import type { Editor } from '@tiptap/react';
import StarterKit from '@tiptap/starter-kit';
import {
    Bold,
    Heading2,
    Heading3,
    Italic,
    Link2,
    List,
    ListOrdered,
    Minus,
    Redo2,
    TextQuote,
    Underline,
    Undo2,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';

/**
 * Urejevalnik oblikovanega besedila (naslovi, krepko, seznami, povezave). Vrne HTML; strežnik ga
 * pred shranjevanjem očisti (App\Support\RichText).
 */
export default function RichTextEditor({
    id,
    value,
    onChange,
    invalid,
}: {
    id?: string;
    value: string;
    onChange: (html: string) => void;
    invalid?: boolean;
}) {
    const editor = useEditor({
        immediatelyRender: false,
        extensions: [
            StarterKit.configure({
                heading: { levels: [2, 3] },
                code: false,
                codeBlock: false,
                link: {
                    openOnClick: false,
                    autolink: true,
                    defaultProtocol: 'https',
                },
            }),
        ],
        content: value,
        editorProps: {
            attributes: {
                ...(id ? { id } : {}),
                class: 'rich-text min-h-40 max-h-96 overflow-y-auto px-3 py-2 outline-none',
            },
        },
        onUpdate: ({ editor }) =>
            onChange(editor.isEmpty ? '' : editor.getHTML()),
    });

    return (
        <div
            className={cn(
                'rounded-md border border-input shadow-xs focus-within:border-ring focus-within:ring-[3px] focus-within:ring-ring/50',
                invalid && 'border-destructive',
            )}
        >
            {editor && <Toolbar editor={editor} />}
            <EditorContent editor={editor} />
        </div>
    );
}

function Toolbar({ editor }: { editor: Editor }) {
    const state = useEditorState({
        editor,
        selector: ({ editor: e }) => ({
            bold: e.isActive('bold'),
            italic: e.isActive('italic'),
            underline: e.isActive('underline'),
            h2: e.isActive('heading', { level: 2 }),
            h3: e.isActive('heading', { level: 3 }),
            bullet: e.isActive('bulletList'),
            ordered: e.isActive('orderedList'),
            quote: e.isActive('blockquote'),
            link: e.isActive('link'),
            canUndo: e.can().undo(),
            canRedo: e.can().redo(),
        }),
    });
    const chain = () => editor.chain().focus();

    const setLink = () => {
        if (state.link) {
            chain().extendMarkRange('link').unsetLink().run();

            return;
        }

        const url = window.prompt(t('Naslov povezave (https://…)'));

        if (url) {
            chain()
                .extendMarkRange('link')
                .setLink({
                    href: /^(https?:|mailto:|tel:)/i.test(url)
                        ? url
                        : `https://${url}`,
                })
                .run();
        }
    };

    return (
        <div className="flex flex-wrap items-center gap-0.5 border-b p-1">
            <ToolButton
                icon={Heading2}
                label={t('Velik naslov')}
                active={state.h2}
                onClick={() => chain().toggleHeading({ level: 2 }).run()}
            />
            <ToolButton
                icon={Heading3}
                label={t('Podnaslov')}
                active={state.h3}
                onClick={() => chain().toggleHeading({ level: 3 }).run()}
            />
            <Divider />
            <ToolButton
                icon={Bold}
                label={t('Krepko')}
                active={state.bold}
                onClick={() => chain().toggleBold().run()}
            />
            <ToolButton
                icon={Italic}
                label={t('Ležeče')}
                active={state.italic}
                onClick={() => chain().toggleItalic().run()}
            />
            <ToolButton
                icon={Underline}
                label={t('Podčrtano')}
                active={state.underline}
                onClick={() => chain().toggleUnderline().run()}
            />
            <Divider />
            <ToolButton
                icon={List}
                label={t('Seznam')}
                active={state.bullet}
                onClick={() => chain().toggleBulletList().run()}
            />
            <ToolButton
                icon={ListOrdered}
                label={t('Oštevilčen seznam')}
                active={state.ordered}
                onClick={() => chain().toggleOrderedList().run()}
            />
            <ToolButton
                icon={TextQuote}
                label={t('Citat')}
                active={state.quote}
                onClick={() => chain().toggleBlockquote().run()}
            />
            <ToolButton
                icon={Minus}
                label={t('Ločilna črta')}
                onClick={() => chain().setHorizontalRule().run()}
            />
            <ToolButton
                icon={Link2}
                label={state.link ? t('Odstrani povezavo') : t('Povezava')}
                active={state.link}
                onClick={setLink}
            />
            <Divider />
            <ToolButton
                icon={Undo2}
                label={t('Razveljavi')}
                disabled={!state.canUndo}
                onClick={() => chain().undo().run()}
            />
            <ToolButton
                icon={Redo2}
                label={t('Uveljavi')}
                disabled={!state.canRedo}
                onClick={() => chain().redo().run()}
            />
        </div>
    );
}

function ToolButton({
    icon: Icon,
    label,
    active,
    disabled,
    onClick,
}: {
    icon: LucideIcon;
    label: string;
    active?: boolean;
    disabled?: boolean;
    onClick: () => void;
}) {
    return (
        <button
            type="button"
            title={label}
            aria-label={label}
            aria-pressed={active}
            disabled={disabled}
            // Urejevalnik obdrži fokus in izbiro (sicer se izgubi prvi vtipkani znak)
            onMouseDown={(e) => e.preventDefault()}
            onClick={onClick}
            className={cn(
                'flex size-8 items-center justify-center rounded text-muted-foreground transition hover:bg-accent hover:text-foreground disabled:pointer-events-none disabled:opacity-40',
                active && 'bg-accent text-foreground',
            )}
        >
            <Icon className="size-4" />
        </button>
    );
}

function Divider() {
    return <span className="mx-1 h-5 w-px bg-border" />;
}
