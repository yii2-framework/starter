<?php

declare(strict_types=1);

use app\usecases\site\ContactForm;

/** @var ContactForm $model Contact form model. */
?>
<form><?= $model->formName() ?></form>
