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

    disableEditorActions();

    // Fallback for package registration order differences across Elementor versions.
    if (document.readyState !== 'complete') {
        window.addEventListener('load', disableEditorActions, { once: true });
    }
})();
