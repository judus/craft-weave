<?php

declare(strict_types=1);

use craft\elements\Entry;
use craft\web\View;
use Maduser\Craft\Weave\Tests\Support\Host;

require dirname(__DIR__) . '/craft/vendor/autoload.php';
require __DIR__ . '/Host.php';

$app = Host::boot();
$view = $app->getView();
$view->setTemplateMode(View::TEMPLATE_MODE_SITE);
$prototype = Entry::find()->section('home')->status(null)->one();
if (!$prototype instanceof Entry) {
    throw new RuntimeException('Missing fixture entry.');
}
$render = static fn(array $rows): string => $view->renderString('{{ weave.view(rows) }}', compact('rows'));
$selects = static function () use ($app): int {
    $row = $app->getDb()->createCommand("SHOW SESSION STATUS LIKE 'Com_select'")->queryOne();
    if (!isset($row['Value']) || !is_numeric($row['Value'])) {
        throw new RuntimeException('MariaDB did not report the session SELECT count.');
    }
    return (int)$row['Value'];
};

foreach ([1, 25, 100] as $count) {
    $rows = [];
    for ($i = 1; $i <= $count; $i++) {
        $row = new Entry([
            'sectionId' => $prototype->sectionId,
            'typeId' => $prototype->typeId,
            'siteId' => $prototype->siteId,
        ]);
        $row->setFieldValues(['heading' => "Heading $i", 'introText' => "Body $i"]);
        $rows[] = $row;
    }
    $expected = $render($rows);
    if (substr_count($expected, 'class="entry--home"') !== $count || !str_contains($expected, "Body $count<")) {
        throw new RuntimeException("Incomplete output with $count entries.");
    }
    $times = [];
    $before = $selects();
    for ($run = 0; $run < 9; $run++) {
        $start = hrtime(true);
        $html = $render($rows);
        $times[] = (hrtime(true) - $start) / 1e6;
        if ($expected !== $html) {
            throw new RuntimeException('Output changed between renders.');
        }
    }
    sort($times);
    printf(
        "%3d %-7s | median %7.2f ms | %d SELECTs over 9 warm renders | %s\n",
        $count,
        $count === 1 ? 'entry' : 'entries',
        $times[4],
        $selects() - $before,
        hash('sha256', $expected)
    );
}
