<?php

namespace backend\components;

use ashch\tinymce\assets\TinyMceAsset;
use ashch\tinymce\TinyMce;
use yii\helpers\Json;
use yii\helpers\Url;
use yii\web\JsExpression;

class AdminTextEditor extends TinyMce
{
    public function init()
    {
        $uploadUrl = Json::htmlEncode(Url::to(['/site/upload-editor-image']));
        $this->clientOptions['images_upload_handler'] = new JsExpression(<<<JS
function (image, success, failure) {
    var data = new FormData();
    data.append('file', image.blob(), image.filename());
    $.ajax({
        url: $uploadUrl,
        method: 'POST',
        data: data,
        processData: false,
        contentType: false,
        dataType: 'json'
    }).done(function (response) {
        success(response.location);
    }).fail(function (xhr) {
        failure((xhr.responseJSON || {}).error || 'Не вдалося завантажити зображення.');
    });
}
JS
        );
        parent::init();
    }

    protected function registerClientScript()
    {
        parent::registerClientScript();
        $view = $this->getView();
        $bundle = TinyMceAsset::register($view);
        $view->registerLinkTag([
            'rel' => 'preload',
            'as' => 'script',
            'href' => $view->getAssetManager()->getAssetUrl($bundle, 'tinymce.min.js'),
        ], 'tinymce-preload');
    }
}
