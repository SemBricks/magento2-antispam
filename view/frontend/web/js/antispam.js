/**
 * Copyright (c) SemBricks (https://sembricks.com)
 * See LICENSE for license details.
 *
 * Keeps every timer field up to date with the seconds since the page started loading, so whatever way the
 * form is submitted the server sees how long the visitor was on the page. With "inject" it first adds the
 * honeypot and timer fields to the form element (used for the newsletter form).
 */
define([], function () {
    'use strict';

    var started = false;

    function elapsedSeconds() {
        if (window.performance && typeof window.performance.now === 'function') {
            return Math.floor(window.performance.now() / 1000);
        }
        return 0;
    }

    function update() {
        var fields = document.querySelectorAll('input[data-sembricks-antispam-timer]'),
            value = String(elapsedSeconds()),
            i;

        for (i = 0; i < fields.length; i++) {
            fields[i].value = value;
        }
    }

    function addInput(form, name, type, attributes) {
        var input;

        if (!name || form.querySelector('input[name="' + name + '"]')) {
            return;
        }
        input = document.createElement('input');
        input.type = type;
        input.name = name;
        input.value = '';
        Object.keys(attributes).forEach(function (key) {
            input.setAttribute(key, attributes[key]);
        });
        form.appendChild(input);
    }

    return function (config, element) {
        if (config && config.inject && element && element.tagName === 'FORM') {
            addInput(element, config.honeypot, 'text', {
                tabindex: '-1',
                autocomplete: 'off',
                'aria-hidden': 'true',
                style: 'position:absolute !important;left:-10000px !important;width:1px;height:1px;'
            });
            addInput(element, config.timer, 'hidden', {'data-sembricks-antispam-timer': '1'});
        }
        update();
        if (!started) {
            started = true;
            window.setInterval(update, 500);
            document.addEventListener('submit', update, true);
        }
    };
});
