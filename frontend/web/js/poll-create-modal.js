console.log('~/js/poll-create-modal.js?ver:1.0');

$(document).ready(function () {
    try {
        // Цей скрипт підключається тільки на сторінці /site/myPolls,
        // щоб не тягнути логіку створення опитувань на інші сторінки.

        var mode = document.getElementById('choice-mode');
        var limit = document.getElementById('choice-limit');
        var charts = $('#poll-chart-settings');
        var preview = $('#choice-preview');

        function distinctAnswers() {
            return Array.from(new Set(Array.from(mode.form.querySelectorAll('.variant_text'), function (input) {
                return input.value.trim();
            }).filter(Boolean)));
        }

        function updatePreview() {
            if (!mode || mode.value !== '1') return;
            var answers = distinctAnswers();
            preview.empty();
            // Розподіляємо 150 умовних виборів між 100 учасниками без випадкових стрибків.
            var total = answers.length > 1 ? 150 : 100;
            answers.forEach(function (answer, index) {
                var count = Math.round(total * (answers.length - index) * 2 / (answers.length * (answers.length + 1)));
                var row = $('<div class="choice-result">');
                row[0].style.setProperty('--share', count + '%');
                row
                    .append($('<span>').text(answer), $('<strong>').text(count + ' (' + count + '%)'))
                    .appendTo(preview);
            });
            charts.prop('hidden', !answers.length);
        }

        function updateMode() {
            var multiple = mode.value === '1';
            limit.disabled = !multiple;
            document.getElementById('choice-limit-field').hidden = !multiple;
            charts.find('.sub_title_modal:first, .tabs_graphs, .tab_visual').prop('hidden', multiple);
            $('#choice-preview-note, #choice-preview').prop('hidden', !multiple);
            charts.prop('hidden', false);
            if (multiple) updatePreview();
        }
        if (mode) {
            $(mode.form).on('input', '.variant_text', updatePreview);
            mode.addEventListener('change', function () {
                updateMode();
                if (mode.value === '0') refreshChart('0');
            });
            window.addEventListener('pageshow', updateMode);
            updateMode();
        }

        $('#new_poll_next_step1').click(function (event) {
            event.preventDefault();
            if (mode && mode.value === '1') {
                var distinct = distinctAnswers().length;
                var invalid = distinct < 2 || Number(limit.value) > distinct;
                document.querySelector('#choice-limit-field [role=alert]').hidden = !invalid;
                if (invalid || !limit.reportValidity()) {
                    limit.focus();
                    return;
                }
            }
            $('#poll_modal_content_step0').hide();
            $('#poll_modal_content_step1').show();
        });

        $('#new_poll_back_step0').click(function () {
            $('#poll_modal_content_step1').hide();
            $('#poll_modal_content_step0').show();
        });

        $('#btn_create_new_poll').click(function () {
            $('#my_profile_all').children('.modal-dialog')
                .load(window.rfrndm.routes.ajax.create_poll_step_one, function (responseTxt, statusTxt, xhr) {
                    if (statusTxt == 'success') {
                        $('#new_poll_next_step1').click(function () {
                            $('#poll_modal_content_step0').hide();
                            $('#poll_modal_content_step1').show();
                        });

                        $('#new_poll_back_step0').click(function () {
                            $('#poll_modal_content_step1').hide();
                            $('#poll_modal_content_step0').show();
                        });

                        $('#poll-form').on('beforeSubmit', function () {
                            var pollForm = $('#poll-form');
                            var pollFormState = false;

                            $.post(window.rfrndm.routes.ajax.poll_form_ajax, pollForm.serialize())
                                .done(function (result) {
                                    if (result.error_message) {
                                        alert(result.error_message);
                                    } else {
                                        alert('Success[1]');
                                    }
                                })
                                .fail(function (result) {
                                    if (result.error_message) {
                                        alert(result.error_message);
                                    }
                                });

                            return pollFormState;
                        });

                        $(document).on('change', '.country', function () {
                            window.refreshRegions($('.country').val(), $('span.region'), 'regionAC', 'region', 'cityAC', $('.city'), 'city');
                            $('#regionAC').val('');
                            $('#region').val(0);
                        });
                    }

                    if (statusTxt == 'error') {
                        alert('Error: ' + xhr.status + ': ' + xhr.statusText);
                    }

                    $('#my_profile_all').modal('show');
                });
        });

        $(document).on('click', '.modal-body .modal_add', function () {
            var url = document.URL.split('.');
            var left = 'Left';
            var chars = 'symbols';

            if (url[0] == 'http://ua') {
                left = 'Залишилось';
                chars = 'символів';
            } else if (url[0] == 'http://ru') {
                left = 'Осталось';
                chars = 'символов';
            }

            $('#new_poll' + $(this).data('id') + ' .item_variants:last').after('<div class="item_variants"><span>' + (parseInt($('#new_poll' + $(this).data('id') + ' .item_variants:last span').text()) + 1) + '</span><input type="text" value="" maxlength="60" class="variant_text answer_var" name="Poll[options][]"><div class="count_symbols">' + left + ': <div class="answer_left">60</div> ' + chars + '</div><a class="del_btn" href="#" data-id="' + $(this).data('id') + '"></a></div>');

            var maxLength = $('.answer_var:last').attr('maxlength');
            $('.answer_var:last').keyup(function () {
                var curLength = $(this).val().length;
                $(this).val($(this).val().substr(0, maxLength));
                var remaning = maxLength - curLength;
                if (remaning < 0) remaning = 0;
                $(this).next().find('.answer_left').html(remaning);
            });
        });

        $(document).on('click', '.item_variants .del_btn', function () {
            $(this).parent().remove();
            updatePreview();
            var arr = document.querySelectorAll('#new_poll' + $(this).data('id') + ' .item_variants span');
            for (var i = 0; i < arr.length; ++i) {
                $(arr[i]).replaceWith('<span>' + (i + 1) + '</span>');
            }
        });

        $('.answer_var').each(function () {
            var maxLength = $(this).attr('maxlength');
            $(this).keyup(function () {
                var curLength = $(this).val().length;
                $(this).val($(this).val().substr(0, maxLength));
                var remaning = maxLength - curLength;
                if (remaning < 0) remaning = 0;
                $(this).next().find('.answer_left').html(remaning);
            });
        });
    } catch (error) {
        console.error('Помилка в poll-create-modal.js. Ініціалізація створення опитування призупинена.', error);
    }
});

