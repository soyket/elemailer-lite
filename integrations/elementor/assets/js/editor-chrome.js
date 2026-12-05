(function () {
    'use strict';

    /*
     * Central list of Elementor app-bar actions that do not apply to email
     * templates. Elementor has no PHP filter for individual app-bar actions,
     * so Elemailer overwrites these menu registrations with visible: false.
     * The IDs and groups below are Elementor's internal menu registrations.
     */
    var disabledActions = [
        { menu: 'toolsMenu', method: 'registerToggleAction', id: 'toggle-angie' },
        { menu: 'toolsMenu', method: 'registerToggleAction', id: 'open-design-system-toolbar' },
        { menu: 'mainMenu', method: 'registerToggleAction', id: 'toggle-site-settings', group: 'default' },
        { menu: 'mainMenu', method: 'registerAction', id: 'open-theme-builder', group: 'default' },
        { menu: 'mainMenu', method: 'registerLink', id: 'app-bar-connect', group: 'exits' }
    ];

    var elemailerCategory = 'elemailer-template-builder-fields';
    var panelElementsFilterRegistered = false;

    /*
     * Elementor's widget-creation search footer/empty state renders only when
     * these Marionette templates exist. Removing the templates makes
     * Elementor empty that region itself, instead of hiding a rendered CTA by
     * class name.
     */
    var widgetCreationTemplates = [
        'tmpl-elementor-panel-elements-widget-creation-empty-state',
        'tmpl-elementor-panel-elements-widget-creation-search-footer'
    ];

    /*
     * Elementor's V2 editing panel reads the sticky Pro promotion from
     * elementor.config.editingPanelStickyPromotion. PHP removes that data for
     * Elemailer documents; this guard covers load-order/template paths where
     * the config value is still present when the panel renders.
     */
    function removeStickyPromotionConfig() {
        if (window.elementor && elementor.config) {
            delete elementor.config.editingPanelStickyPromotion;
        }
    }

    function disableEditorActions() {
        var appBar = window.elementorV2 && window.elementorV2.editorAppBar;

        if (!appBar) {
            return;
        }

        disabledActions.forEach(function (action) {
            var menu = appBar[action.menu];

            if (!menu || typeof menu[action.method] !== 'function') {
                return;
            }

            menu[action.method]({
                id: action.id,
                group: action.group,
                overwrite: true,
                props: { visible: false }
            });
        });

        replaceHelpCenter(appBar);
    }

    function removeWidgetCreationTemplates() {
        widgetCreationTemplates.forEach(function (templateId) {
            var template = document.getElementById(templateId);

            if (template) {
                template.remove();
            }

            if (window.Marionette && Marionette.TemplateCache && Marionette.TemplateCache.templateCache) {
                delete Marionette.TemplateCache.templateCache['#' + templateId];
                delete Marionette.TemplateCache.templateCache[templateId];
            }
        });
    }

    function isElemailerPanelElement(model) {
        var categories = model && typeof model.get === 'function' ? model.get('categories') : null;

        return Array.isArray(categories) && categories.indexOf(elemailerCategory) !== -1;
    }

    function filterPanelElements(regionViews) {
        var collection;

        removeWidgetCreationTemplates();

        /*
         * Elementor's search view filters the elements collection by title and
         * keywords, not by panel category. Keep only Elemailer-category models
         * so promotion/integration entries cannot reappear during search.
         */
        collection = regionViews && regionViews.elements && regionViews.elements.options && regionViews.elements.options.collection;
        if (collection && typeof collection.filter === 'function' && typeof collection.reset === 'function') {
            collection.reset(collection.filter(isElemailerPanelElement));
        }

        return regionViews;
    }

    function registerPanelElementsFilter() {
        if (panelElementsFilterRegistered || !window.elementor || !elementor.hooks || typeof elementor.hooks.addFilter !== 'function') {
            return;
        }

        elementor.hooks.addFilter('panel/elements/regionViews', filterPanelElements);
        panelElementsFilterRegistered = true;
        removeWidgetCreationTemplates();
    }

    function replaceHelpCenter(appBar) {
        var mainMenu = appBar.mainMenu;
        var icons = window.elementorV2 && window.elementorV2.icons;

        if (!mainMenu || typeof mainMenu.registerLink !== 'function') {
            return;
        }

        // Keep the Help Center position, but send Elemailer users to Elemailer docs.
        mainMenu.registerLink({
            id: 'open-help-center',
            group: 'help',
            overwrite: true,
            props: {
                title: 'Help Center',
                href: 'https://elemailer.com/documentation/',
                target: '_blank',
                icon: icons && icons.HelpIcon
            }
        });
    }

    removeStickyPromotionConfig();
    disableEditorActions();
    registerPanelElementsFilter();
    window.addEventListener('elementor:init', function () {
        removeStickyPromotionConfig();
        registerPanelElementsFilter();
    }, { once: true });

    // Fallback for package registration order differences across Elementor versions.
    if (document.readyState !== 'complete') {
        window.addEventListener('load', function () {
            removeStickyPromotionConfig();
            disableEditorActions();
            registerPanelElementsFilter();
        }, { once: true });
    }
})();
