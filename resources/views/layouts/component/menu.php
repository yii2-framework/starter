<?php

declare(strict_types=1);

use app\usecases\shared\view\Navigation;
use UIAwesome\Html\Core\Component\{Item, Menu, NavBar};
use UIAwesome\Html\Form\{Button, Form, InputHidden};
use UIAwesome\Html\Form\Values\{ButtonType, Method};
use UIAwesome\Html\Phrasing\Span;
use yii\helpers\Url;
use yii\web\View;

/** @var View $this View component instance. */
$user = Yii::$app->user;

$items = array_map(
    static fn(array $item): Item => Item::tag()->label($item['label'])->link(Url::to([$item['route']])),
    Navigation::items($user),
);
$logoutForm = Navigation::canLogout($user)
    ? Form::tag()
        ->action(Url::to([Navigation::accountRoutes()->logout]))
        ->method(Method::POST)
        ->html(
            InputHidden::tag()
                ->name(Yii::$app->request->csrfParam)
                ->value(Yii::$app->request->csrfToken),
            Button::tag()
                ->type(ButtonType::SUBMIT)
                ->content('Logout'),
        )
    : '';
?>
<?= NavBar::tag()
    ->brandText(Span::tag()->content(Yii::$app->name))
    ->brandLink(Url::to(['/site/home']))
    ->menu(Menu::tag()->items(...$items))
    ->suffix($logoutForm);
