<?php

namespace humhub\modules\breakingnews;

use humhub\modules\breakingnews\widgets\BreakingNewsWidget;
use yii\base\WidgetEvent;

class Events
{
    /**
     * On Before Run of LayoutAddons, add the widget
     *
     * @param WidgetEvent $event
     */
    public static function onLayoutAddonsBeforeRun($event)
    {
        if (Module::showBreakingNews()) {
            // The news is marked as seen when the modal is loaded, see IndexController::actionIndex()
            $event->sender->addWidget(BreakingNewsWidget::class, [], ['sortOrder' => 1]);
        }
    }
}
