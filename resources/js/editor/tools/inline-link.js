/**
 * Inline link tool (the "Link" button on the inline toolbar).
 *
 * Editor.js ships its own inline link tool under the name `link`, but this
 * editor registers the "Link" card block under that same name, which replaces
 * it. With no inline tool allowing <a>, Editor.js stripped every link from
 * headings, lists, quotes, tables and the custom text blocks on save (a block's
 * sanitize rules are the union of its inline tools' rules), and authors had no
 * way to add one. This tool restores it under its own name; its sanitize rule
 * is what lets <a href> survive the save. The server sanitiser still decides
 * which URLs and attributes are kept.
 *
 * Behaviour mirrors the stock tool: select text, press the button (or
 * Ctrl/Cmd+K), type a URL and press Enter. On a selection inside a link the
 * button removes the link.
 */

const ICON_LINK = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 14a5 5 0 0 0 7.07 0l3-3a5 5 0 0 0-7.07-7.07l-1 1"/><path d="M14 10a5 5 0 0 0-7.07 0l-3 3a5 5 0 0 0 7.07 7.07l1-1"/></svg>';
const ICON_UNLINK = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 14a5 5 0 0 0 7.07 0l3-3a5 5 0 0 0-7.07-7.07l-1 1"/><path d="M14 10a5 5 0 0 0-7.07 0l-3 3a5 5 0 0 0 7.07 7.07l1-1"/><line x1="4" y1="4" x2="20" y2="20"/></svg>';

const CSS = {
    button: 'ce-inline-tool',
    buttonActive: 'ce-inline-tool--active',
    buttonModifier: 'ce-inline-tool--link',
    buttonUnlink: 'ce-inline-tool--unlink',
    input: 'ce-inline-tool-input',
    inputShowed: 'ce-inline-tool-input--showed',
};

export default class InlineLink {
    static get isInline() {
        return true;
    }

    static get title() {
        return 'Link';
    }

    static get sanitize() {
        return { a: { href: true } };
    }

    get shortcut() {
        return 'CMD+K';
    }

    constructor({ api }) {
        this.api = api;
        this.button = null;
        this.input = null;
        this.inputOpened = false;
        this.fakeBackground = false;
    }

    render() {
        this.button = document.createElement('button');
        this.button.type = 'button';
        this.button.classList.add(CSS.button, CSS.buttonModifier);
        this.button.innerHTML = ICON_LINK;
        return this.button;
    }

    renderActions() {
        this.input = document.createElement('input');
        this.input.placeholder = 'Add a link';
        this.input.enterKeyHint = 'done';
        this.input.classList.add(CSS.input);
        this.input.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                this.enterPressed(event);
            }
        });
        return this.input;
    }

    surround(range) {
        if (range) {
            // Pressing the button on a linked selection removes the link. (Its
            // URL is edited in the box checkState() opens, then Enter.)
            const anchor = this.api.selection.findParentTag('A');
            if (anchor) {
                this.removeFakeBackground();
                this.api.selection.expandToTag(anchor);
                document.execCommand('unlink');
                this.closeActions();
                this.checkState();
                this.api.toolbar.close();
                return;
            }

            if (this.inputOpened) {
                this.api.selection.restore();
                this.removeFakeBackground();
            } else {
                this.setFakeBackground();
                this.api.selection.save();
            }
        }

        if (this.inputOpened) {
            this.closeActions();
        } else {
            this.openActions(true);
        }
    }

    checkState() {
        const anchor = this.api.selection.findParentTag('A');
        if (anchor) {
            this.button.innerHTML = ICON_UNLINK;
            this.button.classList.add(CSS.buttonUnlink, CSS.buttonActive);
            this.openActions();
            const href = anchor.getAttribute('href');
            this.input.defaultValue = href && href !== 'null' ? href : '';
            this.api.selection.save();
        } else {
            this.button.innerHTML = ICON_LINK;
            this.button.classList.remove(CSS.buttonUnlink, CSS.buttonActive);
        }
        return !!anchor;
    }

    clear() {
        this.closeActions();
    }

    openActions(needFocus = false) {
        this.input.classList.add(CSS.inputShowed);
        if (needFocus) {
            this.input.focus();
        }
        this.inputOpened = true;
    }

    closeActions() {
        if (this.fakeBackground) {
            // Unwrap the fake highlight around the saved range, then put the
            // caret back where the author has it now.
            const selection = window.getSelection();
            const current = selection && selection.rangeCount ? selection.getRangeAt(0).cloneRange() : null;
            this.api.selection.restore();
            this.removeFakeBackground();
            if (current) {
                selection.removeAllRanges();
                selection.addRange(current);
            }
        }
        this.input.classList.remove(CSS.inputShowed);
        this.input.value = '';
        this.inputOpened = false;
    }

    enterPressed(event) {
        const value = (this.input.value || '').trim();
        event.preventDefault();

        if (value === '') {
            this.api.selection.restore();
            document.execCommand('unlink');
            this.closeActions();
            return;
        }

        if (/\s/.test(value)) {
            this.api.notifier.show({ message: 'That link has spaces in it.', style: 'error' });
            return;
        }

        event.stopPropagation();
        event.stopImmediatePropagation();

        this.api.selection.restore();
        this.removeFakeBackground();
        const anchor = this.api.selection.findParentTag('A');
        if (anchor) {
            this.api.selection.expandToTag(anchor);
        }
        document.execCommand('createLink', false, InlineLink.prepareLink(value));

        const selection = window.getSelection();
        if (selection && selection.rangeCount) {
            selection.collapseToEnd();
        }
        this.api.inlineToolbar.close();
    }

    /** Add http:// to bare domains; leave site paths, anchors and schemes alone. */
    static prepareLink(link) {
        if (/^(\w+):(\/\/)?/.test(link)) {
            return link;
        }
        const isPath = /^\/[^/\s]/.test(link);
        const isAnchor = link.startsWith('#');
        const isProtocolRelative = /^\/\/[^/\s]/.test(link);
        return isPath || isAnchor || isProtocolRelative ? link : 'http://' + link;
    }

    setFakeBackground() {
        this.api.selection.setFakeBackground();
        this.fakeBackground = true;
    }

    removeFakeBackground() {
        if (this.fakeBackground) {
            this.api.selection.removeFakeBackground();
            this.fakeBackground = false;
        }
    }
}
