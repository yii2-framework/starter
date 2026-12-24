<?php

declare(strict_types=1);

use yii\helpers\Html;
use yii\web\HttpException;

/**
 * @var string $message User-facing error message.
 * @var Throwable $exception Captured exception.
 */
?>
<h1>Error <?= $exception instanceof HttpException ? $exception->statusCode : 500 ?></h1>
<p><?= Html::encode($message) ?></p>
