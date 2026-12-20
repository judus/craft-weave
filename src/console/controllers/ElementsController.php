<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave\console\controllers;

use craft\console\Controller;
use Maduser\Craft\Weave\Plugin;
use yii\console\ExitCode;

final class ElementsController extends Controller
{
    public function actionIndex(): int
    {
        if (!$this->module instanceof Plugin) {
            throw new \LogicException('Expected the Weave module.');
        }
        $types = $this->module->getElementTypes()->all();
        $this->stdout("Element  Family  Folder  Variable  Identity\n");
        foreach ($types as $class => $type) {
            $identity = $type->identity === null ? 'none' : 'resolver';
            $this->stdout("$class  $type->family  $type->folder  $type->variable  $identity\n");
        }
        return ExitCode::OK;
    }
}
