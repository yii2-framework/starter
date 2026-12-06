<?php

declare(strict_types=1);

use app\usecases\shared\view\FlashMessages;
use UIAwesome\Html\Core\Component\Alert;
use UIAwesome\Html\List\Ul;
use yii\web\View;

/** @var View $this View component instance. */
$alerts = [];

foreach (FlashMessages::collect(Yii::$app->session) as $group) {
    $alerts[] = $group['level'] === 'errors'
        ? Ul::tag()->role('alert')->class('flash flash-errors')->items(...$group['messages'])->render()
        : Alert::tag()
            ->id(null)
            ->class("flash flash-{$group['level']}")
            ->content(implode(PHP_EOL, $group['messages']))
            ->render();
}
?>
<?= implode(PHP_EOL, $alerts);
