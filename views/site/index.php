<?php

/** @var yii\web\View $this */

use yii\helpers\Html;

$this->title = 'Сервис коротких ссылок и QR';

$js = <<<JS
jQuery(function ($) {
    const form = $('#shortener-form');
    const submitButton = $('#shortener-submit');
    const errorBox = $('#shortener-error');
    const resultBox = $('#shortener-result');

    form.on('submit', function (event) {
        event.preventDefault();

        errorBox.addClass('d-none').text('');
        resultBox.addClass('d-none');
        submitButton.prop('disabled', true).text('Проверяем...');

        $.ajax({
            url: form.attr('action'),
            method: 'POST',
            dataType: 'json',
            data: {
                url: $('#url-input').val()
            }
        }).done(function (response) {
            if (!response.success) {
                errorBox.text(response.message || 'Не удалось обработать URL.').removeClass('d-none');
                return;
            }

            $('#result-short-link')
                .attr('href', response.data.shortUrl)
                .text(response.data.shortUrl);
            $('#result-original-link')
                .attr('href', response.data.originalUrl)
                .text(response.data.originalUrl);
            $('#result-short-code').text(response.data.shortCode);
            $('#result-visit-count').text(response.data.visitCount);
            $('#result-qr-image')
                .attr('src', response.data.qrCodeDataUri)
                .attr('alt', 'QR code for ' + response.data.shortUrl);

            resultBox.removeClass('d-none');
        }).fail(function (xhr) {
            const message = xhr.responseJSON && xhr.responseJSON.message
                ? xhr.responseJSON.message
                : 'Сервис временно недоступен. Повторите попытку позже.';

            errorBox.text(message).removeClass('d-none');
        }).always(function () {
            submitButton.prop('disabled', false).text('OK');
        });
    });
});
JS;

$this->registerJs($js);
?>

<section class="hero-block">
    <div class="row align-items-center g-4">
        <div class="col-lg-7">
            <h1 class="hero-title">Получение короткой ссылки и QR кода</h1>

            <?= Html::beginForm(['/short-url/create'], 'post', ['id' => 'shortener-form', 'class' => 'shortener-form']) ?>
                <div class="input-group input-group-lg shortener-input-group">
                    <?= Html::textInput('url', '', [
                        'id' => 'url-input',
                        'class' => 'form-control',
                        'placeholder' => 'https://example.com/some/long/path?with=params',
                        'autocomplete' => 'off',
                    ]) ?>
                    <button type="submit" class="btn btn-accent" id="shortener-submit">OK</button>
                </div>
            <?= Html::endForm() ?>

            <div class="alert alert-danger d-none mt-3" id="shortener-error"></div>

            <div class="result-card d-none mt-4" id="shortener-result">
                <div class="row g-4 align-items-center">
                    <div class="col-md-4 text-center">
                        <div class="qr-shell">
                            <img id="result-qr-image" class="img-fluid" src="" alt="QR code">
                        </div>
                    </div>
                    <div class="col-md-8">
                        <div class="result-label">Короткая ссылка</div>
                        <a id="result-short-link" class="result-link" href="#" target="_blank" rel="noopener"></a>

                        <div class="result-meta mt-3">
                            <div><strong>Оригинальный URL:</strong> <a id="result-original-link" href="#" target="_blank" rel="noopener"></a></div>
                            <div><strong>Код:</strong> <span id="result-short-code"></span></div>
                            <div><strong>Переходов:</strong> <span id="result-visit-count">0</span></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