// Глобальну функцію лишаємо сумісною зі старими inline-викликами з PHP-шаблонів.
function refreshChart(popUpNum) {
    if ($('#new_poll' + popUpNum + ' #choice-mode').val() === '1') {
        return;
    }
    function getRandomInt() {
        var min = 1;
        var max = 100;
        return Math.floor(Math.random() * (max - min + 1)) + min;
    }

    var title = $('#new_poll' + popUpNum + ' #title').val();
    var series = [];
    var pie = [];
    var options = document.querySelectorAll('#new_poll' + popUpNum + ' .variant_text');
    for (var i = 0; i < options.length; ++i) {
        series[i] = { name: $(options[i]).val(), data: [getRandomInt()] };
        pie[i] = [$(options[i]).val(), getRandomInt()];
    }

    renderChart('bar', 'new_poll' + popUpNum + ' #horizontal_b_chart', title, series, pie);
    renderChart('column', 'new_poll' + popUpNum + ' #vertical_b_chart', title, series, pie);
    renderChart('pie', 'new_poll' + popUpNum + ' #pie_chart', title, series, pie);

    // Прев'ю лінійного графіка імітує зміну відсотків у часі без збереження тестових голосів.
    var line = {categories: ['День 1', 'День 2', 'День 3', 'День 4'], series: []};
    for (var j = 0; j < series.length; ++j) {
        line.series[j] = {
            name: series[j].name,
            data: [getRandomInt(), getRandomInt(), getRandomInt(), getRandomInt()]
        };
    }
    renderChart('line', 'new_poll' + popUpNum + ' #line_chart', title, series, pie, line);
}
