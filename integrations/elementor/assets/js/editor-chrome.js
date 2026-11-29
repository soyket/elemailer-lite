(function () {
    'use strict';

    /*
     * Central list of Elementor app-bar actions that do not apply to email
     * templates. Elementor has no PHP filter for individual app-bar actions,
     * so Elemailer overwrites these menu registrations with visible: false.
     * The IDs below are Elementor's internal menu action IDs.
     */
    var disabledActions = [
        { menu: 'toolsMenu', id: 'toggle-angie' },
        { menu: 'toolsMenu', id: 'open-design-system-toolbar' }
    ];

    function disableEditorActions() {
        var appBar = window.elementorV2 && window.elementorV2.editorAppBar;

        if (!appBar) {
            return;
        }

        disabledActions.forEach(function (action) {
            var menu = appBar[action.menu];

            if (!menu || typeof menu.registerToggleAction !== 'function') {
                return;
            }

            menu.registerToggleAction({
                id: action.id,
                overwrite: true,
                props: { visible: false }
            });
        });
    }

    disableEditorActions();

    // Fallback for package registration order differences across Elementor versions.
    if (document.readyState !== 'complete') {
        window.addEventListener('load', disableEditorActions, { once: true });
    }
})();
