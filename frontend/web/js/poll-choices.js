(function () {
    'use strict';
    document.querySelectorAll('.poll-choices').forEach(function (group) {
        var limit = Number(group.dataset.limit);
        var boxes = group.querySelectorAll('input[type="checkbox"]');
        var counter = group.querySelector('.poll-choices-actions b');
        var button = group.querySelector('button');
        var message = group.querySelector('.poll-choices-message');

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
        button.addEventListener('click', function () {
            if (button.type === 'button') {
                message.textContent = group.dataset.previewMessage;
            }
        });
        update();
        window.addEventListener('pageshow', update);
    });
})();
