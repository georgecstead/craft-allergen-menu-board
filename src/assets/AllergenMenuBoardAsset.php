<?php

namespace georgecstead\allergenmenuboard\assets;

use craft\web\AssetBundle;

class AllergenMenuBoardAsset extends AssetBundle
{
    public function init(): void
    {
        $this->sourcePath = __DIR__ . '/dist';
        $this->css = ['allergen-menu-board.css'];
        $this->js = ['allergen-menu-board.js'];
        parent::init();
    }
}
