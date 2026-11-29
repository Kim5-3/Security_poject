<?php
declare(strict_types=1);

/* GET /captcha?form=login|register|forgot - returns a new PNG CAPTCHA image. */
captcha_output_image((string)($_GET['form'] ?? ''));
