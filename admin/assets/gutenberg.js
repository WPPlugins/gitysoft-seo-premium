/**
 * Gitysoft SEO Premium - Gutenberg Block Editor Integration
 * Adds a native Gitysoft SEO panel to the Page / Post Document Settings sidebar.
 */
(function() {
    if (!window.wp || !wp.plugins || !wp.editPost || !wp.element || !wp.data || !wp.components) {
        return;
    }

    var el = wp.element.createElement;
    var useState = wp.element.useState;
    var registerPlugin = wp.plugins.registerPlugin;
    var PluginDocumentSettingPanel = wp.editPost.PluginDocumentSettingPanel;
    var TextControl = wp.components.TextControl;
    var TextareaControl = wp.components.TextareaControl;
    var CheckboxControl = wp.components.CheckboxControl;
    var Button = wp.components.Button;
    var useSelect = wp.data.useSelect;
    var useDispatch = wp.data.useDispatch;

    function GitysoftSeoPanel() {
        var meta = useSelect(function(select) {
            return select('core/editor').getEditedPostAttribute('meta') || {};
        }, []);

        var editPost = useDispatch('core/editor').editPost;

        var title = meta._gseo_title || '';
        var desc = meta._gseo_description || '';
        var keywords = meta._gseo_focus_keywords || '';
        var canonical = meta._gseo_canonical || '';
        var noindex = !!meta._gseo_robots_noindex;
        var nofollow = !!meta._gseo_robots_nofollow;

        var currentPostTitle = useSelect(function(select) {
            return select('core/editor').getEditedPostAttribute('title') || '';
        }, []);

        var currentPostPermalink = useSelect(function(select) {
            return select('core/editor').getPermalink() || window.location.origin;
        }, []);

        var previewState = useState('mobile');
        var previewMode = previewState[0];
        var setPreviewMode = previewState[1];

        function updateMeta(key, value) {
            var newMeta = {};
            newMeta[key] = value;
            editPost({ meta: newMeta });
        }

        // Title progress calculation
        var tLen = title.length;
        var tPct = Math.min(100, Math.round((tLen / 60) * 100));
        var tColor = tLen === 0 ? '#E8E4F2' : (tLen < 35 ? '#F59E0B' : (tLen <= 60 ? '#16A34A' : '#DC2626'));
        var tText = tLen === 0 ? '' : (tLen < 35 ? 'Too short' : (tLen <= 60 ? 'Optimal (Google Ideal)' : 'Too long'));

        // Desc progress calculation
        var dLen = desc.length;
        var dPct = Math.min(100, Math.round((dLen / 160) * 100));
        var dColor = dLen === 0 ? '#E8E4F2' : (dLen < 120 ? '#F59E0B' : (dLen <= 160 ? '#16A34A' : '#DC2626'));
        var dText = dLen === 0 ? '' : (dLen < 120 ? 'Too short' : (dLen <= 160 ? 'Optimal (Google Ideal)' : 'Too long'));

        var previewTitle = title ? title.replace(/%%title%%/g, currentPostTitle).replace(/%%sitename%%/g, 'Gitysoft').replace(/%%sep%%/g, '-') : (currentPostTitle || 'Page Title');
        var previewDesc = desc || 'Please enter a meta description to optimize your page for search engines...';

        return el(
            PluginDocumentSettingPanel,
            {
                name: 'gseo-seo-panel',
                title: 'Gitysoft SEO Premium',
                icon: el('svg', { width: 20, height: 20, viewBox: '0 0 24 24', fill: 'none', stroke: '#7039f9', strokeWidth: 2 },
                    el('path', { d: 'M3 3v18h18' }),
                    el('path', { d: 'm19 9-5 5-4-4-3 3' })
                ),
                className: 'gseo-gutenberg-panel'
            },
            // SERP Snippet Preview Box
            el('div', {
                style: {
                    background: '#FFFFFF',
                    border: '1px solid #DADCE0',
                    borderRadius: previewMode === 'mobile' ? '12px' : '4px',
                    padding: '12px',
                    marginBottom: '16px',
                    boxShadow: '0 1px 4px rgba(32,33,36,0.12)'
                }
            },
                el('div', { style: { display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '8px' } },
                    el('span', { style: { fontSize: '10px', fontWeight: 'bold', color: '#7039f9', textTransform: 'uppercase' } }, 'Google Snippet Preview'),
                    el('div', { style: { display: 'flex', gap: '4px' } },
                        el(Button, {
                            isSmall: true,
                            isPrimary: previewMode === 'mobile',
                            onClick: function() { setPreviewMode('mobile'); }
                        }, '📱 Mobile'),
                        el(Button, {
                            isSmall: true,
                            isPrimary: previewMode === 'desktop',
                            onClick: function() { setPreviewMode('desktop'); }
                        }, '🖥️ Desktop')
                    )
                ),
                el('cite', { style: { fontSize: '11px', color: '#202124', fontStyle: 'normal', display: 'block', overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' } }, currentPostPermalink),
                el('h4', { style: { fontSize: '14px', color: '#1a0dab', margin: '4px 0', fontWeight: '500', lineHeight: '1.3' } }, previewTitle),
                el('p', { style: { fontSize: '12px', color: '#4d5156', margin: '0', lineHeight: '1.4' } }, previewDesc)
            ),

            // Multiple Focus Keywords
            el(TextControl, {
                label: 'Focus Keyphrases (Multiple)',
                value: keywords,
                placeholder: 'e.g. primary keyword, secondary keyword, lsi synonym',
                help: 'Add multiple keywords separated by commas.',
                onChange: function(val) { updateMeta('_gseo_focus_keywords', val); }
            }),

            // SEO Title with Live Progress Bar
            el('div', { style: { marginBottom: '16px' } },
                el(TextControl, {
                    label: 'SEO Title (' + tLen + '/60 chars)',
                    value: title,
                    placeholder: '%%title%% %%sep%% %%sitename%%',
                    onChange: function(val) { updateMeta('_gseo_title', val); }
                }),
                el('div', { style: { width: '100%', height: '4px', background: '#E8E4F2', borderRadius: '2px', marginTop: '4px', overflow: 'hidden' } },
                    el('div', { style: { width: tPct + '%', height: '100%', background: tColor, transition: 'all 0.2s' } })
                ),
                el('div', { style: { fontSize: '11px', color: tColor, fontWeight: '600', marginTop: '3px', textAlign: 'right' } }, tText)
            ),

            // Meta Description with Live Progress Bar
            el('div', { style: { marginBottom: '16px' } },
                el(TextareaControl, {
                    label: 'Meta Description (' + dLen + '/160 chars)',
                    value: desc,
                    rows: 3,
                    placeholder: 'Enter compelling search snippet description...',
                    onChange: function(val) { updateMeta('_gseo_description', val); }
                }),
                el('div', { style: { width: '100%', height: '4px', background: '#E8E4F2', borderRadius: '2px', marginTop: '4px', overflow: 'hidden' } },
                    el('div', { style: { width: dPct + '%', height: '100%', background: dColor, transition: 'all 0.2s' } })
                ),
                el('div', { style: { fontSize: '11px', color: dColor, fontWeight: '600', marginTop: '3px', textAlign: 'right' } }, dText)
            ),

            // Canonical URL
            el(TextControl, {
                label: 'Canonical URL',
                value: canonical,
                placeholder: currentPostPermalink,
                help: 'Leave blank for default URL.',
                onChange: function(val) { updateMeta('_gseo_canonical', val); }
            }),

            // Robots Directives
            el('div', { style: { marginTop: '12px', borderTop: '1px solid #E8E4F2', paddingTop: '12px' } },
                el('div', { style: { fontWeight: '600', fontSize: '12px', color: '#171329', marginBottom: '8px' } }, 'Robots Crawl Rules'),
                el(CheckboxControl, {
                    label: 'Noindex (Block search indexing)',
                    checked: noindex,
                    onChange: function(val) { updateMeta('_gseo_robots_noindex', val); }
                }),
                el(CheckboxControl, {
                    label: 'Nofollow (Do not follow links on page)',
                    checked: nofollow,
                    onChange: function(val) { updateMeta('_gseo_robots_nofollow', val); }
                })
            )
        );
    }

    registerPlugin('gitysoft-seo-editor', {
        render: GitysoftSeoPanel,
        icon: 'chart-area'
    });
})();
