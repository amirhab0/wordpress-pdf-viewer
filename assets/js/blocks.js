(function (wp) {
    if (!wp || !wp.blocks || !wp.element || !wp.serverSideRender) return;

    const el = wp.element.createElement;
    const Fragment = wp.element.Fragment;
    const { registerBlockType } = wp.blocks;
    const { InspectorControls } = wp.blockEditor;
    const { PanelBody, RangeControl, ToggleControl, TextControl } = wp.components;
    const ServerSideRender = wp.serverSideRender;

    registerBlockType('pdf-document-manager/library', {
        title: 'کتابخانه اسناد PDF',
        description: 'فهرست قابل جستجو و دسته‌بندی اسناد منتشرشده را نمایش می‌دهد.',
        icon: 'media-document',
        category: 'widgets',
        attributes: {
            perPage: { type: 'number', default: 12 },
            showSearch: { type: 'boolean', default: true },
            showCategories: { type: 'boolean', default: true },
            showDescription: { type: 'boolean', default: true }
        },
        edit: function (props) {
            const attrs = props.attributes;
            return el(Fragment, {},
                el(InspectorControls, {},
                    el(PanelBody, { title: 'تنظیمات کتابخانه', initialOpen: true },
                        el(RangeControl, {
                            label: 'تعداد سند در هر صفحه',
                            value: attrs.perPage,
                            min: 1,
                            max: 100,
                            onChange: function (value) { props.setAttributes({ perPage: value }); }
                        }),
                        el(ToggleControl, {
                            label: 'نمایش جستجو',
                            checked: attrs.showSearch,
                            onChange: function (value) { props.setAttributes({ showSearch: value }); }
                        }),
                        el(ToggleControl, {
                            label: 'نمایش دسته‌بندی‌ها',
                            checked: attrs.showCategories,
                            onChange: function (value) { props.setAttributes({ showCategories: value }); }
                        }),
                        el(ToggleControl, {
                            label: 'نمایش توضیحات',
                            checked: attrs.showDescription,
                            onChange: function (value) { props.setAttributes({ showDescription: value }); }
                        })
                    )
                ),
                el(ServerSideRender, { block: 'pdf-document-manager/library', attributes: attrs })
            );
        },
        save: function () { return null; }
    });

    registerBlockType('pdf-document-manager/viewer', {
        title: 'نمایشگر سند PDF',
        description: 'یک سند منتشرشده را درون برگه نمایش می‌دهد.',
        icon: 'media-document',
        category: 'widgets',
        attributes: {
            documentId: { type: 'number', default: 0 },
            showTitle: { type: 'boolean', default: true }
        },
        edit: function (props) {
            const attrs = props.attributes;
            return el(Fragment, {},
                el(InspectorControls, {},
                    el(PanelBody, { title: 'تنظیمات نمایشگر', initialOpen: true },
                        el(TextControl, {
                            label: 'شناسه سند',
                            type: 'number',
                            value: attrs.documentId || '',
                            onChange: function (value) { props.setAttributes({ documentId: parseInt(value, 10) || 0 }); }
                        }),
                        el(ToggleControl, {
                            label: 'نمایش عنوان سند',
                            checked: attrs.showTitle,
                            onChange: function (value) { props.setAttributes({ showTitle: value }); }
                        })
                    )
                ),
                attrs.documentId
                    ? el(ServerSideRender, { block: 'pdf-document-manager/viewer', attributes: attrs })
                    : el('p', {}, 'شناسه سند را از تنظیمات بلوک وارد کنید.')
            );
        },
        save: function () { return null; }
    });
})(window.wp);
