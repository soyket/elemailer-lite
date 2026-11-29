(function () {
    'use strict';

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

    if (document.readyState !== 'complete') {
        window.addEventListener('load', disableEditorActions, { once: true });
    }
})();
