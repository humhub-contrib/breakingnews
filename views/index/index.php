<?php

use humhub\helpers\Html;
use humhub\modules\breakingnews\helpers\Placeholders;
use humhub\modules\content\widgets\richtext\converter\RichTextToHtmlConverter;
use humhub\widgets\modal\Modal;
use humhub\widgets\modal\ModalButton;

/* @var string $title */
/* @var string $message */

$user = Yii::$app->user->identity;
?>
<?php Modal::beginDialog([
    'title' => Placeholders::replace(Html::encode($title), $user),
    'footer' => ModalButton::cancel(Yii::t('BreakingnewsModule.base', 'Close')),
    'dialogOptions' => ['data-ui-markdown' => true],
]) ?>
    <?= Placeholders::replace(RichTextToHtmlConverter::process($message), $user) ?>
<?php Modal::endDialog() ?>
