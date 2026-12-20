<?php

/**
 * @brief series, a plugin for Dotclear 2
 *
 * @package Dotclear
 * @subpackage Plugins
 *
 * @author Franck Paul and contributors
 *
 * @copyright Franck Paul contact@open-time.net
 * @copyright GPL-2.0 https://www.gnu.org/licenses/gpl-2.0.html
 */

declare(strict_types=1);

namespace Dotclear\Plugin\series;

use Dotclear\Plugin\widgets\Widgets as AppWidgets;
use Dotclear\Plugin\widgets\WidgetsElement;
use Dotclear\Plugin\widgets\WidgetsStack;

class Widgets
{
    /**
     * @var string WIDGET_ID_SERIES
     */
    private const WIDGET_ID_SERIES = 'series';

    /**
     * @var string WIDGET_ID_SERIES_POSTS
     */
    private const WIDGET_ID_SERIES_POSTS = 'seriesPosts';

    public static function initWidgets(WidgetsStack $widgetsStack): void
    {
        // Widget for all series
        $widgetsStack
            ->create(self::WIDGET_ID_SERIES, __('Series'), FrontendWidgets::seriesWidget(...), null, __('List of series'), My::id())
            ->addTitle(__('Series'))
            ->setting('limit', __('Limit (empty means no limit):'), '20')
            ->setting(
                'sortby',
                __('Order series by:'),
                'meta_id_lower',
                'combo',
                [
                    __('Serie name')    => 'meta_id_lower',
                    __('Entries count') => 'count',
                    __('Newest entry')  => 'latest',
                    __('Oldest entry')  => 'oldest',
                ]
            )
            ->setting(
                'orderby',
                __('Sort:'),
                'asc',
                'combo',
                [
                    __('Ascending')  => 'asc',
                    __('Descending') => 'desc',
                ]
            )
            ->setting('allserieslinktitle', __('Link to all series:'), __('All series'))
            ->addHomeOnly()
            ->addContentOnly()
            ->addClass()
            ->addOffline();

        // Widget for currently displayed post
        $widgetsStack
            ->create(self::WIDGET_ID_SERIES_POSTS, __('Siblings'), FrontendWidgets::seriePostsWidget(...), null, __('Other posts of the same serie(s)'), My::id())
            ->addTitle(__('Siblings'))
            ->setting('serietitle', __('Show titles of series'), 1, 'check')
            ->setting(
                'orderseriesby',
                __('Order series by:'),
                'asc',
                'combo',
                [
                    __('Ascending')  => 'asc',
                    __('Descending') => 'desc',
                ]
            )
            ->setting(
                'current',
                __('Include current entry:'),
                'std',
                'combo',
                [
                    __('Standard')  => 'std',
                    __('With link') => 'link',
                    __('None')      => 'none',
                ]
            )
            ->setting(
                'sortentriesby',
                __('Order entries by:'),
                'date',
                'combo',
                [
                    __('Date')        => 'date',
                    __('Entry title') => 'title',
                ]
            )
            ->setting(
                'orderentriesby',
                __('Sort:'),
                'asc',
                'combo',
                [
                    __('Ascending')  => 'asc',
                    __('Descending') => 'desc',
                ]
            )
            ->setting('folded', __('Collapse entry list'), 0, 'check')
            ->addContentOnly()
            ->addClass()
            ->addOffline();
    }

    /**
     * Initializes the default widgets.
     *
     * @param      \Dotclear\Plugin\widgets\WidgetsStack    $widgetsStack  Widgets stack
     * @param      array<string, WidgetsStack>              $d  Widgets definitions
     */
    public static function initDefaultWidgets(WidgetsStack $widgetsStack, array $d): void
    {
        $widget = ($widget = $widgetsStack->get(self::WIDGET_ID_SERIES)) instanceof WidgetsElement ? $widget : null;
        if ($widget instanceof WidgetsElement) {
            $d[AppWidgets::WIDGETS_NAV]->append($widget);
        }
    }
}
