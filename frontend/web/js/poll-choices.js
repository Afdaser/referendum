(function () {
    'use strict';
    document.querySelectorAll('.poll-choices').forEach(function (group) {
        var limit = Number(group.dataset.limit);
        var boxes = group.querySelectorAll('input[type="checkbox"]');
        var counter = group.querySelector('[data-choice-count]');
        var button = group.querySelector('button');
        var message = group.querySelector('[data-choice-message]');

        function update() {
            var count = group.querySelectorAll('input:checked').length;
            boxes.forEach(function (box) {
                box.disabled = !box.checked && count >= limit;
            });
            counter.textContent = count;
            button.disabled = count === 0;
            message.textContent = count >= limit && limit < boxes.length ? group.dataset.limitMessage : '';
        }

        group.addEventListener('change', update);
        if (group.dataset.previewMessage) {
            button.addEventListener('click', function () {
                message.textContent = group.dataset.previewMessage;
            });
        }
        update();
        window.addEventListener('pageshow', update);
    });
})();
