/**
 * Format-aware rich text editor attachment.
 *
 * Attaches TinyMCE or EasyMDE to editable areas depending on the editor declared by the selected text format, and
 * detaches it when the format switches to another editor type (e.g. a plain textarea for Plain Text).
 *
 * @author     Loong <loong2460@gmail.com>
 * @copyright  (c) 2026 Muffet Lab
 */

!function ($) {
    "use strict";

    $(document).ready(function () {
        const cfg = window.Gleez && Gleez.settings && Gleez.settings.editor;

        if (!cfg) {
            return;
        }

        $(cfg.selector).each(function () {
            const $textarea = $(this);
            const id = $textarea.attr('id');

            if (!id) {
                return;
            }

            // The format select of the same form declares which editor each format expects, e.g.
            // {"1":"tinymce","2":"textarea","4":"easymde"}
            const $format = $textarea.closest('form').find('select[name="format"][data-editors]');

            function currentEditor() {
                if (!$format.length) {
                    return 'tinymce';
                }

                return $format.data('editors')[$format.val()] || 'textarea';
            }

            function detachTinyMCE() {
                const editor = typeof tinymce !== 'undefined' && tinymce.get(id);

                if (editor) {
                    // Syncs the HTML content back into the textarea
                    editor.remove();
                }
            }

            function detachEasyMDE() {
                const editor = $textarea.data('easymde');

                if (editor) {
                    // Syncs the Markdown content back into the textarea
                    editor.toTextArea();
                    $textarea.removeData('easymde');
                }
            }

            function apply() {
                const type = currentEditor();

                if (type === 'tinymce') {
                    detachEasyMDE();

                    if (typeof tinymce !== 'undefined' && !tinymce.get(id)) {
                        tinymce.init($.extend({}, cfg.init, {selector: '#' + id}));
                    }
                } else if (type === 'easymde') {
                    detachTinyMCE();

                    if (typeof EasyMDE !== 'undefined' && !$textarea.data('easymde')) {
                        $textarea.data('easymde', new EasyMDE($.extend({}, cfg.easymde, {
                            element: $textarea[0]
                        })));
                    }
                } else {
                    detachTinyMCE();
                    detachEasyMDE();
                }
            }

            apply();

            $format.on('change', apply);
        });
    });

}(window.jQuery);
